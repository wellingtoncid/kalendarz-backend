<?php
namespace Kalendarz\Application\Service;

use Kalendarz\Application\Contract\IShiftService;
use Kalendarz\Repositories\ShiftRepository;

class ShiftService implements IShiftService
{
    private ShiftRepository $repo;

    public function __construct(ShiftRepository $repo)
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
        if (empty($data['name']) || empty($data['start_time']) || empty($data['end_time'])) {
            throw new \InvalidArgumentException('Name, start_time e end_time são obrigatórios');
        }
        $data['day_of_week'] = $data['day_of_week'] ?? 0;
        $data['ministry_id'] = $data['ministry_id'] ?? null;
        return $this->repo->create($data);
    }

    public function update(int $id, array $data): bool
    {
        $data['id'] = $id;
        $data['day_of_week'] = $data['day_of_week'] ?? 0;
        $data['ministry_id'] = $data['ministry_id'] ?? null;
        return $this->repo->update($data);
    }

    public function delete(int $id): bool
    {
        return $this->repo->delete($id);
    }
}