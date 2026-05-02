<?php
namespace Kalendarz\Repositories;

use PDO;

class AssignmentRepository {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function findAll(?string $status = null, ?int $scheduleGroupId = null): array {
        $sql = "SELECT sa.*, s.title as event_title, s.event_date, s.event_time, sg.name as schedule_group_name, u.name as user_name, u.email as user_email, r.name as role_name
            FROM schedule_assignments sa
            JOIN schedules s ON sa.schedule_id = s.id
            JOIN schedule_groups sg ON s.schedule_group_id = sg.id
            LEFT JOIN users u ON sa.user_id = u.id
            LEFT JOIN schedule_roles r ON sa.role_id = r.id";
        $conditions = [];
        $params = [];
        if ($status) { $conditions[] = "sa.status = ?"; $params[] = $status; }
        if ($scheduleGroupId) { $conditions[] = "sg.id = ?"; $params[] = $scheduleGroupId; }
        if (count($conditions) > 0) { $sql .= " WHERE " . implode(' AND ', $conditions); }
        $sql .= " ORDER BY s.event_date ASC, s.event_time ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findBySchedule(int $scheduleId): array {
        $stmt = $this->db->prepare("SELECT sa.*, u.name as user_name, u.email as user_email
            FROM schedule_assignments sa
            LEFT JOIN users u ON sa.user_id = u.id
            WHERE sa.schedule_id = ?");
        $stmt->execute([$scheduleId]);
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
