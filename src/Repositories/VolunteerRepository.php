<?php
namespace Kalendarz\Repositories;

use PDO;

class VolunteerRepository {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function findAll(): array {
        $sql = "SELECT v.*, GROUP_CONCAT(m.name SEPARATOR ', ') as ministry_names 
                FROM volunteers v 
                LEFT JOIN volunteer_ministries vm ON v.id = vm.volunteer_id AND vm.active = TRUE
                LEFT JOIN ministries m ON vm.ministry_id = m.id
                WHERE v.active = TRUE 
                GROUP BY v.id
                ORDER BY v.name";
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM volunteers WHERE id = ? AND active = TRUE");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByMinistry(int $ministryId): array {
        $stmt = $this->db->prepare("SELECT v.* FROM volunteers v 
                INNER JOIN volunteer_ministries vm ON v.id = vm.volunteer_id
                WHERE vm.ministry_id = ? AND vm.active = TRUE AND v.active = TRUE 
                ORDER BY v.name");
        $stmt->execute([$ministryId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare("INSERT INTO volunteers SET name=?, email=?, phone=?, skills=?, available_days=?, notes=?");
        $stmt->execute([$data['name'], $data['email'] ?? null, $data['phone'] ?? null, $data['skills'] ?? null, $data['available_days'] ?? null, $data['notes'] ?? null]);
        return (int)$this->db->lastInsertId();
    }

    public function update(array $data): bool {
        $stmt = $this->db->prepare("UPDATE volunteers SET name=?, email=?, phone=?, skills=?, available_days=?, notes=? WHERE id=?");
        return $stmt->execute([$data['name'], $data['email'] ?? null, $data['phone'] ?? null, $data['skills'] ?? null, $data['available_days'] ?? null, $data['notes'] ?? null, $data['id']]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("UPDATE volunteers SET active = FALSE WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function count(): int {
        return (int)$this->db->query("SELECT COUNT(*) as cnt FROM volunteers WHERE active = TRUE")->fetch()['cnt'];
    }
}