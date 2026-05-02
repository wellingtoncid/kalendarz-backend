<?php
namespace Kalendarz\Infrastructure\Repository;

use PDO;
use Kalendarz\Domain\Interface\IUserRepository;

class PdoUserRepository implements IUserRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT id, email, password, name, role, active FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT id, email, name, role, active, created_at, updated_at FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("INSERT INTO users (email, password, name, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $data['email'],
            $data['password'],
            $data['name'],
            $data['role'] ?? 'volunteer'
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updatePassword(int $id, string $password): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET password = ? WHERE id = ?");
        return $stmt->execute([$password, $id]);
    }

    public function setActive(int $id, bool $active): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET active = ? WHERE id = ?");
        return $stmt->execute([$active ? 1 : 0, $id]);
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) as cnt FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch()['cnt'] > 0;
    }

    // Métodos para password reset
    public function createPasswordReset(string $email, string $token): bool
    {
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $stmt = $this->db->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
        return $stmt->execute([$email, $token, $expiresAt]);
    }

    public function findPasswordReset(string $token): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM password_resets WHERE token = ? AND used = 0 AND expires_at > NOW()");
        $stmt->execute([$token]);
        return $stmt->fetch() ?: null;
    }

    public function markPasswordResetUsed(string $token): bool
    {
        $stmt = $this->db->prepare("UPDATE password_resets SET used = 1 WHERE token = ?");
        return $stmt->execute([$token]);
    }
}