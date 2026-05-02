<?php
namespace Kalendarz\Application\Service;

use Kalendarz\Application\Contract\IVolunteerService;
use Kalendarz\Repositories\VolunteerRepository;

class VolunteerService implements IVolunteerService
{
    private VolunteerRepository $repo;

    public function __construct(VolunteerRepository $repo)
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

    public function findByMinistry(int $ministryId): array
    {
        return $this->repo->findByMinistry($ministryId);
    }

    public function create(array $data): int
    {
        if (empty($data['name'])) {
            throw new \InvalidArgumentException('Nome é obrigatório');
        }
        return $this->repo->create($data);
    }

    public function update(int $id, array $data): bool
    {
        $data['id'] = $id;
        if (empty($data['name'])) {
            throw new \InvalidArgumentException('Nome é obrigatório');
        }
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
}