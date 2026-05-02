<?php
namespace Kalendarz\Controller;

use Kalendarz\Core\Database;
use Kalendarz\Repositories\AvailabilityRepository;
use Kalendarz\Repositories\AvailabilityRequestRepository;
use Kalendarz\Application\Service\AvailabilityService;
use Kalendarz\Application\Service\AvailabilityRequestService;

class AvailabilityController
{
    private AvailabilityService $availabilityService;
    private AvailabilityRequestService $requestService;
    private AvailabilityRequestRepository $requestRepo;

    public function __construct()
    {
        $db = Database::getConnection();

        $availRepo = new AvailabilityRepository($db);
        $this->availabilityService = new AvailabilityService($availRepo);

        $requestRepo = new AvailabilityRequestRepository($db);
        $this->requestRepo = $requestRepo;
        $this->requestService = new AvailabilityRequestService($requestRepo);
    }

    public function handle(string $method, string $uri, array $data): void
    {
        // Public endpoints (no auth required)
        if (preg_match('#^availability/([a-f0-9]+)$#', $uri, $m) && $method === 'GET') { $this->publicGet($m[1]); return; }
        if (preg_match('#^availability/([a-f0-9]+)$#', $uri, $m) && $method === 'POST') { $this->publicSaveResponse($m[1], $data); return; }

        // Availability CRUD (volunteer availability)
        if (($uri === 'availabilities' || $uri === 'availabilities/') && $method === 'GET') { $this->index(); return; }
        if (($uri === 'availabilities' || $uri === 'availabilities/') && $method === 'POST') { $this->store($data); return; }
        if (preg_match('#^availabilities/(\d+)$#', $uri, $m) && $method === 'DELETE') { $this->destroy((int)$m[1]); return; }

        // Availability Requests CRUD
        if (($uri === 'availability-requests' || $uri === 'availability-requests/') && $method === 'GET') { $this->requestIndex(); return; }
        if (($uri === 'availability-requests' || $uri === 'availability-requests/') && $method === 'POST') { $this->requestStore($data); return; }
        if (preg_match('#^availability-requests/(\d+)$#', $uri, $m) && $method === 'GET') { $this->requestShow((int)$m[1]); return; }
        if (preg_match('#^availability-requests/(\d+)$#', $uri, $m) && $method === 'PUT') { $this->requestUpdate((int)$m[1], $data); return; }
        if (preg_match('#^availability-requests/(\d+)$#', $uri, $m) && $method === 'DELETE') { $this->requestDestroy((int)$m[1]); return; }

        $this->notFound();
    }

    // Volunteer availability
    private function index(): void { $this->jsonResponse($this->availabilityService->findAll()); }
    private function store(array $data): void { try { $id = $this->availabilityService->create($data); $this->jsonResponse(['message' => 'Created', 'id' => $id], 201); } catch (\Exception $e) { $this->errorResponse($e->getMessage(), 400); } }
    private function destroy(int $id): void { $this->availabilityService->delete($id); $this->jsonResponse(['message' => 'Deleted']); }

    // Availability Requests
    private function requestIndex(): void { $this->jsonResponse($this->requestService->findAll()); }
    private function requestShow(int $id): void { $request = $this->requestService->findById($id); if (!$request) { $this->errorResponse('Not found', 404); return; } $request['events'] = $this->requestRepo->getEvents($id); $request['responses'] = $this->requestRepo->getResponses($id); $this->jsonResponse($request); }
    private function requestStore(array $data): void { try { $this->jsonResponse($this->requestService->create($data), 201); } catch (\Exception $e) { $this->errorResponse($e->getMessage(), 400); } }
    private function requestUpdate(int $id, array $data): void { try { $this->requestService->update($id, $data); $this->jsonResponse(['message' => 'Updated']); } catch (\Exception $e) { $this->errorResponse($e->getMessage(), 400); } }
    private function requestDestroy(int $id): void { $this->requestService->delete($id); $this->jsonResponse(['message' => 'Deleted']); }

    // Public endpoints
    private function publicGet(string $token): void
    {
        $request = $this->requestService->findByToken($token);
        if (!$request) { $this->jsonResponse(['error' => 'Invalid or expired token'], 404); return; }
        $request['events'] = $this->requestRepo->getEvents($request['id']);
        $request['volunteers'] = $this->requestRepo->getVolunteers($request['ministry_id']);
        $this->jsonResponse($request);
    }

    private function publicSaveResponse(string $token, array $data): void
    {
        $request = $this->requestService->findByToken($token);
        if (!$request) { $this->jsonResponse(['error' => 'Invalid or expired token'], 404); return; }
        try {
            $data['availability_request_id'] = $request['id'];
            $this->requestService->saveResponse($data);
            $this->jsonResponse(['message' => 'Response saved']);
        } catch (\Exception $e) {
            $this->jsonResponse(['error' => $e->getMessage()], 400);
        }
    }

    private function jsonResponse(array $data, int $status = 200): void { http_response_code($status); header('Content-Type: application/json'); echo json_encode($data); exit; }
    private function errorResponse(string $message, int $status = 400): void { http_response_code($status); header('Content-Type: application/json'); echo json_encode(['error' => $message]); exit; }
    private function notFound(): void { http_response_code(404); header('Content-Type: application/json'); echo json_encode(['error' => 'Not found']); exit; }
}
