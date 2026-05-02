<?php
namespace Kalendarz\Repositories;

use PDO;

class AreaRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findAll(): array
    {
        $sql = "SELECT ma.*, m.name as ministry_name, u.name as leader_name 
                FROM ministry_areas ma 
                LEFT JOIN ministries m ON ma.ministry_id = m.id 
                LEFT JOIN users u ON ma.leader_id = u.id
                ORDER BY m.name, ma.name";
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT ma.*, m.name as ministry_name, u.name as leader_name 
            FROM ministry_areas ma 
            LEFT JOIN ministries m ON ma.ministry_id = m.id 
            LEFT JOIN users u ON ma.leader_id = u.id
            WHERE ma.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByMinistry(int $ministryId): array
    {
        $stmt = $this->db->prepare("SELECT ma.*, u.name as leader_name FROM ministry_areas ma 
            LEFT JOIN users u ON ma.leader_id = u.id 
            WHERE ma.ministry_id = ? AND ma.active = TRUE ORDER BY ma.name");
        $stmt->execute([$ministryId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("INSERT INTO ministry_areas SET name=?, ministry_id=?, description=?, leader_id=?, active=?");
        $stmt->execute([
            $data['name'],
            $data['ministry_id'],
            $data['description'] ?? null,
            $data['leader_id'] ?? null,
            $data['active'] ?? 1
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(array $data): bool
    {
        $stmt = $this->db->prepare("UPDATE ministry_areas SET name=?, description=?, leader_id=?, active=?, ministry_id=? WHERE id=?");
        return $stmt->execute([
            $data['name'],
            $data['description'] ?? null,
            $data['leader_id'] ?? null,
            $data['active'] ?? 1,
            $data['ministry_id'] ?? null,
            $data['id']
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE ministry_areas SET active = FALSE WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
