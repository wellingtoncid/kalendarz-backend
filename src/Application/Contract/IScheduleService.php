<?php
namespace Kalendarz\Application\Contract;

interface IScheduleService
{
    public function findAll(): array;
    public function findById(int $id): ?array;
    public function findUpcoming(): array;
    public function create(array $data): int;
    public function update(int $id, array $data): bool;
    public function delete(int $id): bool;
    public function count(): int;
    public function countThisMonth(): int;
}