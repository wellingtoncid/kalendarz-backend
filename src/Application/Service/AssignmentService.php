<?php
namespace Kalendarz\Application\Service;

use Kalendarz\Application\Contract\IAssignmentService;
use Kalendarz\Repositories\AssignmentRepository;

class AssignmentService implements IAssignmentService
{
    private AssignmentRepository $repo;

    public function __construct(AssignmentRepository $repo)
    {
        $this->repo = $repo;
    }

    public function findAll(?string $status = null, ?int $scheduleGroupId = null): array
    {
        return $this->repo->findAll($status, $scheduleGroupId);
    }

    public function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['pending', 'confirmed', 'rejected'])) {
            throw new \InvalidArgumentException('Status inválido');
        }
        return $this->repo->updateStatus($id, $status);
    }

    public function countPending(): int
    {
        return $this->repo->countPending();
    }
}