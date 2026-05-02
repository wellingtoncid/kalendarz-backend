<?php
namespace Kalendarz\Application\Contract;

interface IUserService
{
    public function findAll(): array;
    public function findById(int $id): ?array;
    public function findByMinistry(int $ministryId): array;
    public function findByArea(int $areaId): array;
    public function create(array $data): int;
    public function update(int $id, array $data): bool;
    public function delete(int $id): bool;
    public function count(): int;
}
