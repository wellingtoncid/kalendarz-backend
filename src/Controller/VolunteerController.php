<?php
namespace Kalendarz\Controller;

use Kalendarz\Core\Database;
use Kalendarz\Repositories\VolunteerRepository;
use Kalendarz\Application\Service\VolunteerService;

class VolunteerController
{
    private VolunteerService $service;

    public function __construct()
    {
        $db = Database::getConnection();
        $repo = new VolunteerRepository($db);
        $this->service = new VolunteerService($repo);
    }

    public function handle(string $method, string $uri, array $data): void
    {
        if (($uri === 'volunteers' || $uri === 'volunteers/') && $method === 'GET') { $this->index(); return; }
        if (($uri === 'volunteers' || $uri === 'volunteers/') && $method === 'POST') { $this->store($data); return; }
        if (preg_match('#^volunteers/(\d+)$#', $uri, $m) && $method === 'GET') { $this->show((int)$m[1]); return; }
        if (preg_match('#^volunteers/(\d+)$#', $uri, $m) && $method === 'PUT') { $this->update((int)$m[1], $data); return; }
        if (preg_match('#^volunteers/(\d+)$#', $uri, $m) && $method === 'DELETE') { $this->destroy((int)$m[1]); return; }
        $this->notFound();
    }

    private function index(): void { $this->jsonResponse($this->service->findAll()); }
    private function show(int $id): void { $volunteer = $this->service->findById($id); if (!$volunteer) { $this->errorResponse('Volunteer not found', 404); return; } $this->jsonResponse($volunteer); }
    private function store(array $data): void { try { $id = $this->service->create($data); $this->jsonResponse(['message' => 'Created', 'id' => $id], 201); } catch (\Exception $e) { $this->errorResponse($e->getMessage(), 400); } }
    private function update(int $id, array $data): void { try { $this->service->update($id, $data); $this->jsonResponse(['message' => 'Updated']); } catch (\Exception $e) { $this->errorResponse($e->getMessage(), 400); } }
    private function destroy(int $id): void { $this->service->delete($id); $this->jsonResponse(['message' => 'Deleted']); }

    private function jsonResponse(array $data, int $status = 200): void { http_response_code($status); header('Content-Type: application/json'); echo json_encode($data); exit; }
    private function errorResponse(string $message, int $status = 400): void { http_response_code($status); header('Content-Type: application/json'); echo json_encode(['error' => $message]); exit; }
    private function notFound(): void { http_response_code(404); header('Content-Type: application/json'); echo json_encode(['error' => 'Not found']); exit; }
}
