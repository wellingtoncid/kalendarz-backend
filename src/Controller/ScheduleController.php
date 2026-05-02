<?php
namespace Kalendarz\Controller;

use Kalendarz\Core\Database;
use Kalendarz\Repositories\ScheduleRepository;
use Kalendarz\Repositories\ScheduleGroupRepository;
use Kalendarz\Application\Service\ScheduleService;
use Kalendarz\Application\Service\ScheduleGroupService;
use Kalendarz\Application\Service\ScheduleGenerationService;

class ScheduleController
{
    private ScheduleService $scheduleService;
    private ScheduleGroupService $groupService;
    private ScheduleGroupRepository $groupRepo;

    public function __construct()
    {
        $db = Database::getConnection();

        $scheduleRepo = new ScheduleRepository($db);
        $this->scheduleService = new ScheduleService($scheduleRepo);

        $groupRepo = new ScheduleGroupRepository($db);
        $this->groupRepo = $groupRepo;
        $this->groupService = new ScheduleGroupService($groupRepo);
    }

    public function handle(string $method, string $uri, array $data): void
    {
        // Schedule CRUD
        if (($uri === 'schedules' || $uri === 'schedules/') && $method === 'GET') { $this->index(); return; }
        if (($uri === 'schedules' || $uri === 'schedules/') && $method === 'POST') { $this->store($data); return; }
        if (preg_match('#^schedules/(\d+)$#', $uri, $m) && $method === 'GET') { $this->show((int)$m[1]); return; }
        if (preg_match('#^schedules/(\d+)$#', $uri, $m) && $method === 'PUT') { $this->update((int)$m[1], $data); return; }
        if (preg_match('#^schedules/(\d+)$#', $uri, $m) && $method === 'DELETE') { $this->destroy((int)$m[1]); return; }

        // Schedule Groups CRUD
        if (($uri === 'schedule-groups' || $uri === 'schedule-groups/') && $method === 'GET') { $this->groupIndex(); return; }
        if (($uri === 'schedule-groups' || $uri === 'schedule-groups/') && $method === 'POST') { $this->groupStore($data); return; }
        if (preg_match('#^schedule-groups/(\d+)$#', $uri, $m) && $method === 'GET') { $this->groupShow((int)$m[1]); return; }
        if (preg_match('#^schedule-groups/(\d+)$#', $uri, $m) && $method === 'PUT') { $this->groupUpdate((int)$m[1], $data); return; }
        if (preg_match('#^schedule-groups/(\d+)$#', $uri, $m) && $method === 'DELETE') { $this->groupDestroy((int)$m[1]); return; }

        // Schedule Group sub-resources
        if (preg_match('#^schedule-groups/(\d+)/events$#', $uri, $m) && $method === 'GET') { $this->groupEvents((int)$m[1]); return; }
        if (preg_match('#^schedule-groups/(\d+)/events$#', $uri, $m) && $method === 'POST') { $this->groupGenerateEvents((int)$m[1], $data); return; }
        if (preg_match('#^schedule-groups/(\d+)/roles$#', $uri, $m) && $method === 'GET') { $this->groupRoles((int)$m[1]); return; }
        if (preg_match('#^schedule-groups/(\d+)/roles$#', $uri, $m) && $method === 'POST') { $this->groupAddRole((int)$m[1], $data); return; }
        if (preg_match('#^schedule-groups/(\d+)/generate$#', $uri, $m) && $method === 'POST') { $this->groupGenerate((int)$m[1], $data); return; }
        if (preg_match('#^schedule-groups/(\d+)/confirm$#', $uri, $m) && $method === 'POST') { $this->groupConfirm((int)$m[1]); return; }

        $this->notFound();
    }

    // Schedule CRUD
    private function index(): void { $this->jsonResponse($this->scheduleService->findAll()); }
    private function show(int $id): void { $schedule = $this->scheduleService->findById($id); if (!$schedule) { $this->errorResponse('Schedule not found', 404); return; } $this->jsonResponse($schedule); }
    private function store(array $data): void { try { $id = $this->scheduleService->create($data); $this->jsonResponse(['message' => 'Created', 'id' => $id], 201); } catch (\Exception $e) { $this->errorResponse($e->getMessage(), 400); } }
    private function update(int $id, array $data): void { try { $this->scheduleService->update($id, $data); $this->jsonResponse(['message' => 'Updated']); } catch (\Exception $e) { $this->errorResponse($e->getMessage(), 400); } }
    private function destroy(int $id): void { $this->scheduleService->delete($id); $this->jsonResponse(['message' => 'Deleted']); }

    // Schedule Groups
    private function groupIndex(): void { $this->jsonResponse($this->groupService->findAll()); }
    private function groupShow(int $id): void { $group = $this->groupService->findById($id); if (!$group) { $this->errorResponse('Not found', 404); return; } $group['events'] = $this->groupRepo->getEvents($id); $group['roles'] = $this->groupRepo->getRoles($id); $this->jsonResponse($group); }
    private function groupStore(array $data): void { try { $id = $this->groupService->create($data); $this->jsonResponse(['message' => 'Created', 'id' => $id], 201); } catch (\Exception $e) { $this->errorResponse($e->getMessage(), 400); } }
    private function groupUpdate(int $id, array $data): void { try { $this->groupService->update($id, $data); $this->jsonResponse(['message' => 'Updated']); } catch (\Exception $e) { $this->errorResponse($e->getMessage(), 400); } }
    private function groupDestroy(int $id): void { $this->groupService->delete($id); $this->jsonResponse(['message' => 'Deleted']); }
    private function groupEvents(int $groupId): void { $this->jsonResponse($this->groupRepo->getEvents($groupId)); }
    private function groupGenerateEvents(int $groupId, array $data): void { try { $this->groupService->generateEvents($groupId, $data['events'] ?? []); $this->jsonResponse(['message' => 'Events generated', 'events' => $this->groupRepo->getEvents($groupId)]); } catch (\Exception $e) { $this->errorResponse($e->getMessage(), 400); } }
    private function groupRoles(int $groupId): void { $this->jsonResponse($this->groupRepo->getRoles($groupId)); }
    private function groupAddRole(int $groupId, array $data): void { try { $data['schedule_group_id'] = $groupId; $this->groupRepo->createRole($data); $this->jsonResponse(['message' => 'Created'], 201); } catch (\Exception $e) { $this->errorResponse($e->getMessage(), 400); } }
    private function groupGenerate(int $groupId, array $data): void { try { $generator = new ScheduleGenerationService($this->groupRepo); $this->jsonResponse($generator->generate($groupId, $data['rules'] ?? [])); } catch (\Exception $e) { $this->errorResponse($e->getMessage(), 400); } }
    private function groupConfirm(int $groupId): void { try { $this->jsonResponse($this->groupService->confirm($groupId)); } catch (\Exception $e) { $this->errorResponse($e->getMessage(), 400); } }

    private function jsonResponse(array $data, int $status = 200): void { http_response_code($status); header('Content-Type: application/json'); echo json_encode($data); exit; }
    private function errorResponse(string $message, int $status = 400): void { http_response_code($status); header('Content-Type: application/json'); echo json_encode(['error' => $message]); exit; }
    private function notFound(): void { http_response_code(404); header('Content-Type: application/json'); echo json_encode(['error' => 'Not found']); exit; }
}
