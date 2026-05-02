<?php
namespace Kalendarz\Application\Service;

use Kalendarz\Repositories\PositionRepository;

class PositionService
{
    private PositionRepository $repo;

    public function __construct(PositionRepository $repo)
    {
        $this->repo = $repo;
    }

    public function findAll(): array { return $this->repo->findAll(); }
    public function findById(int $id): ?array { return $this->repo->findById($id); }
    public function findByArea(int $areaId): array { return $this->repo->findByArea($areaId); }

    public function create(array $data): int
    {
        if (empty($data['name'])) throw new \InvalidArgumentException('Nome é obrigatório');
        if (empty($data['area_id'])) throw new \InvalidArgumentException('Área é obrigatória');
        return $this->repo->create($data);
    }

    public function update(int $id, array $data): bool
    {
        $data['id'] = $id;
        if (empty($data['name'])) throw new \InvalidArgumentException('Nome é obrigatório');
        return $this->repo->update($data);
    }

    public function delete(int $id): bool { return $this->repo->delete($id); }
}
