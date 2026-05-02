<?php
namespace Kalendarz\Repositories;

use PDO;

class ShiftRepository {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function findAll(): array {
        $stmt = $this->db->query("SELECT * FROM shifts WHERE active = TRUE ORDER BY day_of_week, start_time");
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM shifts WHERE id = ? AND active = TRUE");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare("INSERT INTO shifts SET ministry_id=?, name=?, day_of_week=?, start_time=?, end_time=?, description=?");
        $stmt->execute([
            $data['ministry_id'] ?? null,
            $data['name'],
            $data['day_of_week'] ?? 0,
            $data['start_time'],
            $data['end_time'],
            $data['description'] ?? null
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(array $data): bool {
        $stmt = $this->db->prepare("UPDATE shifts SET ministry_id=?, name=?, day_of_week=?, start_time=?, end_time=?, description=? WHERE id=?");
        return $stmt->execute([
            $data['ministry_id'] ?? null,
            $data['name'],
            $data['day_of_week'] ?? 0,
            $data['start_time'],
            $data['end_time'],
            $data['description'] ?? null,
            $data['id']
        ]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("UPDATE shifts SET active = FALSE WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
