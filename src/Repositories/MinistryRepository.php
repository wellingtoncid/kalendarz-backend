<?php
namespace Kalendarz\Repositories;

use PDO;

class MinistryRepository {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function findAll(): array {
        $stmt = $this->db->query("SELECT m.*, u.name as leader_name FROM ministries m LEFT JOIN users u ON m.leader_id = u.id ORDER BY m.name");
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT m.*, u.name as leader_name FROM ministries m LEFT JOIN users u ON m.leader_id = u.id WHERE m.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
    public function create(array $data): int
    {
        $stmt = $this->db->prepare("INSERT INTO ministries SET name=?, description=?, leader_id=?, color=?");
        $stmt->execute([
            $data['name'],
            $data['description'] ?? null,
            $data['leader_id'] ?? null,
            $data['color'] ?? '#2563EB'
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(array $data): bool
    {
        $stmt = $this->db->prepare("UPDATE ministries SET name=?, description=?, leader_id=?, color=? WHERE id=?");
        return $stmt->execute([
            $data['name'],
            $data['description'] ?? null,
            $data['leader_id'] ?? null,
            $data['color'] ?? '#2563EB',
            $data['id']
        ]);
    }
    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM ministries WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function count(): int {
        return (int)$this->db->query("SELECT COUNT(*) as cnt FROM ministries")->fetch()['cnt'];
    }
}