<?php
namespace Kalendarz\Infrastructure\Security;

class PasswordHasher
{
    private string $algo = PASSWORD_BCRYPT;
    private array $options = ['cost' => 12];

    public function hash(string $password): string
    {
        return password_hash($password, $this->algo, $this->options);
    }

    public function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, $this->algo, $this->options);
    }
}