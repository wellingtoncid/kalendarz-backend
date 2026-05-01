<?php
namespace Kalendarz\Repositories;

use PDO;

class MinistryRepository {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function findAll(): array {
        $stmt = $this->db->query("SELECT * FROM ministries ORDER BY name");
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM ministries WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare("INSERT INTO ministries SET name=?, description=?, color=?");
        $stmt->execute([$data['name'], $data['description'] ?? null, $data['color'] ?? '#2563EB']);
        return (int)$this->db->lastInsertId();
    }

    public function update(array $data): bool {
        $stmt = $this->db->prepare("UPDATE ministries SET name=?, description=?, color=? WHERE id=?");
        return $stmt->execute([$data['name'], $data['description'] ?? null, $data['color'] ?? null, $data['id']]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM ministries WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function count(): int {
        return (int)$this->db->query("SELECT COUNT(*) as cnt FROM ministries")->fetch()['cnt'];
    }
}