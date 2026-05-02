<?php
namespace Kalendarz\Application\Contract;

interface IAssignmentService
{
    public function findAll(?string $status = null, ?int $scheduleGroupId = null): array;
    public function updateStatus(int $id, string $status): bool;
    public function countPending(): int;
}