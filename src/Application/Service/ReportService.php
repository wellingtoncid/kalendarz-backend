<?php
namespace Kalendarz\Application\Service;

use Kalendarz\Application\Contract\IReportService;
use Kalendarz\Repositories\UserRepository;
use Kalendarz\Repositories\MinistryRepository;
use Kalendarz\Repositories\ScheduleRepository;
use Kalendarz\Repositories\AssignmentRepository;
use Kalendarz\Repositories\AreaRepository;

class ReportService implements IReportService
{
    private UserRepository $userRepo;
    private MinistryRepository $minRepo;
    private ScheduleRepository $schRepo;
    private AssignmentRepository $assignRepo;
    private AreaRepository $areaRepo;

    public function __construct(
        UserRepository $userRepo,
        MinistryRepository $minRepo,
        ScheduleRepository $schRepo,
        AssignmentRepository $assignRepo,
        AreaRepository $areaRepo
    ) {
        $this->userRepo = $userRepo;
        $this->minRepo = $minRepo;
        $this->schRepo = $schRepo;
        $this->assignRepo = $assignRepo;
        $this->areaRepo = $areaRepo;
    }

    public function getDashboardStats(): array
    {
        return [
            'success' => true,
            'data' => [
                'total_users' => $this->userRepo->count(),
                'total_ministries' => $this->minRepo->count(),
                'total_areas' => count($this->areaRepo->findAll()),
                'total_schedules' => $this->schRepo->count(),
                'schedules_this_month' => $this->schRepo->countThisMonth(),
                'pending_confirmations' => $this->assignRepo->countPending(),
                'confirmed' => 0
            ]
        ];
    }
}
