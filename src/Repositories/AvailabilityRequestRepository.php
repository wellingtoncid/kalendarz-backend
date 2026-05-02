<?php
namespace Kalendarz\Repositories;

use PDO;

class AvailabilityRequestRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findAll(): array
    {
        return $this->db->query("SELECT ar.*, m.name as ministry_name, sg.name as schedule_name FROM availability_requests ar LEFT JOIN ministries m ON ar.ministry_id = m.id LEFT JOIN schedule_groups sg ON ar.schedule_group_id = sg.id ORDER BY ar.created_at DESC")->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT ar.*, m.name as ministry_name FROM availability_requests ar LEFT JOIN ministries m ON ar.ministry_id = m.id WHERE ar.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByToken(string $token): ?array
    {
        $stmt = $this->db->prepare("SELECT ar.*, m.name as ministry_name FROM availability_requests ar LEFT JOIN ministries m ON ar.ministry_id = m.id WHERE ar.token = ? AND ar.status = 'active'");
        $stmt->execute([$token]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $token = bin2hex(random_bytes(32));
        $stmt = $this->db->prepare("INSERT INTO availability_requests SET name=?, ministry_id=?, schedule_group_id=?, token=?, start_date=?, end_date=?, expires_at=?, status=?");
        $stmt->execute([
            $data['name'],
            $data['ministry_id'],
            $data['schedule_group_id'] ?? null,
            $token,
            $data['start_date'],
            $data['end_date'],
            $data['expires_at'] ?? null,
            'active'
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("UPDATE availability_requests SET name=?, ministry_id=?, start_date=?, end_date=?, expires_at=?, status=? WHERE id=?");
        return $stmt->execute([
            $data['name'],
            $data['ministry_id'],
            $data['start_date'],
            $data['end_date'],
            $data['expires_at'] ?? null,
            $data['status'] ?? 'active',
            $data['id']
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM availability_requests WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getEvents(int $requestId): array
    {
        $request = $this->findById($requestId);
        if (!$request) return [];

        $stmt = $this->db->prepare("SELECT DISTINCT event_date, event_time FROM schedules s JOIN schedule_groups sg ON s.schedule_group_id = sg.id WHERE sg.ministry_id = ? AND s.event_date BETWEEN ? AND ? ORDER BY event_date");
        $stmt->execute([$request['ministry_id'], $request['start_date'], $request['end_date']]);
        return $stmt->fetchAll();
    }

    public function getVolunteers(int $ministryId): array
    {
        $stmt = $this->db->prepare("SELECT u.id, u.name, u.email, u.phone FROM users u JOIN user_ministries um ON u.id = um.user_id WHERE um.ministry_id = ? AND um.active = TRUE AND u.active = TRUE ORDER BY u.name");
        $stmt->execute([$ministryId]);
        return $stmt->fetchAll();
    }

    public function saveResponse(array $data): bool
    {
        $stmt = $this->db->prepare("INSERT INTO availability_responses (availability_request_id, user_id, event_date, status) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status)");
        return $stmt->execute([
            $data['availability_request_id'],
            $data['volunteer_id'] ?? $data['user_id'],
            $data['event_date'],
            $data['status'] ?? 'available'
        ]);
    }

    public function getResponses(int $requestId): array
    {
        $stmt = $this->db->prepare("SELECT ar.*, u.name as volunteer_name FROM availability_responses ar JOIN users u ON ar.user_id = u.id WHERE ar.availability_request_id = ? ORDER BY u.name, ar.event_date");
        $stmt->execute([$requestId]);
        return $stmt->fetchAll();
    }

    public function getResponsesByVolunteer(int $requestId, int $volunteerId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM availability_responses WHERE availability_request_id = ? AND user_id = ?");
        $stmt->execute([$requestId, $volunteerId]);
        return $stmt->fetchAll();
    }
}
