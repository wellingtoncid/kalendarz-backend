<?php
namespace Kalendarz\Application\Service;

use Kalendarz\Application\Contract\IAvailabilityRequestService;
use Kalendarz\Repositories\AvailabilityRequestRepository;

class AvailabilityRequestService implements IAvailabilityRequestService
{
    private AvailabilityRequestRepository $repo;

    public function __construct(AvailabilityRequestRepository $repo)
    {
        $this->repo = $repo;
    }

    public function findAll(): array
    {
        return $this->repo->findAll();
    }

    public function findById(int $id): ?array
    {
        return $this->repo->findById($id);
    }

    public function findByToken(string $token): ?array
    {
        return $this->repo->findByToken($token);
    }

    public function create(array $data): array
    {
        if (empty($data['name']) || empty($data['ministry_id']) || empty($data['start_date']) || empty($data['end_date'])) {
            throw new \InvalidArgumentException('name, ministry_id, start_date e end_date são obrigatórios');
        }
        $id = $this->repo->create($data);
        $request = $this->repo->findById($id);
        $request['events'] = $this->repo->getEvents($id);
        $request['volunteers'] = $this->repo->getVolunteers($request['ministry_id']);
        return $request;
    }

    public function update(int $id, array $data): bool
    {
        $data['id'] = $id;
        return $this->repo->update($data);
    }

    public function delete(int $id): bool
    {
        return $this->repo->delete($id);
    }

    public function saveResponse(array $data): bool
    {
        $userId = $data['volunteer_id'] ?? $data['user_id'] ?? null;
        if (empty($data['availability_request_id']) || empty($userId) || empty($data['event_date'])) {
            throw new \InvalidArgumentException('availability_request_id, volunteer_id/user_id e event_date são obrigatórios');
        }
        return $this->repo->saveResponse($data);
    }
}
