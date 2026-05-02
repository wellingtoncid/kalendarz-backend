<?php
namespace Kalendarz\Repositories;

use PDO;

class ScheduleGroupRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findAll(): array
    {
        return $this->db->query("SELECT sg.*, m.name as ministry_name, ma.name as area_name, u.name as created_by_name FROM schedule_groups sg LEFT JOIN ministries m ON sg.ministry_id = m.id LEFT JOIN ministry_areas ma ON sg.area_id = ma.id LEFT JOIN users u ON sg.created_by = u.id ORDER BY sg.created_at DESC")->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT sg.*, m.name as ministry_name, ma.name as area_name FROM schedule_groups sg LEFT JOIN ministries m ON sg.ministry_id = m.id LEFT JOIN ministry_areas ma ON sg.area_id = ma.id WHERE sg.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("INSERT INTO schedule_groups SET name=?, ministry_id=?, area_id=?, frequency=?, start_date=?, end_date=?, generation_rules=?, created_by=?");
        $stmt->execute([
            $data['name'],
            $data['ministry_id'],
            $data['area_id'] ?? null,
            $data['frequency'],
            $data['start_date'],
            $data['end_date'],
            $data['generation_rules'] ?? null,
            $data['created_by'] ?? null
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(array $data): bool
    {
        $stmt = $this->db->prepare("UPDATE schedule_groups SET name=?, ministry_id=?, area_id=?, frequency=?, start_date=?, end_date=?, generation_rules=?, status=? WHERE id=?");
        return $stmt->execute([
            $data['name'],
            $data['ministry_id'],
            $data['area_id'] ?? null,
            $data['frequency'],
            $data['start_date'],
            $data['end_date'],
            $data['generation_rules'] ?? null,
            $data['status'] ?? 'draft',
            $data['id']
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM schedule_groups WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function createEvent(array $data): int
    {
        $stmt = $this->db->prepare("INSERT INTO schedules SET schedule_group_id=?, ministry_id=?, area_id=?, title=?, event_date=?, event_time=?, end_time=?, description=?, status=?");
        $stmt->execute([
            $data['schedule_group_id'],
            $data['ministry_id'],
            $data['area_id'] ?? null,
            $data['title'],
            $data['event_date'],
            $data['event_time'] ?? null,
            $data['end_time'] ?? null,
            $data['description'] ?? null,
            'draft'
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function getEvents(int $groupId): array
    {
        $stmt = $this->db->prepare("SELECT s.*, m.name as ministry_name, ma.name as area_name, sh.name as shift_name FROM schedules s LEFT JOIN ministries m ON s.ministry_id = m.id LEFT JOIN ministry_areas ma ON s.area_id = ma.id LEFT JOIN shifts sh ON s.shift_id = sh.id WHERE s.schedule_group_id = ? ORDER BY s.event_date, s.event_time");
        $stmt->execute([$groupId]);
        return $stmt->fetchAll();
    }

    public function getRoles(int $groupId): array
    {
        $stmt = $this->db->prepare("SELECT sr.* FROM schedule_roles sr WHERE sr.schedule_group_id = ? ORDER BY sr.name");
        $stmt->execute([$groupId]);
        return $stmt->fetchAll();
    }

    public function createRole(array $data): int
    {
        $stmt = $this->db->prepare("INSERT INTO schedule_roles SET schedule_group_id=?, name=?, skill_keyword=?, max_people=?");
        $stmt->execute([
            $data['schedule_group_id'],
            $data['name'],
            $data['skill_keyword'] ?? null,
            $data['max_people'] ?? 1
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function deleteAllRoles(int $groupId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM schedule_roles WHERE schedule_group_id = ?");
        return $stmt->execute([$groupId]);
    }

    public function getAssignments(int $groupId): array
    {
        $stmt = $this->db->prepare("SELECT sa.*, s.event_date, s.event_time, s.title as event_title, u.name as user_name, sr.name as role_name FROM schedule_assignments sa JOIN schedules s ON sa.schedule_id = s.id LEFT JOIN users u ON sa.user_id = u.id LEFT JOIN schedule_roles sr ON sa.schedule_role_id = sr.id WHERE s.schedule_group_id = ? ORDER BY s.event_date, s.event_time, sr.name");
        $stmt->execute([$groupId]);
        return $stmt->fetchAll();
    }

    public function createAssignment(array $data): int
    {
        $stmt = $this->db->prepare("INSERT INTO schedule_assignments SET schedule_id=?, user_id=?, role_id=?, schedule_role_id=?, status=?");
        $stmt->execute([
            $data['schedule_id'],
            $data['user_id'],
            $data['role_id'] ?? null,
            $data['schedule_role_id'] ?? null,
            $data['status'] ?? 'pending'
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function deleteAllAssignmentsForGroup(int $groupId): bool
    {
        $stmt = $this->db->prepare("DELETE sa FROM schedule_assignments sa JOIN schedules s ON sa.schedule_id = s.id WHERE s.schedule_group_id = ?");
        return $stmt->execute([$groupId]);
    }

    public function deleteAllEvents(int $groupId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM schedules WHERE schedule_group_id = ?");
        return $stmt->execute([$groupId]);
    }

    public function getShiftsByMinistry(int $ministryId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM shifts WHERE ministry_id = ? AND active = TRUE ORDER BY day_of_week, start_time");
        $stmt->execute([$ministryId]);
        return $stmt->fetchAll();
    }

    public function countAssignmentsByUserInRange(int $userId, string $startDate, string $endDate): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) as cnt FROM schedule_assignments sa JOIN schedules s ON sa.schedule_id = s.id WHERE sa.user_id = ? AND s.event_date BETWEEN ? AND ?");
        $stmt->execute([$userId, $startDate, $endDate]);
        return (int)$stmt->fetch()['cnt'];
    }

    public function getUserAssignmentCountsInGroup(int $groupId): array
    {
        $stmt = $this->db->prepare("SELECT sa.user_id, COUNT(*) as cnt FROM schedule_assignments sa JOIN schedules s ON sa.schedule_id = s.id WHERE s.schedule_group_id = ? GROUP BY sa.user_id");
        $stmt->execute([$groupId]);
        $result = [];
        foreach ($stmt->fetchAll() as $row) {
            $result[$row['user_id']] = (int)$row['cnt'];
        }
        return $result;
    }

    public function getUserAvailability(int $userId, string $date): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM volunteer_availability WHERE user_id = ? AND date = ?");
        $stmt->execute([$userId, $date]);
        return $stmt->fetch() ?: null;
    }

    public function getUserRecurringAvailability(int $userId, int $dayOfWeek): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM volunteer_availability WHERE user_id = ? AND day_of_week = ? AND date IS NULL");
        $stmt->execute([$userId, $dayOfWeek]);
        return $stmt->fetch() ?: null;
    }

    public function getUserUnavailabilities(int $userId, string $startDate, string $endDate): array
    {
        $stmt = $this->db->prepare("SELECT start_date, end_date FROM volunteer_unavailability WHERE user_id = ? AND start_date <= ? AND end_date >= ?");
        $stmt->execute([$userId, $endDate, $startDate]);
        return $stmt->fetchAll();
    }

    public function getUsersAssignedOnDate(int $groupId, string $date): array
    {
        $stmt = $this->db->prepare("SELECT DISTINCT sa.user_id FROM schedule_assignments sa JOIN schedules s ON sa.schedule_id = s.id WHERE s.schedule_group_id = ? AND s.event_date = ?");
        $stmt->execute([$groupId, $date]);
        $result = [];
        foreach ($stmt->fetchAll() as $row) {
            $result[] = (int)$row['user_id'];
        }
        return $result;
    }

    public function getUsersByMinistry(int $ministryId): array
    {
        $stmt = $this->db->prepare("SELECT u.*, um.role_ids, um.constraints FROM users u JOIN user_ministries um ON u.id = um.user_id WHERE um.ministry_id = ? AND um.active = TRUE AND u.active = TRUE ORDER BY u.name");
        $stmt->execute([$ministryId]);
        return $stmt->fetchAll();
    }

    public function getUsersByArea(int $areaId): array
    {
        $stmt = $this->db->prepare("SELECT u.*, um.role_ids, um.constraints FROM users u JOIN user_ministries um ON u.id = um.user_id WHERE um.area_id = ? AND um.active = TRUE AND u.active = TRUE ORDER BY u.name");
        $stmt->execute([$areaId]);
        return $stmt->fetchAll();
    }

    public function getRolesByMinistry(int $ministryId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM roles WHERE ministry_id = ? ORDER BY name");
        $stmt->execute([$ministryId]);
        return $stmt->fetchAll();
    }
}
