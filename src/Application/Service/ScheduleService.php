<?php
namespace Kalendarz\Application\Service;

use Kalendarz\Application\Contract\IScheduleService;
use Kalendarz\Repositories\ScheduleRepository;

class ScheduleService implements IScheduleService
{
    private ScheduleRepository $repo;

    public function __construct(ScheduleRepository $repo)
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

    public function findUpcoming(): array
    {
        return $this->repo->findUpcoming();
    }

    public function create(array $data): int
    {
        if (empty($data['ministry_id']) || empty($data['title']) || empty($data['event_date'])) {
            throw new \InvalidArgumentException('Ministry, title e event_date são obrigatórios');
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

    public function count(): int
    {
        return $this->repo->count();
    }

    public function countThisMonth(): int
    {
        return $this->repo->countThisMonth();
    }
}