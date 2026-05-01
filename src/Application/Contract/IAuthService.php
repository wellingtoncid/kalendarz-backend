<?php
namespace Kalendarz\Application\Contract;

interface IAuthService
{
    public function register(string $name, string $email, string $password): array;
    public function login(string $email, string $password): array;
    public function forgotPassword(string $email): bool;
    public function resetPassword(string $token, string $newPassword): bool;
    public function getUserById(int $id): ?array;
    public function logout(int $userId): bool;
    public function validateToken(string $token): ?array;
}