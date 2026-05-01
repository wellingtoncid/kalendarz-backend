<?php
namespace Kalendarz\Repositories;

use PDO;

class ShiftRepository {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function findAll(): array {
        $stmt = $this->db->query("SELECT * FROM shifts ORDER BY start_time");
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM shifts WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare("INSERT INTO shifts SET name=?, start_time=?, end_time=?, color=?");
        $stmt->execute([$data['name'], $data['start_time'], $data['end_time'], $data['color'] ?? '#2563EB']);
        return (int)$this->db->lastInsertId();
    }

    public function update(array $data): bool {
        $stmt = $this->db->prepare("UPDATE shifts SET name=?, start_time=?, end_time=?, color=? WHERE id=?");
        return $stmt->execute([$data['name'], $data['start_time'], $data['end_time'], $data['color'] ?? null, $data['id']]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM shifts WHERE id = ?");
        return $stmt->execute([$id]);
    }
}