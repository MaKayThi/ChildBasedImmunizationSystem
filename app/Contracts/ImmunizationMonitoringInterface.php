<?php

namespace App\Contracts;

interface ImmunizationMonitoringInterface extends BaseInterface
{
    public function monitoringData(): array;

    public function operationalOverview(): array;
}
