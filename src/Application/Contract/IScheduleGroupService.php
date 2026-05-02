<?php
namespace Kalendarz\Application\Contract;

interface IScheduleGroupService
{
    public function findAll(): array;
    public function findById(int $id): ?array;
    public function create(array $data): int;
    public function update(int $id, array $data): bool;
    public function delete(int $id): bool;
    public function generateEvents(int $groupId, array $events): bool;
    public function confirm(int $groupId): array;
}
