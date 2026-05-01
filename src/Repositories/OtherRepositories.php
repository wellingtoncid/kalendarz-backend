<?php
namespace Kalendarz\Repositories;

use PDO;

class MinistryRepository {
    private PDO $db;

    public function __construct(PDO $db) { $this->db = $db; }

    public function findAll(): array {
        return $this->db->query("SELECT * FROM ministries ORDER BY name")->fetchAll();
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM ministries WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare("INSERT INTO ministries SET name=?, description=?, leader_id=?");
        $stmt->execute([$data['name'], $data['description'] ?? null, $data['leader_id'] ?? null]);
        return (int)$this->db->lastInsertId();
    }

    public function update(array $data): bool {
        $stmt = $this->db->prepare("UPDATE ministries SET name=?, description=?, leader_id=? WHERE id=?");
        return $stmt->execute([$data['name'], $data['description'] ?? null, $data['leader_id'] ?? null, $data['id']]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM ministries WHERE id=?");
        return $stmt->execute([$id]);
    }

    public function count(): int {
        return (int)$this->db->query("SELECT COUNT(*) as cnt FROM ministries")->fetch()['cnt'];
    }
}

class ScheduleRepository {
    private PDO $db;

    public function __construct(PDO $db) { $this->db = $db; }

    public function findAll(): array {
        return $this->db->query("SELECT s.*, m.name as ministry_name FROM schedules s LEFT JOIN ministries m ON s.ministry_id = m.id ORDER BY s.event_date DESC")->fetchAll();
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT s.*, m.name as ministry_name FROM schedules s LEFT JOIN ministries m ON s.ministry_id = m.id WHERE s.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare("INSERT INTO schedules SET ministry_id=?, title=?, event_date=?, event_time=?, description=?, status=?, created_by=?");
        $stmt->execute([$data['ministry_id'] ?? null, $data['title'] ?? '', $data['event_date'] ?? null, $data['event_time'] ?? null, $data['description'] ?? null, $data['status'] ?? 'draft', $data['created_by'] ?? null]);
        return (int)$this->db->lastInsertId();
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM schedules WHERE id=?");
        return $stmt->execute([$id]);
    }

    public function count(): int {
        return (int)$this->db->query("SELECT COUNT(*) as cnt FROM schedules")->fetch()['cnt'];
    }

    public function countThisMonth(): int {
        return (int)$this->db->query("SELECT COUNT(*) as cnt FROM schedules WHERE MONTH(event_date) = MONTH(CURRENT_DATE()) AND YEAR(event_date) = YEAR(CURRENT_DATE())")->fetch()['cnt'];
    }
}

class ShiftRepository {
    private PDO $db;

    public function __construct(PDO $db) { $this->db = $db; }

    public function findAll(): array {
        return $this->db->query("SELECT s.*, m.name as ministry_name FROM shifts s LEFT JOIN ministries m ON s.ministry_id = m.id ORDER BY s.name")->fetchAll();
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM shifts WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare("INSERT INTO shifts SET ministry_id=?, name=?, day_of_week=?, start_time=?, end_time=?, description=?");
        $stmt->execute([$data['ministry_id'] ?? null, $data['name'] ?? '', $data['day_of_week'] ?? 0, $data['start_time'] ?? null, $data['end_time'] ?? null, $data['description'] ?? null]);
        return (int)$this->db->lastInsertId();
    }

    public function update(array $data): bool {
        $stmt = $this->db->prepare("UPDATE shifts SET ministry_id=?, name=?, day_of_week=?, start_time=?, end_time=?, description=? WHERE id=?");
        return $stmt->execute([$data['ministry_id'] ?? null, $data['name'] ?? '', $data['day_of_week'] ?? 0, $data['start_time'] ?? null, $data['end_time'] ?? null, $data['description'] ?? null, $data['id']]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM shifts WHERE id=?");
        return $stmt->execute([$id]);
    }
}

class AssignmentRepository {
    private PDO $db;

    public function __construct(PDO $db) { $this->db = $db; }

    public function findAll(?string $status = null): array {
        $sql = "SELECT sa.*, s.title as schedule_title, s.event_date, v.name as volunteer_name, r.name as role_name 
                FROM schedule_assignments sa 
                LEFT JOIN schedules s ON sa.schedule_id = s.id 
                LEFT JOIN volunteers v ON sa.volunteer_id = v.id
                LEFT JOIN roles r ON sa.role_id = r.id";
        if ($status) $sql .= " WHERE sa.status = '$status'";
        $sql .= " ORDER BY s.event_date ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function countPending(): int {
        return (int)$this->db->query("SELECT COUNT(*) as cnt FROM schedule_assignments WHERE status = 'pending'")->fetch()['cnt'];
    }

    public function updateStatus(int $id, string $status): bool {
        $stmt = $this->db->prepare("UPDATE schedule_assignments SET status = ? WHERE id = ?");
        return $stmt->execute([$status, $id]);
    }
}