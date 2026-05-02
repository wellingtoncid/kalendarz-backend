<?php
/**
 * Front Controller - Single Entry Point
 * Clean Architecture: Request -> Controller -> Service -> Repository -> Database
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Kalendarz\Core\Database;
use Kalendarz\Middleware\Cors;
use Kalendarz\Middleware\AuthMiddleware;
use Kalendarz\Controller\AuthController;
use Kalendarz\Controller\UserController;
use Kalendarz\Controller\VolunteerController;
use Kalendarz\Controller\MinistryController;
use Kalendarz\Controller\ScheduleController;
use Kalendarz\Controller\ShiftController;
use Kalendarz\Controller\AssignmentController;
use Kalendarz\Controller\DashboardController;
use Kalendarz\Controller\AvailabilityController;
use Kalendarz\Controller\RoleController;
use Kalendarz\Controller\AreaController;
use Kalendarz\Controller\PositionController;

// CORS
$cors = new Cors();
$cors->handle();

// Parse request
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = preg_replace('#^/api#', '', $uri);
$uri = trim($uri, '/');
$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents('php://input'), true) ?? [];

// Auth Middleware
$auth = new AuthMiddleware();
$authenticated = $auth->handle();

if (!$authenticated) {
    exit;
}

// Route dispatcher
function getController(string $uri): ?object
{
    return match (true) {
        str_starts_with($uri, 'auth/') => new AuthController(),
        str_starts_with($uri, 'users') => new UserController(),
        str_starts_with($uri, 'volunteers') => new VolunteerController(),
        str_starts_with($uri, 'areas') => new AreaController(),
        str_starts_with($uri, 'positions') => new PositionController(),
        str_starts_with($uri, 'ministries') => new MinistryController(),
        str_starts_with($uri, 'schedules') || str_starts_with($uri, 'schedule-groups') => new ScheduleController(),
        str_starts_with($uri, 'shifts') => new ShiftController(),
        str_starts_with($uri, 'availabilities') || str_starts_with($uri, 'availability-requests') || str_starts_with($uri, 'availability/') => new AvailabilityController(),
        str_starts_with($uri, 'assignments') => new AssignmentController(),
        str_starts_with($uri, 'dashboard') || str_starts_with($uri, 'reports') => new DashboardController(),
        str_starts_with($uri, 'roles') => new RoleController(),
        default => null
    };
}

$controller = getController($uri);

if ($controller !== null) {
    $controller->handle($method, $uri, $data);
    exit;
}

// Root: API info
if ($uri === '' || $uri === 'index.php') {
    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'Church Schedule API v2.0',
        'endpoints' => ['auth', 'users', 'volunteers', 'areas', 'positions', 'ministries', 'schedules', 'schedule-groups', 'shifts', 'availabilities', 'availability-requests', 'assignments', 'dashboard', 'roles']
    ]);
    exit;
}

// 404
http_response_code(404);
header('Content-Type: application/json');
echo json_encode(['error' => 'Not found']);
exit;
