<?php
namespace Kalendarz\Application\Service;

use Kalendarz\Application\Contract\IUserService;
use Kalendarz\Repositories\UserRepository;

class UserService implements IUserService
{
    private UserRepository $repo;

    public function __construct(UserRepository $repo)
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

    public function findByArea(int $areaId): array
    {
        return $this->repo->findByArea($areaId);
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
