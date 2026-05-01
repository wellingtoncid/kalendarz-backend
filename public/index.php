<?php
/**
 * Front Controller - Single Entry Point
 * Clean Architecture: Request -> Controller -> Repository -> Model
 * Best Practices: PSR-4, Dependency Injection, Single Responsibility
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Kalendarz\Core\Database;
use Kalendarz\Middleware\Cors;
use Kalendarz\Repositories\VolunteerRepository;
use Kalendarz\Repositories\MinistryRepository;
use Kalendarz\Repositories\ScheduleRepository;
use Kalendarz\Repositories\AssignmentRepository;
use Kalendarz\Repositories\ShiftRepository;

// CORS - handle preflight
$cors = new Cors();
$cors->handle();

// Database connection
$db = Database::getConnection();

// Parse request
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = preg_replace('#^/api#', '', $uri);
$uri = trim($uri, '/');
$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents('php://input'), true) ?? [];

// Helper function to send response
function jsonResponse(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Route: volunteers
if (str_starts_with($uri, 'volunteers')) {
    $repo = new VolunteerRepository($db);
    
    if ($uri === 'volunteers' || $uri === 'volunteers/') {
        if ($method === 'GET') {
            jsonResponse($repo->findAll());
        } elseif ($method === 'POST') {
            $id = $repo->create($data);
            jsonResponse(['message' => 'Created', 'id' => $id], 201);
        }
    } elseif (preg_match('#^volunteers/(\d+)$#', $uri, $m)) {
        if ($method === 'GET') {
            $result = $repo->findById((int)$m[1]);
            jsonResponse($result ?? ['error' => 'Not found'], $result ? 200 : 404);
        } elseif ($method === 'PUT') {
            $data['id'] = $m[1];
            $repo->update($data);
            jsonResponse(['message' => 'Updated']);
        } elseif ($method === 'DELETE') {
            $repo->delete((int)$m[1]);
            jsonResponse(['message' => 'Deleted']);
        }
    }
}

// Route: ministries
if (str_starts_with($uri, 'ministries')) {
    $repo = new MinistryRepository($db);
    
    if ($uri === 'ministries' || $uri === 'ministries/') {
        if ($method === 'GET') {
            jsonResponse($repo->findAll());
        } elseif ($method === 'POST') {
            $id = $repo->create($data);
            jsonResponse(['message' => 'Created', 'id' => $id], 201);
        }
    } elseif (preg_match('#^ministries/(\d+)$#', $uri, $m)) {
        if ($method === 'GET') {
            $result = $repo->findById((int)$m[1]);
            jsonResponse($result ?? ['error' => 'Not found'], $result ? 200 : 404);
        } elseif ($method === 'PUT') {
            $data['id'] = $m[1];
            $repo->update($data);
            jsonResponse(['message' => 'Updated']);
        } elseif ($method === 'DELETE') {
            $repo->delete((int)$m[1]);
            jsonResponse(['message' => 'Deleted']);
        }
    }
}

// Route: schedules
if (str_starts_with($uri, 'schedules')) {
    $repo = new ScheduleRepository($db);
    
    if ($uri === 'schedules' || $uri === 'schedules/') {
        if ($method === 'GET') {
            jsonResponse($repo->findAll());
        } elseif ($method === 'POST') {
            $id = $repo->create($data);
            jsonResponse(['message' => 'Created', 'id' => $id], 201);
        }
    } elseif (preg_match('#^schedules/(\d+)$#', $uri, $m)) {
        if ($method === 'GET') {
            $result = $repo->findById((int)$m[1]);
            jsonResponse($result ?? ['error' => 'Not found'], $result ? 200 : 404);
        } elseif ($method === 'DELETE') {
            $repo->delete((int)$m[1]);
            jsonResponse(['message' => 'Deleted']);
        }
    }
}

// Route: assignments
if (str_starts_with($uri, 'assignments')) {
    $repo = new AssignmentRepository($db);
    
    if ($uri === 'assignments' || $uri === 'assignments/') {
        if ($method === 'GET') {
            $status = $_GET['status'] ?? null;
            jsonResponse($repo->findAll($status));
        } elseif ($method === 'PUT') {
            $id = $data['id'] ?? null;
            $status = $data['status'] ?? null;
            if ($id && $status) {
                $repo->updateStatus((int)$id, $status);
                jsonResponse(['message' => 'Updated']);
            } else {
                jsonResponse(['error' => 'ID and status required'], 400);
            }
        }
    }
}

// Route: reports
if ($uri === 'reports' || $uri === 'reports/') {
    if ($method === 'GET') {
        $volRepo = new VolunteerRepository($db);
        $minRepo = new MinistryRepository($db);
        $schRepo = new ScheduleRepository($db);
        $assignRepo = new AssignmentRepository($db);
        
        jsonResponse([
            'success' => true,
            'data' => [
                'total_volunteers' => $volRepo->count(),
                'total_ministries' => $minRepo->count(),
                'total_schedules' => $schRepo->count(),
                'schedules_this_month' => $schRepo->countThisMonth(),
                'pending_confirmations' => $assignRepo->countPending(),
                'confirmed' => 0
            ]
        ]);
    }
}

// Root: API info
if ($uri === '' || $uri === 'index.php') {
    jsonResponse([
        'status' => 'Church Schedule API v1.0',
        'endpoints' => ['volunteers', 'ministries', 'schedules', 'assignments', 'reports']
    ]);
}

// 404
jsonResponse(['error' => 'Not found'], 404);