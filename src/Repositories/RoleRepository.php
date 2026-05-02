<?php
namespace Kalendarz\Repositories;

use PDO;

class RoleRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findAll(): array
    {
        return $this->db->query("SELECT r.*, m.name as ministry_name FROM roles r LEFT JOIN ministries m ON r.ministry_id = m.id ORDER BY m.name, r.name")->fetchAll();
    }

    public function findByMinistry(int $ministryId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM roles WHERE ministry_id = ? ORDER BY name");
        $stmt->execute([$ministryId]);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM roles WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("INSERT INTO roles SET ministry_id=?, name=?, description=?, required_skills=?");
        $stmt->execute([
            $data['ministry_id'],
            $data['name'],
            $data['description'] ?? null,
            $data['required_skills'] ?? null
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(array $data): bool
    {
        $stmt = $this->db->prepare("UPDATE roles SET ministry_id=?, name=?, description=?, required_skills=? WHERE id=?");
        return $stmt->execute([
            $data['ministry_id'],
            $data['name'],
            $data['description'] ?? null,
            $data['required_skills'] ?? null,
            $data['id']
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM roles WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
