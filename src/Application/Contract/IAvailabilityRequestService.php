<?php
namespace Kalendarz\Application\Contract;

interface IAvailabilityRequestService
{
    public function findAll(): array;
    public function findById(int $id): ?array;
    public function findByToken(string $token): ?array;
    public function create(array $data): array;
    public function update(int $id, array $data): bool;
    public function delete(int $id): bool;
    public function saveResponse(array $data): bool;
}
