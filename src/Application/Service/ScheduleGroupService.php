<?php
namespace Kalendarz\Application\Service;

use Kalendarz\Application\Contract\IScheduleGroupService;
use Kalendarz\Repositories\ScheduleGroupRepository;

class ScheduleGroupService implements IScheduleGroupService
{
    private ScheduleGroupRepository $repo;

    public function __construct(ScheduleGroupRepository $repo)
    {
        $this->repo = $repo;
    }

    public function findAll(): array
    {
        return $this->repo->findAll();
    }

    public function findById(int $id): ?array
    {
        return $this->repo->findById($id);
    }

    public function create(array $data): int
    {
        if (empty($data['name']) || empty($data['ministry_id']) || empty($data['frequency']) || empty($data['start_date']) || empty($data['end_date'])) {
            throw new \InvalidArgumentException('name, ministry_id, frequency, start_date e end_date são obrigatórios');
        }
        return $this->repo->create($data);
    }

    public function update(int $id, array $data): bool
    {
        $data['id'] = $id;
        return $this->repo->update($data);
    }

    public function delete(int $id): bool
    {
        return $this->repo->delete($id);
    }

    public function generateEvents(int $groupId, array $events): bool
    {
        $group = $this->repo->findById($groupId);
        if (!$group) {
            throw new \InvalidArgumentException('Grupo não encontrado');
        }

        if (empty($events)) {
            throw new \InvalidArgumentException('Nenhum evento fornecido');
        }

        foreach ($events as $event) {
            if (empty($event['event_date']) || empty($event['title'])) {
                throw new \InvalidArgumentException('Cada evento precisa de event_date e title');
            }
            $event['schedule_group_id'] = $groupId;
            $event['ministry_id'] = $group['ministry_id'];
            $event['area_id'] = $group['area_id'] ?? null;
            $this->repo->createEvent($event);
        }

        return true;
    }

    public function confirm(int $groupId): array
    {
        $group = $this->repo->findById($groupId);
        if (!$group) {
            throw new \InvalidArgumentException('Grupo não encontrado');
        }

        $this->repo->update(['id' => $groupId, 'status' => 'published', 'name' => $group['name'], 'ministry_id' => $group['ministry_id'], 'area_id' => $group['area_id'] ?? null, 'frequency' => $group['frequency'], 'start_date' => $group['start_date'], 'end_date' => $group['end_date'], 'generation_rules' => $group['generation_rules']]);

        return [
            'success' => true,
            'group' => $group,
            'events' => $this->repo->getEvents($groupId),
            'assignments' => $this->repo->getAssignments($groupId)
        ];
    }
}
