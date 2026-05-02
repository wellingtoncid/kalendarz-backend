<?php
namespace Kalendarz\Application\Contract;

interface IRoleService
{
    public function findAll(): array;
    public function findByMinistry(int $ministryId): array;
    public function findById(int $id): ?array;
    public function create(array $data): int;
    public function update(int $id, array $data): bool;
    public function delete(int $id): bool;
}
