<?php
namespace Kalendarz\Models;

class Schedule {
    private \PDO $db;
    private string $table = "schedules";

    public function __construct(\PDO $db) { $this->db = $db; }

    public function all(): array {
        return $this->db->query("SELECT s.*, m.name as ministry_name FROM {$this->table} s LEFT JOIN ministries m ON s.ministry_id = m.id ORDER BY s.event_date DESC")->fetchAll();
    }

    public function find(int $id): ?array {
        $stmt = $this->db->prepare("SELECT s.*, m.name as ministry_name FROM {$this->table} s LEFT JOIN ministries m ON s.ministry_id = m.id WHERE s.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): bool {
        $stmt = $this->db->prepare("INSERT INTO {$this->table} SET ministry_id=?, title=?, event_date=?, event_time=?, description=?, status=?, created_by=?");
        return $stmt->execute([$data['ministry_id'] ?? null, $data['title'] ?? '', $data['event_date'] ?? null, $data['event_time'] ?? null, $data['description'] ?? null, $data['status'] ?? 'draft', $data['created_by'] ?? null]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id=?");
        return $stmt->execute([$id]);
    }
}