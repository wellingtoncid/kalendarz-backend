<?php
namespace Kalendarz\Application\Contract;

interface IAvailabilityService
{
    public function findAll(): array;
    public function findById(int $id): ?array;
    public function create(array $data): int;
    public function delete(int $id): bool;
}
