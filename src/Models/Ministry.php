<?php
namespace Kalendarz\Models;

class Ministry {
    private \PDO $db;
    private string $table = "ministries";

    public ?int $id;
    public ?string $name;
    public ?string $description;
    public ?int $leader_id;

    public function __construct(\PDO $db) { $this->db = $db; }

    public function all(): array {
        return $this->db->query("SELECT * FROM {$this->table} ORDER BY name")->fetchAll();
    }

    public function find(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(): bool {
        $stmt = $this->db->prepare("INSERT INTO {$this->table} SET name=?, description=?, leader_id=?");
        return $stmt->execute([$this->name, $this->description, $this->leader_id]);
    }

    public function update(): bool {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET name=?, description=?, leader_id=? WHERE id=?");
        return $stmt->execute([$this->name, $this->description, $this->leader_id, $this->id]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id=?");
        return $stmt->execute([$id]);
    }

    public function setData(array $data): void {
        $this->name = $data['name'] ?? null;
        $this->description = $data['description'] ?? null;
        $this->leader_id = $data['leader_id'] ?? null;
        $this->id = $data['id'] ?? null;
    }
}