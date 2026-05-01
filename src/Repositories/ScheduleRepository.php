<?php
namespace Kalendarz\Repositories;

use PDO;

class ScheduleRepository {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function findAll(): array {
        $stmt = $this->db->query("SELECT s.*, m.name as ministry_name 
            FROM schedules s 
            LEFT JOIN ministries m ON s.ministry_id = m.id 
            ORDER BY s.event_date DESC");
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT s.*, m.name as ministry_name 
            FROM schedules s 
            LEFT JOIN ministries m ON s.ministry_id = m.id 
            WHERE s.id = ?");
        $stmt->execute([$id]);
        $schedule = $stmt->fetch();
        if ($schedule) {
            $schedule['assignments'] = $this->getAssignments($id);
        }
        return $schedule;
    }

    public function findUpcoming(): array {
        $stmt = $this->db->query("SELECT s.*, m.name as ministry_name 
            FROM schedules s 
            LEFT JOIN ministries m ON s.ministry_id = m.id 
            WHERE s.event_date >= CURDATE() 
            ORDER BY s.event_date ASC");
        return $stmt->fetchAll();
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare("INSERT INTO schedules SET ministry_id=?, title=?, event_date=?, event_time=?, description=?, status=?, created_by=?");
        $stmt->execute([
            $data['ministry_id'], 
            $data['title'], 
            $data['event_date'], 
            $data['event_time'] ?? null, 
            $data['description'] ?? null, 
            $data['status'] ?? 'draft',
            $data['created_by'] ?? null
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(array $data): bool {
        $stmt = $this->db->prepare("UPDATE schedules SET ministry_id=?, title=?, event_date=?, event_time=?, description=?, status=? WHERE id=?");
        return $stmt->execute([
            $data['ministry_id'], 
            $data['title'], 
            $data['event_date'], 
            $data['event_time'] ?? null, 
            $data['description'] ?? null, 
            $data['status'] ?? 'draft',
            $data['id']
        ]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM schedules WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getAssignments(int $scheduleId): array {
        $stmt = $this->db->prepare("SELECT sa.*, v.name as volunteer_name 
            FROM schedule_assignments sa 
            LEFT JOIN volunteers v ON sa.volunteer_id = v.id 
            WHERE sa.schedule_id = ?");
        $stmt->execute([$scheduleId]);
        return $stmt->fetchAll();
    }

    public function count(): int {
        return (int)$this->db->query("SELECT COUNT(*) as cnt FROM schedules")->fetch()['cnt'];
    }

    public function countThisMonth(): int {
        $stmt = $this->db->query("SELECT COUNT(*) as cnt FROM schedules WHERE MONTH(event_date) = MONTH(CURDATE()) AND YEAR(event_date) = YEAR(CURDATE())");
        return (int)$stmt->fetch()['cnt'];
    }
}