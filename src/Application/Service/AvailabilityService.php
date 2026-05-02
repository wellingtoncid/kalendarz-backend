<?php
namespace Kalendarz\Application\Service;

use Kalendarz\Application\Contract\IAvailabilityService;
use Kalendarz\Repositories\AvailabilityRepository;

class AvailabilityService implements IAvailabilityService
{
    private AvailabilityRepository $repo;

    public function __construct(AvailabilityRepository $repo)
    {
        $this->repo = $repo;
    }

    public function findAll(): array
    {
        $results = $this->repo->findAll();
        foreach ($results as &$row) {
            $row['days'] = json_decode($row['days'] ?? '[]', true);
        }
        return $results;
    }

    public function findById(int $id): ?array
    {
        $result = $this->repo->findById($id);
        if ($result) {
            $result['days'] = json_decode($result['days'] ?? '[]', true);
        }
        return $result;
    }

    public function findByUser(int $userId): ?array
    {
        return $this->repo->findByUser($userId);
    }

    public function create(array $data): int
    {
        if (empty($data['user_id']) || empty($data['days'])) {
            throw new \InvalidArgumentException('user_id e days são obrigatórios');
        }
        return $this->repo->create($data);
    }

    public function delete(int $id): bool
    {
        return $this->repo->delete($id);
    }
}
