<?php
namespace Kalendarz\Models;

class Volunteer {
    private \PDO $db;
    private string $table = "volunteers";

    public ?int $id;
    public ?string $name;
    public ?string $email;
    public ?string $phone;
    public ?string $skills;
    public ?string $available_days;
    public ?string $notes;

    public function __construct(\PDO $db) { $this->db = $db; }

    public function all(): array {
        $sql = "SELECT v.*, GROUP_CONCAT(m.name SEPARATOR ', ') as ministry_names 
                FROM {$this->table} v 
                LEFT JOIN volunteer_ministries vm ON v.id = vm.volunteer_id AND vm.active = TRUE
                LEFT JOIN ministries m ON vm.ministry_id = m.id
                WHERE v.active = TRUE GROUP BY v.id ORDER BY v.name";
        return $this->db->query($sql)->fetchAll();
    }

    public function find(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(): bool {
        $stmt = $this->db->prepare("INSERT INTO {$this->table} SET name=?, email=?, phone=?, skills=?, available_days=?, notes=?");
        return $stmt->execute([$this->name, $this->email, $this->phone, $this->skills, $this->available_days, $this->notes]);
    }

    public function update(): bool {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET name=?, email=?, phone=?, skills=?, available_days=?, notes=? WHERE id=?");
        return $stmt->execute([$this->name, $this->email, $this->phone, $this->skills, $this->available_days, $this->notes, $this->id]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET active=FALSE WHERE id=?");
        return $stmt->execute([$id]);
    }

    public function setData(array $data): void {
        $this->name = $data['name'] ?? null;
        $this->email = $data['email'] ?? null;
        $this->phone = $data['phone'] ?? null;
        $this->skills = $data['skills'] ?? null;
        $this->available_days = $data['available_days'] ?? null;
        $this->notes = $data['notes'] ?? null;
        $this->id = $data['id'] ?? null;
    }
}