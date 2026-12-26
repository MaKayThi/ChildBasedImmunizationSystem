<?php

namespace App\Providers;

use App\Contracts\CampaignInterface;
use App\Contracts\DashboardInterface;
use App\Contracts\VillageInterface;
use App\Contracts\VaccineManagementInterface;
use App\Contracts\HealthWorkerAssignmentInterface;
use App\Contracts\ImmunizationMonitoringInterface;
use App\Contracts\VaccineRequestInterface;
use App\Contracts\HealthEducationInterface;

use App\Contracts\ClientProfileInterface;
use App\Contracts\CommonTableInterface;
use App\Contracts\MasterDataCategoryInterface;
use App\Contracts\MasterDataItemInterface;
use App\Contracts\MediaInterface;
use App\Contracts\messageInterface;
use App\Contracts\OrganizationInterface;
use App\Contracts\permissionInterface;
use App\Contracts\roleInterface;
use App\Contracts\UserInterface;

use App\Contracts\HealthWorkerDashboardInterface;
use App\Contracts\ChildManagementInterface;
use App\Contracts\VaccinationRecordInterface;
use App\Contracts\MyVaccinationSessionInterface;
use App\Contracts\MyVaccineRequestInterface;
use App\Contracts\MyImmunizationMonitoringInterface;

use App\Contracts\MyVillagesInterface;
use App\Contracts\ParentPortalInterface;

use App\Repositories\CampaignRepository;
use App\Repositories\DashboardRepository;
use App\Repositories\VillageRepository;
use App\Repositories\VaccineManagementRepository;
use App\Repositories\ImmunizationMonitoringRepository;
use App\Repositories\VaccineRequestRepository;
use App\Repositories\HealthEducationRepository;

use App\Repositories\HealthWorkerDashboardRepository;
use App\Repositories\MyVillagesRepository;
use App\Repositories\VaccinationRecordRepository;
use App\Repositories\MyVaccinationSessionRepository;
use App\Repositories\MyVaccineRequestRepository;
use App\Repositories\MyImmunizationMonitoringRepository;
use App\Repositories\ParentPortalRepository;
use App\Services\ParentPortalService;
use App\Support\ParentPortalAccess;


use App\Repositories\ClientProfileRepository;
use App\Repositories\CommonTableRepository;
use App\Repositories\MasterDataCategoryRepository;
use App\Repositories\MasterDataItemRepository;
use App\Repositories\MediaRepository;
use App\Repositories\messageRepository;
use App\Repositories\OrganizationRepository;
use App\Repositories\permissionRepository;
use App\Repositories\UserRepository;
use App\Repositories\roleRepository;
use App\Repositories\ChildManagementRepository;
use App\Repositories\HealthWorkerAssignmentRepository;
use App\Services\configFiles;
use App\Models\User;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(roleInterface::class, roleRepository::class);
        $this->app->bind(permissionInterface::class, permissionRepository::class);
        $this->app->bind(UserInterface::class, UserRepository::class);
        $this->app->bind(messageInterface::class, messageRepository::class);
        $this->app->bind(OrganizationInterface::class, OrganizationRepository::class);
        $this->app->bind(ClientProfileInterface::class, ClientProfileRepository::class);
        $this->app->bind(CommonTableInterface::class, CommonTableRepository::class);
        $this->app->bind(MasterDataCategoryInterface::class, MasterDataCategoryRepository::class);
        $this->app->bind(MasterDataItemInterface::class, MasterDataItemRepository::class);
        $this->app->bind(MediaInterface::class, MediaRepository::class);
        $this->app->bind(configFiles::class);
        $this->app->bind(ChildManagementInterface::class, ChildManagementRepository::class);
        $this->app->bind(HealthWorkerAssignmentInterface::class, HealthWorkerAssignmentRepository::class);
        $this->app->bind(DashboardInterface::class, DashboardRepository::class);
        $this->app->bind(VillageInterface::class, VillageRepository::class);
        $this->app->bind(VaccineManagementInterface::class, VaccineManagementRepository::class);
        $this->app->bind(ImmunizationMonitoringInterface::class, ImmunizationMonitoringRepository::class);
        $this->app->bind(VaccineRequestInterface::class, VaccineRequestRepository::class);
        $this->app->bind(HealthEducationInterface::class, HealthEducationRepository::class);
        $this->app->bind(MyVillagesInterface::class, MyVillagesRepository::class);
        $this->app->bind(HealthWorkerDashboardInterface::class,HealthWorkerDashboardRepository::class);
        $this->app->bind(VaccinationRecordInterface::class,VaccinationRecordRepository::class);
        $this->app->bind(MyVaccinationSessionInterface::class, MyVaccinationSessionRepository::class);
        $this->app->bind(MyVaccineRequestInterface::class, MyVaccineRequestRepository::class);
        $this->app->bind(MyImmunizationMonitoringInterface::class, MyImmunizationMonitoringRepository::class);
        $this->app->bind(ParentPortalInterface::class, ParentPortalRepository::class);
        $this->app->bind(CampaignInterface::class, CampaignRepository::class);
    
    
        }

    public function boot(): void
    {
        require_once app_path('Support/helpers.php');

        View::composer('layouts.public', function (\Illuminate\View\View $view): void {
            $user = auth()->user();
            $notificationCount = $view->getData()['notificationCount'] ?? null;

            if ($user instanceof User && ParentPortalAccess::isParentGuardian($user)) {
                $notificationCount ??= app(ParentPortalService::class)
                    ->notificationCount((int) $user->getKey());
            } else {
                $notificationCount = 0;
            }

            $view->with('publicNotificationCount', $notificationCount);
        });
    }
}
