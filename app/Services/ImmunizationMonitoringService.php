<?php

namespace App\Services;

use App\Contracts\ImmunizationMonitoringInterface;

class ImmunizationMonitoringService extends Common
{
    private ImmunizationMonitoringInterface $monitoringRepository;

    public function __construct(ImmunizationMonitoringInterface $repository)
    {
        parent::__construct($repository);

        $this->monitoringRepository = $repository;
    }

    public function monitoringData(): array
    {
        return $this->monitoringRepository->monitoringData();
    }

    public function operationalOverview(): array
    {
        return $this->monitoringRepository->operationalOverview();
    }
}
