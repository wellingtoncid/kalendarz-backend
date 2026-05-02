<?php
namespace Kalendarz\Infrastructure\Security;

/**
 * Simple JWT implementation without external dependencies
 * Uses base64 + HMAC for signing (not standard JWT but works for this project)
 */
class JwtHandler
{
    private string $secretKey;
    private int $expiration; // em horas

    public function __construct()
    {
        $this->secretKey = $_ENV['JWT_SECRET'] ?? 'kalendarz-secret-key-change-in-production-2026';
        $this->expiration = (int)($_ENV['JWT_EXPIRATION'] ?? 24);
    }

    /**
     * Create a token
     */
    public function create(array $payload): string
    {
        $issuedAt = time();
        $expire = $issuedAt + ($this->expiration * 3600);

        $tokenPayload = array_merge($payload, [
            'iat' => $issuedAt,
            'exp' => $expire,
            'iss' => 'kalendarz-api'
        ]);

        // Create header
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $base64Header = $this->base64UrlEncode($header);

        // Create payload
        $base64Payload = $this->base64UrlEncode(json_encode($tokenPayload));

        // Create signature
        $signature = hash_hmac('sha256', $base64Header . '.' . $base64Payload, $this->secretKey, true);
        $base64Signature = $this->base64UrlEncode($signature);

        return $base64Header . '.' . $base64Payload . '.' . $base64Signature;
    }

    /**
     * Validate a token
     */
    public function validate(string $token): ?array
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            return null;
        }

        $header = $parts[0];
        $payload = $parts[1];
        $signature = $parts[2];

        // Verify signature
        $expectedSignature = hash_hmac('sha256', $header . '.' . $payload, $this->secretKey, true);
        $expectedBase64Signature = $this->base64UrlEncode($expectedSignature);

        if ($signature !== $expectedBase64Signature) {
            return null;
        }

        // Decode payload
        $payloadData = json_decode($this->base64UrlDecode($payload), true);

        if (!$payloadData) {
            return null;
        }

        // Check expiration
        if (isset($payloadData['exp']) && time() >= $payloadData['exp']) {
            return null;
        }

        return $payloadData;
    }

    /**
     * Get user ID from token
     */
    public function getUserId(string $token): ?int
    {
        $payload = $this->validate($token);
        return $payload['user_id'] ?? null;
    }

    /**
     * Get role from token
     */
    public function getRole(string $token): ?string
    {
        $payload = $this->validate($token);
        return $payload['role'] ?? null;
    }

    /**
     * Get expiration from token
     */
    public function getExpiration(string $token): ?int
    {
        $payload = $this->validate($token);
        return $payload['exp'] ?? null;
    }

    /**
     * Base64 URL encode
     */
    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64 URL decode
     */
    private function base64UrlDecode(string $data): string
    {
        return base64_decode(str_pad(strtr($data, '-_', '+/'), strlen($data) % 4, '=', STR_PAD_RIGHT));
    }
}