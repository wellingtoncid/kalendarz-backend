<?php
namespace Kalendarz\Infrastructure\Security;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;

class JwtHandler
{
    private string $secretKey;
    private int $expiration; // em horas

    public function __construct()
    {
        $this->secretKey = $_ENV['JWT_SECRET'] ?? 'kalendarz-secret-key-change-in-production';
        $this->expiration = (int)($_ENV['JWT_EXPIRATION'] ?? 24);
    }

    public function create(array $payload): string
    {
        $issuedAt = time();
        $expire = $issuedAt + ($this->expiration * 3600);

        $tokenPayload = array_merge($payload, [
            'iat' => $issuedAt,
            'exp' => $expire,
            'iss' => 'kalendarz-api'
        ]);

        return JWT::encode($tokenPayload, $this->secretKey, 'HS256');
    }

    public function validate(string $token): ?array
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secretKey, 'HS256'));
            return (array) $decoded;
        } catch (ExpiredException $e) {
            return null;
        } catch (SignatureInvalidException $e) {
            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    public function getUserId(string $token): ?int
    {
        $payload = $this->validate($token);
        return $payload['user_id'] ?? null;
    }

    public function getRole(string $token): ?string
    {
        $payload = $this->validate($token);
        return $payload['role'] ?? null;
    }

    public function getExpiration(string $token): ?int
    {
        $payload = $this->validate($token);
        return $payload['exp'] ?? null;
    }
}