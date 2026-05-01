<?php
namespace Kalendarz\Middleware;

class Cors {
    private array $allowedOrigins = [
        'http://localhost:3000',
        'http://localhost:8080',
        'http://127.0.0.1:3000'
    ];

    public function handle(): void {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $allowedOrigin = in_array($origin, $this->allowedOrigins) 
            ? $origin 
            : $this->allowedOrigins[0];

        header("Access-Control-Allow-Origin: {$allowedOrigin}");
        header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
        header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-User-Id");
        header("Access-Control-Allow-Credentials: true");

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }
}