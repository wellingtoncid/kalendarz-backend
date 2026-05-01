<?php
namespace Kalendarz\Application\Service;

use Kalendarz\Application\Contract\IAuthService;
use Kalendarz\Infrastructure\Security\PasswordHasher;
use Kalendarz\Infrastructure\Security\JwtHandler;
use Kalendarz\Infrastructure\Repository\PdoUserRepository;
use Kalendarz\Domain\Entity\User;

class AuthService implements IAuthService
{
    private PdoUserRepository $userRepository;
    private PasswordHasher $passwordHasher;
    private JwtHandler $jwtHandler;

    public function __construct(
        PdoUserRepository $userRepository,
        PasswordHasher $passwordHasher,
        JwtHandler $jwtHandler
    ) {
        $this->userRepository = $userRepository;
        $this->passwordHasher = $passwordHasher;
        $this->jwtHandler = $jwtHandler;
    }

    public function register(string $name, string $email, string $password): array
    {
        // Verificar se email já existe
        if ($this->userRepository->emailExists($email)) {
            throw new \Exception('Email já cadastrado');
        }

        // Validar dados
        $user = new User($email, null, $name, 'volunteer');
        $user->password = $password;
        
        $errors = $user->validate();
        if (!empty($errors)) {
            throw new \Exception($errors[0]);
        }

        // Criar usuário
        $hashedPassword = $this->passwordHasher->hash($password);
        $userId = $this->userRepository->create([
            'email' => $email,
            'password' => $hashedPassword,
            'name' => $name,
            'role' => 'volunteer'
        ]);

        // Gerar token
        $token = $this->jwtHandler->create([
            'user_id' => $userId,
            'email' => $email,
            'name' => $name,
            'role' => 'volunteer'
        ]);

        return [
            'token' => $token,
            'user' => [
                'id' => $userId,
                'name' => $name,
                'email' => $email,
                'role' => 'volunteer'
            ]
        ];
    }

    public function login(string $email, string $password): array
    {
        // Buscar usuário
        $user = $this->userRepository->findByEmail($email);
        
        if (!$user) {
            throw new \Exception('Email ou senha incorretos');
        }

        // Verificar senha
        if (!$this->passwordHasher->verify($password, $user['password'])) {
            throw new \Exception('Email ou senha incorretos');
        }

        // Verificar se usuário está ativo
        if (!$user['active']) {
            throw new \Exception('Conta inativada. Entre em contato com o administrador.');
        }

        // Gerar token
        $token = $this->jwtHandler->create([
            'user_id' => $user['id'],
            'email' => $user['email'],
            'name' => $user['name'],
            'role' => $user['role']
        ]);

        return [
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role']
            ]
        ];
    }

    public function forgotPassword(string $email): bool
    {
        // Verificar se email existe
        $user = $this->userRepository->findByEmail($email);
        
        if (!$user) {
            // Por segurança, não revelar se email existe
            return true;
        }

        // Gerar token de recuperação
        $token = bin2hex(random_bytes(32));
        
        // Salvar no banco (simulação - em produção enviar email real)
        $this->userRepository->createPasswordReset($email, $token);

        // Aqui você enviaria o email com o link de recuperação
        // Por enquanto, retornamos true e o token seria enviado via email real
        
        return true;
    }

    public function resetPassword(string $token, string $newPassword): bool
    {
        // Validar token
        $reset = $this->userRepository->findPasswordReset($token);
        
        if (!$reset) {
            throw new \Exception('Token inválido ou expirado');
        }

        // Validar nova senha
        if (strlen($newPassword) < 6) {
            throw new \Exception('Senha deve ter pelo menos 6 caracteres');
        }

        // Buscar usuário pelo email do reset
        $user = $this->userRepository->findByEmail($reset['email']);
        
        if (!$user) {
            throw new \Exception('Usuário não encontrado');
        }

        // Atualizar senha
        $hashedPassword = $this->passwordHasher->hash($newPassword);
        $this->userRepository->updatePassword($user['id'], $hashedPassword);

        // Marcar token como usado
        $this->userRepository->markPasswordResetUsed($token);

        return true;
    }

    public function getUserById(int $id): ?array
    {
        return $this->userRepository->findById($id);
    }

    public function logout(int $userId): bool
    {
        // Em um sistema real, você poderia invalidar o token em uma blacklist
        // Por enquanto, apenas retornamos true
        return true;
    }

    public function validateToken(string $token): ?array
    {
        return $this->jwtHandler->validate($token);
    }
}