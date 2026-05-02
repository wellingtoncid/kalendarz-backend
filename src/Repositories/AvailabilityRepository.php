<?php
namespace Kalendarz\Repositories;

use PDO;

class AvailabilityRepository {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function findAll(): array {
        $stmt = $this->db->query("SELECT a.*, u.name as user_name FROM availabilities a LEFT JOIN users u ON a.user_id = u.id ORDER BY u.name");
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM availabilities WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByUser(int $userId): ?array {
        $stmt = $this->db->prepare("SELECT * FROM availabilities WHERE user_id = ?");
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if ($row) {
            $row['days'] = json_decode($row['days'] ?? '[]', true);
        }
        return $row;
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare("INSERT INTO availabilities SET user_id=?, days=?");
        $daysJson = json_encode($data['days']);
        $stmt->execute([$data['user_id'], $daysJson]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $userId, array $days): bool {
        $daysJson = json_encode($days);
        $stmt = $this->db->prepare("UPDATE availabilities SET days=? WHERE user_id=?");
        return $stmt->execute([$daysJson, $userId]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM availabilities WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
