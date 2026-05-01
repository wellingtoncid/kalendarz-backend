<?php
namespace Kalendarz\Models;

class Shift {
    private \PDO $db;
    private string $table = "shifts";

    public function __construct(\PDO $db) { $this->db = $db; }

    public function all(): array {
        return $this->db->query("SELECT s.*, m.name as ministry_name FROM {$this->table} s LEFT JOIN ministries m ON s.ministry_id = m.id ORDER BY s.name")->fetchAll();
    }

    public function find(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): bool {
        $stmt = $this->db->prepare("INSERT INTO {$this->table} SET ministry_id=?, name=?, day_of_week=?, start_time=?, end_time=?, description=?");
        return $stmt->execute([$data['ministry_id'] ?? null, $data['name'] ?? '', $data['day_of_week'] ?? 0, $data['start_time'] ?? null, $data['end_time'] ?? null, $data['description'] ?? null]);
    }

    public function update(array $data): bool {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET ministry_id=?, name=?, day_of_week=?, start_time=?, end_time=?, description=? WHERE id=?");
        return $stmt->execute([$data['ministry_id'] ?? null, $data['name'] ?? '', $data['day_of_week'] ?? 0, $data['start_time'] ?? null, $data['end_time'] ?? null, $data['description'] ?? null, $data['id'] ?? null]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id=?");
        return $stmt->execute([$id]);
    }
}