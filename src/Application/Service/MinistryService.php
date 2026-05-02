<?php
namespace Kalendarz\Application\Service;

use Kalendarz\Application\Contract\IMinistryService;
use Kalendarz\Repositories\MinistryRepository;

class MinistryService implements IMinistryService
{
    private MinistryRepository $repo;

    public function __construct(MinistryRepository $repo)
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
        if (empty($data['name'])) {
            throw new \InvalidArgumentException('Nome é obrigatório');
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
}