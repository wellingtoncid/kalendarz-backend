<?php
namespace Kalendarz\Application\Service;

use Kalendarz\Repositories\ScheduleGroupRepository;

class ScheduleGenerationService
{
    private ScheduleGroupRepository $repo;

    public function __construct(ScheduleGroupRepository $repo)
    {
        $this->repo = $repo;
    }

    /**
     * Generate schedule assignments for a group
     */
    public function generate(int $groupId, array $rules = []): array
    {
        $group = $this->repo->findById($groupId);
        if (!$group) {
            throw new \InvalidArgumentException('Grupo não encontrado');
        }

        $events = $this->repo->getEvents($groupId);
        if (empty($events)) {
            throw new \InvalidArgumentException('Nenhum evento no grupo');
        }

        $roles = $this->repo->getRoles($groupId);
        if (empty($roles)) {
            throw new \InvalidArgumentException('Nenhuma função configurada');
        }

        // Get users by area if group has area_id, otherwise by ministry
        $users = !empty($group['area_id'])
            ? $this->repo->getUsersByArea($group['area_id'])
            : $this->repo->getUsersByMinistry($group['ministry_id']);

        if (empty($users)) {
            throw new \InvalidArgumentException('Nenhum membro nesta área/ministério');
        }

        // Rules defaults
        $maxScalesPerPeriod = $rules['max_scales_per_period'] ?? 4;
        $maxPositionsPerDay = $rules['max_positions_per_day'] ?? 1;
        $allowMultiPositionSameDay = $rules['allow_multi_position_same_day'] ?? false;
        $repeatUsersSameDay = $rules['repeat_users_same_day'] ?? true;

        // Clear previous assignments
        $this->repo->deleteAllAssignmentsForGroup($groupId);

        // Get existing assignment counts (for fairness sorting)
        $existingCounts = $this->repo->getUserAssignmentCountsInGroup($groupId);

        $assignments = [];
        $pendingCounts = [];
        $dailyAssigned = [];

        foreach ($events as $event) {
            $eventDate = $event['event_date'];
            $dayOfWeek = (int)date('N', strtotime($eventDate)) % 7; // 0=Sun

            if (!isset($dailyAssigned[$eventDate])) {
                $dailyAssigned[$eventDate] = [];
            }

            $alreadyAssignedToday = $this->repo->getUsersAssignedOnDate($groupId, $eventDate);

            foreach ($roles as $role) {
                $maxPeople = $role['max_people'] ?? 1;
                $assigned = 0;

                $qualified = $this->filterQualifiedUsers($users, $role);

                usort($qualified, function ($a, $b) use ($existingCounts, $pendingCounts) {
                    $aCount = ($existingCounts[$a['id']] ?? 0) + ($pendingCounts[$a['id']] ?? 0);
                    $bCount = ($existingCounts[$b['id']] ?? 0) + ($pendingCounts[$b['id']] ?? 0);
                    return $aCount - $bCount;
                });

                foreach ($qualified as $user) {
                    if ($assigned >= $maxPeople) break;

                    $userId = $user['id'];

                    if (!$repeatUsersSameDay && isset($dailyAssigned[$eventDate][$userId])) {
                        continue;
                    }

                    $todayCount = $dailyAssigned[$eventDate][$userId] ?? 0;
                    if ($todayCount >= $maxPositionsPerDay) {
                        continue;
                    }

                    // Check user-specific constraints from JSON
                    $constraints = json_decode($user['constraints'] ?? '{}', true) ?: [];
                    $userMaxScales = $constraints['max_per_month'] ?? $maxScalesPerPeriod;
                    $availableShifts = $constraints['available_shifts'] ?? null;

                    // Check shift time constraints
                    if ($availableShifts && is_array($availableShifts) && $event['shift_id']) {
                        if (!in_array($event['shift_id'], $availableShifts)) {
                            continue;
                        }
                    }

                    // Check max scales per period (user-specific or global)
                    $historicalCount = $existingCounts[$userId] ?? 0;
                    $currentCount = $pendingCounts[$userId] ?? 0;
                    if (($historicalCount + $currentCount) >= $userMaxScales) {
                        continue;
                    }

                    if ($this->isUserUnavailable($userId, $eventDate)) {
                        continue;
                    }

                    if (!$this->isUserAvailable($userId, $eventDate, $dayOfWeek)) {
                        continue;
                    }

                    $this->repo->createAssignment([
                        'schedule_id' => $event['id'],
                        'user_id' => $userId,
                        'schedule_role_id' => $role['id'],
                        'status' => 'pending'
                    ]);

                    $dailyAssigned[$eventDate][$userId] = ($dailyAssigned[$eventDate][$userId] ?? 0) + 1;
                    $pendingCounts[$userId] = ($pendingCounts[$userId] ?? 0) + 1;
                    $assigned++;

                    $assignments[] = [
                        'event_id' => $event['id'],
                        'event_date' => $eventDate,
                        'event_time' => $event['event_time'],
                        'event_title' => $event['title'],
                        'user_id' => $userId,
                        'user_name' => $user['name'],
                        'role_name' => $role['name']
                    ];
                }
            }
        }

        // Calculate unassigned roles
        $unassigned = [];
        foreach ($events as $event) {
            foreach ($roles as $role) {
                $maxPeople = $role['max_people'] ?? 1;
                $count = 0;
                foreach ($assignments as $a) {
                    if ($a['event_id'] == $event['id'] && $a['role_name'] == $role['name']) {
                        $count++;
                    }
                }
                if ($count < $maxPeople) {
                    $unassigned[] = [
                        'event_date' => $event['event_date'],
                        'event_title' => $event['title'],
                        'role_name' => $role['name'],
                        'needed' => $maxPeople - $count
                    ];
                }
            }
        }

        return [
            'success' => true,
            'total_assignments' => count($assignments),
            'assignments' => $assignments,
            'unassigned' => $unassigned,
            'events_count' => count($events),
            'roles_count' => count($roles),
            'users_count' => count($users)
        ];
    }

    private function filterQualifiedUsers(array $users, array $role): array
    {
        $qualified = [];
        foreach ($users as $user) {
            if ($this->isUserQualified($user, $role)) {
                $qualified[] = $user;
            }
        }
        return $qualified;
    }

    private function isUserQualified(array $user, array $role): bool
    {
        if (empty($role['skill_keyword'])) {
            return true;
        }

        $userSkills = strtolower($user['skills'] ?? '');
        $roleSkill = strtolower($role['skill_keyword']);

        if (!empty($userSkills) && strpos($userSkills, $roleSkill) !== false) {
            return true;
        }

        $roleIds = $user['role_ids'] ?? null;
        if ($roleIds) {
            $ids = json_decode($roleIds, true);
            if (is_array($ids) && in_array($role['id'], $ids)) {
                return true;
            }
        }

        // Check constraints training flag
        $constraints = json_decode($user['constraints'] ?? '{}', true) ?: [];
        if (!empty($constraints['training']) && in_array($role['id'], $constraints['training'])) {
            return true;
        }

        return false;
    }

    private function isUserAvailable(int $userId, string $date, int $dayOfWeek): bool
    {
        $specific = $this->repo->getUserAvailability($userId, $date);
        if ($specific !== null) {
            return (bool)$specific['available'];
        }

        $recurring = $this->repo->getUserRecurringAvailability($userId, $dayOfWeek);
        if ($recurring !== null) {
            return (bool)$recurring['available'];
        }

        return true;
    }

    private function isUserUnavailable(int $userId, string $date): bool
    {
        $unavailabilities = $this->repo->getUserUnavailabilities($userId, $date, $date);
        foreach ($unavailabilities as $block) {
            if ($date >= $block['start_date'] && $date <= $block['end_date']) {
                return true;
            }
        }
        return false;
    }
}
