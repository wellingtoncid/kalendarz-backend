<?php
namespace Kalendarz\Controllers;

use Kalendarz\Core\Controller;
use Kalendarz\Models\Schedule as ScheduleModel;

class ScheduleController extends Controller {
    private ScheduleModel $model;

    public function __construct() {
        parent::__construct();
        $this->model = new ScheduleModel($this->db);
    }

    public function index(): void {
        $this->json($this->model->all());
    }

    public function show(): void {
        $id = $_GET['id'] ?? null;
        if (!$id) { $this->json(['error' => 'ID required'], 400); return; }
        $result = $this->model->find((int)$id);
        if (!$result) { $this->json(['error' => 'Not found'], 404); return; }
        $this->json($result);
    }

    public function store(): void {
        $data = $this->getJsonInput();
        if ($this->model->create($data)) {
            $this->json(['message' => 'Created', 'id' => $this->db->lastInsertId()], 201);
        } else {
            $this->json(['error' => 'Failed to create'], 500);
        }
    }

    public function destroy(): void {
        $id = $_GET['id'] ?? null;
        if (!$id) { $this->json(['error' => 'ID required'], 400); return; }
        if ($this->model->delete((int)$id)) {
            $this->json(['message' => 'Deleted']);
        } else {
            $this->json(['error' => 'Failed to delete'], 500);
        }
    }
}