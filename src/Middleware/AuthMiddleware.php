<?php
namespace Kalendarz\Middleware;

use Kalendarz\Infrastructure\Security\JwtHandler;
use Kalendarz\Core\Database;

class AuthMiddleware
{
    private JwtHandler $jwtHandler;
    private array $publicRoutes;

    public function __construct()
    {
        $this->jwtHandler = new JwtHandler();
        $this->publicRoutes = [
            'auth/login',
            'auth/register',
            'auth/forgot-password',
            'auth/reset-password',
            'availability/'
        ];
    }

    public function handle(): bool
    {
        $uri = $_SERVER['REQUEST_URI'];
        $uri = parse_url($uri, PHP_URL_PATH);
        $uri = preg_replace('#^/api#', '', $uri);
        $uri = trim($uri, '/');

        foreach ($this->publicRoutes as $publicRoute) {
            if (str_starts_with($uri, $publicRoute)) {
                return true;
            }
        }

        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        
        if (empty($authHeader)) {
            $this->unauthorizedResponse('Token não fornecido');
            return false;
        }

        if (!str_starts_with($authHeader, 'Bearer ')) {
            $this->unauthorizedResponse('Formato de token inválido');
            return false;
        }

        $token = substr($authHeader, 7);
        $payload = $this->jwtHandler->validate($token);
        
        if (!$payload) {
            $this->unauthorizedResponse('Token inválido ou expirado');
            return false;
        }

        $_GET['auth_user_id'] = $payload['user_id'];
        $_GET['auth_user_email'] = $payload['email'] ?? '';
        $_GET['auth_user_name'] = $payload['name'] ?? '';
        $_GET['auth_user_role'] = $payload['role'] ?? 'volunteer';

        return true;
    }

    public function checkRole(string $requiredRole): bool
    {
        $userRole = $_GET['auth_user_role'] ?? 'volunteer';
        $roles = ['admin' => 4, 'coordinator' => 3, 'ministry_leader' => 2, 'area_leader' => 1, 'volunteer' => 0];
        $userLevel = $roles[$userRole] ?? 0;
        $requiredLevel = $roles[$requiredRole] ?? 0;
        return $userLevel >= $requiredLevel;
    }

    public function getUserId(): int
    {
        return (int)($_GET['auth_user_id'] ?? 0);
    }

    public function getUserRole(): string
    {
        return $_GET['auth_user_role'] ?? 'volunteer';
    }

    public function canAccessArea(int $areaId): bool
    {
        $userRole = $this->getUserRole();
        if ($userRole === 'admin' || $userRole === 'coordinator') return true;

        $db = Database::getConnection();
        $userId = $this->getUserId();

        if ($userRole === 'ministry_leader') {
            $stmt = $db->prepare("SELECT 1 FROM user_ministries um 
                INNER JOIN ministry_areas ma ON um.ministry_id = ma.ministry_id 
                WHERE um.user_id = ? AND ma.id = ? AND um.active = TRUE LIMIT 1");
            $stmt->execute([$userId, $areaId]);
            return (bool)$stmt->fetch();
        }

        if ($userRole === 'area_leader') {
            $stmt = $db->prepare("SELECT 1 FROM user_ministries um 
                WHERE um.user_id = ? AND um.area_id = ? AND um.active = TRUE LIMIT 1");
            $stmt->execute([$userId, $areaId]);
            return (bool)$stmt->fetch();
        }

        return false;
    }

    private function unauthorizedResponse(string $message): void
    {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['error' => $message]);
        exit;
    }
}
