<?php
namespace Kalendarz\Domain\Interface;

interface IUserRepository
{
    public function findByEmail(string $email): ?array;
    public function findById(int $id): ?array;
    public function create(array $data): int;
    public function updatePassword(int $id, string $password): bool;
    public function setActive(int $id, bool $active): bool;
    public function emailExists(string $email): bool;
}