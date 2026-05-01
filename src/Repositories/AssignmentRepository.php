<?php
namespace Kalendarz\Repositories;

use PDO;

class AssignmentRepository {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function findAll(?string $status = null): array {
        if ($status) {
            $stmt = $this->db->prepare("SELECT sa.*, s.title as schedule_title, s.event_date, v.name as volunteer_name 
                FROM schedule_assignments sa
                JOIN schedules s ON sa.schedule_id = s.id
                LEFT JOIN volunteers v ON sa.volunteer_id = v.id
                WHERE sa.status = ?
                ORDER BY s.event_date ASC");
            $stmt->execute([$status]);
        } else {
            $stmt = $this->db->query("SELECT sa.*, s.title as schedule_title, s.event_date, v.name as volunteer_name 
                FROM schedule_assignments sa
                JOIN schedules s ON sa.schedule_id = s.id
                LEFT JOIN volunteers v ON sa.volunteer_id = v.id
                ORDER BY s.event_date ASC");
        }
        return $stmt->fetchAll();
    }

    public function updateStatus(int $id, string $status): bool {
        $stmt = $this->db->prepare("UPDATE schedule_assignments SET status = ? WHERE id = ?");
        return $stmt->execute([$status, $id]);
    }

    public function countPending(): int {
        return (int)$this->db->query("SELECT COUNT(*) as cnt FROM schedule_assignments WHERE status = 'pending'")->fetch()['cnt'];
    }
}