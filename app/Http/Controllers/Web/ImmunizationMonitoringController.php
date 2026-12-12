<?php

namespace App\Http\Controllers\Web;

use App\Models\VaccinationRecord;
use App\Http\Controllers\Controller;
use App\Services\ImmunizationMonitoringService;
use Illuminate\Contracts\View\View;

class ImmunizationMonitoringController extends Controller
{
    public function __construct(ImmunizationMonitoringService $service)
    {
        parent::__construct($service);
    }

    public function __invoke(): View
    {
        $this->authorize('viewAny', VaccinationRecord::class);
        return view('immunization-monitoring.index', [
            'isHealthWorker' => false,
            ...$this->service->monitoringData(),
        ]);
    }
}
