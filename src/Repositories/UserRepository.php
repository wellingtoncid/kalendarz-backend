<?php
namespace Kalendarz\Repositories;

use PDO;

class UserRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findAll(): array
    {
        $sql = "SELECT u.*, GROUP_CONCAT(m.name SEPARATOR ', ') as ministry_names 
                FROM users u 
                LEFT JOIN user_ministries um ON u.id = um.user_id AND um.active = TRUE
                LEFT JOIN ministries m ON um.ministry_id = m.id
                WHERE u.active = TRUE 
                GROUP BY u.id
                ORDER BY u.name";
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT u.* FROM users u WHERE u.id = ? AND u.active = TRUE");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByMinistry(int $ministryId): array
    {
        $stmt = $this->db->prepare("SELECT u.* FROM users u 
                INNER JOIN user_ministries um ON u.id = um.user_id
                WHERE um.ministry_id = ? AND um.active = TRUE AND u.active = TRUE 
                ORDER BY u.name");
        $stmt->execute([$ministryId]);
        return $stmt->fetchAll();
    }

    public function findByArea(int $areaId): array
    {
        $stmt = $this->db->prepare("SELECT u.* FROM users u 
                INNER JOIN user_ministries um ON u.id = um.user_id
                WHERE um.area_id = ? AND um.active = TRUE AND u.active = TRUE 
                ORDER BY u.name");
        $stmt->execute([$areaId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("INSERT INTO users SET name=?, email=?, phone=?, password=?, role=?, skills=?, available_days=?, birth_date=?, notes=?, active=?");
        $stmt->execute([
            $data['name'],
            $data['email'] ?? null,
            $data['phone'] ?? null,
            $data['password'] ?? null,
            $data['role'] ?? 'volunteer',
            $data['skills'] ?? null,
            $data['available_days'] ?? null,
            $data['birth_date'] ?? null,
            $data['notes'] ?? null,
            $data['active'] ?? 1
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(array $data): bool
    {
        $fields = ['name', 'email', 'phone', 'skills', 'available_days', 'birth_date', 'notes', 'active'];
        $setParts = [];
        $values = [];
        foreach ($fields as $f) {
            if (isset($data[$f])) {
                $setParts[] = "$f = ?";
                $values[] = $data[$f];
            }
        }
        $values[] = $data['id'];
        $stmt = $this->db->prepare("UPDATE users SET " . implode(', ', $setParts) . " WHERE id = ?");
        return $stmt->execute($values);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET active = FALSE WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function count(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) as cnt FROM users WHERE active = TRUE")->fetch()['cnt'];
    }
}
