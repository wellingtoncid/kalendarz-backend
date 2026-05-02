<?php
namespace Kalendarz\Repositories;

use PDO;

class PositionRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findAll(): array
    {
        $sql = "SELECT ap.*, ma.name as area_name, m.name as ministry_name 
                FROM area_positions ap 
                LEFT JOIN ministry_areas ma ON ap.area_id = ma.id 
                LEFT JOIN ministries m ON ma.ministry_id = m.id 
                ORDER BY ma.name, ap.name";
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT ap.*, ma.name as area_name, m.name as ministry_name 
            FROM area_positions ap 
            LEFT JOIN ministry_areas ma ON ap.area_id = ma.id 
            LEFT JOIN ministries m ON ma.ministry_id = m.id 
            WHERE ap.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByArea(int $areaId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM area_positions WHERE area_id = ? AND active = TRUE ORDER BY name");
        $stmt->execute([$areaId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("INSERT INTO area_positions SET name=?, area_id=?, max_people=?, active=?");
        $stmt->execute([
            $data['name'],
            $data['area_id'],
            $data['max_people'] ?? 1,
            $data['active'] ?? 1
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(array $data): bool
    {
        $stmt = $this->db->prepare("UPDATE area_positions SET name=?, max_people=?, active=? WHERE id=?");
        return $stmt->execute([
            $data['name'],
            $data['max_people'] ?? 1,
            $data['active'] ?? 1,
            $data['id']
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE area_positions SET active = FALSE WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
