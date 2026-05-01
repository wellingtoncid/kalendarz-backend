<?php
namespace Kalendarz\Core;

use Kalendarz\Core\Database;

abstract class Controller {
    protected PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    protected function json(array $data, int $status = 200): void {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
    }

    protected function getJsonInput(): array {
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }

    protected function getParams(): array {
        return $_GET;
    }
}