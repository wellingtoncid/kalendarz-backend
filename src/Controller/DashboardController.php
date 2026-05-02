<?php
namespace Kalendarz\Controller;

use Kalendarz\Core\Database;
use Kalendarz\Repositories\UserRepository;
use Kalendarz\Repositories\MinistryRepository;
use Kalendarz\Repositories\ScheduleRepository;
use Kalendarz\Repositories\AssignmentRepository;
use Kalendarz\Repositories\ShiftRepository;
use Kalendarz\Repositories\AreaRepository;
use Kalendarz\Application\Service\ReportService;

class DashboardController
{
    private ReportService $service;
    private UserRepository $userRepo;
    private MinistryRepository $minRepo;
    private ScheduleRepository $schRepo;
    private AssignmentRepository $assignRepo;
    private ShiftRepository $shiftRepo;
    private AreaRepository $areaRepo;

    public function __construct()
    {
        $db = Database::getConnection();
        $this->userRepo = new UserRepository($db);
        $this->minRepo = new MinistryRepository($db);
        $this->schRepo = new ScheduleRepository($db);
        $this->assignRepo = new AssignmentRepository($db);
        $this->shiftRepo = new ShiftRepository($db);
        $this->areaRepo = new AreaRepository($db);
        $this->service = new ReportService($this->userRepo, $this->minRepo, $this->schRepo, $this->assignRepo, $this->areaRepo);
    }

    public function handle(string $method, string $uri, array $data): void
    {
        if (($uri === 'dashboard' || $uri === 'dashboard/') && $method === 'GET') { $this->getStats(); return; }
        if (($uri === 'reports' || $uri === 'reports/') && $method === 'GET') { $this->getReport(); return; }
        $this->notFound();
    }

    private function getStats(): void { $this->jsonResponse($this->service->getDashboardStats()); }

    private function getReport(): void
    {
        $type = $_GET['type'] ?? 'summary';
        switch ($type) {
            case 'summary':
                $data = ['total_users' => $this->userRepo->count(), 'total_assignments' => $this->assignRepo->countPending() + $this->getConfirmedCount(), 'confirmed' => $this->getConfirmedCount(), 'pending' => $this->assignRepo->countPending(), 'total_ministries' => $this->minRepo->count(), 'schedules_this_month' => $this->schRepo->countThisMonth()];
                break;
            case 'users':
            case 'volunteers':
                $data = ['total' => $this->userRepo->count(), 'by_user' => $this->getAssignmentsByUser()];
                break;
            case 'ministries':
                $data = ['total' => $this->minRepo->count(), 'by_ministry' => $this->getAssignmentsByMinistry()];
                break;
            case 'areas':
                $data = ['total' => count($this->areaRepo->findAll()), 'by_area' => $this->getAssignmentsByArea()];
                break;
            case 'shifts':
                $data = ['by_shift' => $this->getAssignmentsByShift()];
                break;
            default:
                $this->errorResponse('Invalid report type', 400);
                return;
        }
        $this->jsonResponse($data);
    }

    private function getConfirmedCount(): int
    {
        $result = Database::getConnection()->query("SELECT COUNT(*) as cnt FROM schedule_assignments WHERE status = 'confirmed'");
        return (int)$result->fetch()['cnt'];
    }

    private function getAssignmentsByUser(): array
    {
        $stmt = Database::getConnection()->query("SELECT u.name, COUNT(sa.id) as count FROM users u LEFT JOIN schedule_assignments sa ON u.id = sa.user_id GROUP BY u.id ORDER BY count DESC");
        return $stmt->fetchAll();
    }

    private function getAssignmentsByMinistry(): array
    {
        $stmt = Database::getConnection()->query("SELECT m.name, COUNT(sa.id) as count FROM ministries m LEFT JOIN schedules s ON m.id = s.ministry_id LEFT JOIN schedule_assignments sa ON s.id = sa.schedule_id GROUP BY m.id ORDER BY count DESC");
        return $stmt->fetchAll();
    }

    private function getAssignmentsByArea(): array
    {
        $stmt = Database::getConnection()->query("SELECT ma.name, COUNT(sa.id) as count FROM ministry_areas ma LEFT JOIN schedules s ON ma.id = s.area_id LEFT JOIN schedule_assignments sa ON s.id = sa.schedule_id GROUP BY ma.id ORDER BY count DESC");
        return $stmt->fetchAll();
    }

    private function getAssignmentsByShift(): array
    {
        $stmt = Database::getConnection()->query("SELECT sh.name, sh.day_of_week, COUNT(s.id) as count FROM shifts sh LEFT JOIN schedules s ON sh.ministry_id = s.ministry_id GROUP BY sh.id ORDER BY count DESC");
        return $stmt->fetchAll();
    }

    private function jsonResponse(array $data, int $status = 200): void { http_response_code($status); header('Content-Type: application/json'); echo json_encode($data); exit; }
    private function errorResponse(string $message, int $status = 400): void { http_response_code($status); header('Content-Type: application/json'); echo json_encode(['error' => $message]); exit; }
    private function notFound(): void { http_response_code(404); header('Content-Type: application/json'); echo json_encode(['error' => 'Not found']); exit; }
}
