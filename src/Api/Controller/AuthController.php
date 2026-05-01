<?php
namespace Kalendarz\Api\Controller;

use Kalendarz\Infrastructure\Security\PasswordHasher;
use Kalendarz\Infrastructure\Security\JwtHandler;
use Kalendarz\Infrastructure\Repository\PdoUserRepository;
use Kalendarz\Application\Service\AuthService;

class AuthController
{
    private AuthService $authService;

    public function __construct()
    {
        $db = \Kalendarz\Core\Database::getConnection();
        $userRepository = new PdoUserRepository($db);
        $passwordHasher = new PasswordHasher();
        $jwtHandler = new JwtHandler();
        
        $this->authService = new AuthService($userRepository, $passwordHasher, $jwtHandler);
    }

    public function handle(string $method, string $uri, array $data): void
    {
        // Route: /api/auth/register
        if ($uri === 'auth/register' && $method === 'POST') {
            $this->register($data);
            return;
        }

        // Route: /api/auth/login
        if ($uri === 'auth/login' && $method === 'POST') {
            $this->login($data);
            return;
        }

        // Route: /api/auth/forgot-password
        if ($uri === 'auth/forgot-password' && $method === 'POST') {
            $this->forgotPassword($data);
            return;
        }

        // Route: /api/auth/reset-password
        if ($uri === 'auth/reset-password' && $method === 'POST') {
            $this->resetPassword($data);
            return;
        }

        // Route: /api/auth/me
        if ($uri === 'auth/me' && $method === 'GET') {
            $this->me();
            return;
        }

        // Route: /api/auth/logout
        if ($uri === 'auth/logout' && $method === 'POST') {
            $this->logout();
            return;
        }

        // 404
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
    }

    private function register(array $data): void
    {
        try {
            $name = $data['name'] ?? '';
            $email = $data['email'] ?? '';
            $password = $data['password'] ?? '';
            $confirmPassword = $data['confirm_password'] ?? '';

            // Validações
            if (empty($name)) {
                $this->errorResponse('Nome é obrigatório', 400);
                return;
            }
            if (empty($email)) {
                $this->errorResponse('Email é obrigatório', 400);
                return;
            }
            if (empty($password)) {
                $this->errorResponse('Senha é obrigatória', 400);
                return;
            }
            if ($password !== $confirmPassword) {
                $this->errorResponse('As senhas não conferem', 400);
                return;
            }
            if (strlen($password) < 6) {
                $this->errorResponse('Senha deve ter pelo menos 6 caracteres', 400);
                return;
            }

            $result = $this->authService->register($name, $email, $password);
            
            $this->successResponse($result, 201);
        } catch (\Exception $e) {
            $this->errorResponse($e->getMessage(), 400);
        }
    }

    private function login(array $data): void
    {
        try {
            $email = $data['email'] ?? '';
            $password = $data['password'] ?? '';

            if (empty($email)) {
                $this->errorResponse('Email é obrigatório', 400);
                return;
            }
            if (empty($password)) {
                $this->errorResponse('Senha é obrigatória', 400);
                return;
            }

            $result = $this->authService->login($email, $password);
            
            $this->successResponse($result);
        } catch (\Exception $e) {
            $this->errorResponse($e->getMessage(), 401);
        }
    }

    private function forgotPassword(array $data): void
    {
        try {
            $email = $data['email'] ?? '';

            if (empty($email)) {
                $this->errorResponse('Email é obrigatório', 400);
                return;
            }

            $this->authService->forgotPassword($email);
            
            $this->successResponse(['message' => 'Se o email existir, você receberá um link de recuperação']);
        } catch (\Exception $e) {
            $this->errorResponse($e->getMessage(), 400);
        }
    }

    private function resetPassword(array $data): void
    {
        try {
            $token = $data['token'] ?? '';
            $newPassword = $data['new_password'] ?? '';

            if (empty($token)) {
                $this->errorResponse('Token é obrigatório', 400);
                return;
            }
            if (empty($newPassword)) {
                $this->errorResponse('Nova senha é obrigatória', 400);
                return;
            }

            $this->authService->resetPassword($token, $newPassword);
            
            $this->successResponse(['message' => 'Senha redefinida com sucesso']);
        } catch (\Exception $e) {
            $this->errorResponse($e->getMessage(), 400);
        }
    }

    private function me(): void
    {
        try {
            $userId = $_GET['auth_user_id'] ?? null;
            
            if (!$userId) {
                $this->errorResponse('Unauthorized', 401);
                return;
            }

            $user = $this->authService->getUserById((int)$userId);
            
            if (!$user) {
                $this->errorResponse('Usuário não encontrado', 404);
                return;
            }

            $this->successResponse(['user' => $user]);
        } catch (\Exception $e) {
            $this->errorResponse($e->getMessage(), 500);
        }
    }

    private function logout(): void
    {
        try {
            $userId = $_GET['auth_user_id'] ?? null;
            
            if ($userId) {
                $this->authService->logout((int)$userId);
            }
            
            $this->successResponse(['message' => 'Logout realizado com sucesso']);
        } catch (\Exception $e) {
            $this->errorResponse($e->getMessage(), 500);
        }
    }

    private function successResponse(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    private function errorResponse(string $message, int $status = 400): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode(['error' => $message]);
        exit;
    }
}