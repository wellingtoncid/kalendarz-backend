<?php
namespace Kalendarz\Controller;

use Kalendarz\Core\Database;
use Kalendarz\Repositories\AssignmentRepository;
use Kalendarz\Application\Service\AssignmentService;

class AssignmentController
{
    private AssignmentService $service;

    public function __construct()
    {
        $db = Database::getConnection();
        $repo = new AssignmentRepository($db);
        $this->service = new AssignmentService($repo);
    }

    public function handle(string $method, string $uri, array $data): void
    {
        if (($uri === 'assignments' || $uri === 'assignments/') && $method === 'GET') { $this->index(); return; }
        if (preg_match('#^assignments/(\d+)$#', $uri, $m) && $method === 'PUT') { $this->updateStatus((int)$m[1], $data); return; }
        $this->notFound();
    }

    private function index(): void { $status = $_GET['status'] ?: null; $groupId = isset($_GET['schedule_group_id']) ? (int)$_GET['schedule_group_id'] : null; $this->jsonResponse($this->service->findAll($status, $groupId)); }
    private function updateStatus(int $id, array $data): void { try { $this->service->updateStatus($id, $data['status'] ?? ''); $this->jsonResponse(['message' => 'Status updated']); } catch (\Exception $e) { $this->errorResponse($e->getMessage(), 400); } }

    private function jsonResponse(array $data, int $status = 200): void { http_response_code($status); header('Content-Type: application/json'); echo json_encode($data); exit; }
    private function errorResponse(string $message, int $status = 400): void { http_response_code($status); header('Content-Type: application/json'); echo json_encode(['error' => $message]); exit; }
    private function notFound(): void { http_response_code(404); header('Content-Type: application/json'); echo json_encode(['error' => 'Not found']); exit; }
}
