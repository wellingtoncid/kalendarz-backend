<?php
namespace Kalendarz\Api\Middleware;

use Kalendarz\Infrastructure\Security\JwtHandler;

class AuthMiddleware
{
    private JwtHandler $jwtHandler;
    private array $publicRoutes;

    public function __construct()
    {
        $this->jwtHandler = new JwtHandler();
        // Rotas que não precisam de autenticação
        $this->publicRoutes = [
            'auth/login',
            'auth/register',
            'auth/forgot-password',
            'auth/reset-password'
        ];
    }

    public function handle(): bool
    {
        // Obter URI sem o prefixo /api
        $uri = $_SERVER['REQUEST_URI'];
        $uri = parse_url($uri, PHP_URL_PATH);
        $uri = preg_replace('#^/api#', '', $uri);
        $uri = trim($uri, '/');

        // Verificar se é rota pública
        foreach ($this->publicRoutes as $publicRoute) {
            if (str_starts_with($uri, $publicRoute)) {
                return true; // Permite acesso sem autenticação
            }
        }

        // Obter token do header Authorization
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        
        if (empty($authHeader)) {
            $this->unauthorizedResponse('Token não fornecido');
            return false;
        }

        // Verificar formato Bearer
        if (!str_starts_with($authHeader, 'Bearer ')) {
            $this->unauthorizedResponse('Formato de token inválido');
            return false;
        }

        // Extrair token
        $token = substr($authHeader, 7);

        // Validar token
        $payload = $this->jwtHandler->validate($token);
        
        if (!$payload) {
            $this->unauthorizedResponse('Token inválido ou expirado');
            return false;
        }

        // Adicionar dados do usuário ao request
        $_GET['auth_user_id'] = $payload['user_id'];
        $_GET['auth_user_email'] = $payload['email'] ?? '';
        $_GET['auth_user_name'] = $payload['name'] ?? '';
        $_GET['auth_user_role'] = $payload['role'] ?? 'volunteer';

        return true;
    }

    public function checkRole(string $requiredRole): bool
    {
        $userRole = $_GET['auth_user_role'] ?? 'volunteer';
        
        $roles = [
            'admin' => 3,
            'coordinator' => 2,
            'volunteer' => 1
        ];

        $userLevel = $roles[$userRole] ?? 0;
        $requiredLevel = $roles[$requiredRole] ?? 0;

        return $userLevel >= $requiredLevel;
    }

    private function unauthorizedResponse(string $message): void
    {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['error' => $message]);
        exit;
    }
}