<?php
namespace Kalendarz\Controllers;

use Kalendarz\Core\Controller;
use Kalendarz\Models\Volunteer as VolunteerModel;

class VolunteerController extends Controller {
    private VolunteerModel $model;

    public function __construct() {
        parent::__construct();
        $this->model = new VolunteerModel($this->db);
    }

    public function index(): void {
        $this->json($this->model->all());
    }

    public function show(): void {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            $this->json(['error' => 'ID required'], 400);
            return;
        }
        $result = $this->model->find((int)$id);
        if (!$result) {
            $this->json(['error' => 'Not found'], 404);
            return;
        }
        $this->json($result);
    }

    public function store(): void {
        $data = $this->getJsonInput();
        if (empty($data['name'])) {
            $this->json(['error' => 'Name required'], 400);
            return;
        }
        $this->model->setData($data);
        if ($this->model->create()) {
            $this->json(['message' => 'Created', 'id' => $this->db->lastInsertId()], 201);
        } else {
            $this->json(['error' => 'Failed to create'], 500);
        }
    }

    public function update(): void {
        $data = $this->getJsonInput();
        if (empty($data['id']) || empty($data['name'])) {
            $this->json(['error' => 'ID and name required'], 400);
            return;
        }
        $this->model->setData($data);
        if ($this->model->update()) {
            $this->json(['message' => 'Updated']);
        } else {
            $this->json(['error' => 'Failed to update'], 500);
        }
    }

    public function destroy(): void {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            $this->json(['error' => 'ID required'], 400);
            return;
        }
        if ($this->model->delete((int)$id)) {
            $this->json(['message' => 'Deleted']);
        } else {
            $this->json(['error' => 'Failed to delete'], 500);
        }
    }
}