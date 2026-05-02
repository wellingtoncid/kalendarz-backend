<?php
namespace Kalendarz\Application\Service;

use Kalendarz\Application\Contract\IRoleService;
use Kalendarz\Repositories\RoleRepository;

class RoleService implements IRoleService
{
    private RoleRepository $repo;

    public function __construct(RoleRepository $repo)
    {
        $this->repo = $repo;
    }

    public function findAll(): array
    {
        return $this->repo->findAll();
    }

    public function findByMinistry(int $ministryId): array
    {
        return $this->repo->findByMinistry($ministryId);
    }

    public function findById(int $id): ?array
    {
        return $this->repo->findById($id);
    }

    public function create(array $data): int
    {
        if (empty($data['ministry_id']) || empty($data['name'])) {
            throw new \InvalidArgumentException('ministry_id e name são obrigatórios');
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
}
