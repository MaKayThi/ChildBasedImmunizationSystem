<?php

namespace App\Providers;

use App\Models\Campaign;
use App\Models\CampaignAssignment;
use App\Models\Child;
use App\Models\ChildRegistration;
use App\Models\ClientProfile;
use App\Models\CommonTable;
use App\Models\HealthEducationArticle;
use App\Models\HealthWorkerAssignment;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\VaccinationRecord;
use App\Models\VaccinationSchedule;
use App\Models\VaccinationSession;
use App\Models\VaccineRequest;
use App\Models\VaccineStockBatch;
use App\Models\Ward;
use App\Policies\CampaignPolicy;
use App\Policies\ChildManagementPolicy;
use App\Policies\ClientProfilePolicy;
use App\Policies\CommonTablePolicy;
use App\Policies\HealthEducationPolicy;
use App\Policies\HealthWorkerAssignmentPolicy;
use App\Policies\ImmunizationMonitoringPolicy;
use App\Policies\MasterDataCategoryPolicy;
use App\Policies\MasterDataItemPolicy;
use App\Policies\MyCampaignPolicy;
use App\Policies\MyImmunizationMonitoringPolicy;
use App\Policies\MyVaccinationSessionPolicy;
use App\Policies\MyVaccineRequestPolicy;
use App\Policies\MyVillagePolicy;
use App\Policies\OrganizationPolicy;
use App\Policies\ParentPortalPolicy;
use App\Policies\PermissionPolicy;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use App\Policies\VaccinationRecordPolicy;
use App\Policies\VaccineRequestPolicy;
use App\Policies\VaccineStockBatchPolicy;
use App\Policies\WardPolicy;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        User::class => UserPolicy::class,
        Role::class => RolePolicy::class,
        Permission::class => PermissionPolicy::class,
        Organization::class => OrganizationPolicy::class,
        Campaign::class => CampaignPolicy::class,
        CampaignAssignment::class => MyCampaignPolicy::class,
        ClientProfile::class => ClientProfilePolicy::class,
        CommonTable::class => CommonTablePolicy::class,
        MasterDataCategory::class => MasterDataCategoryPolicy::class,
        MasterDataItem::class => MasterDataItemPolicy::class,
        HealthWorkerAssignment::class => HealthWorkerAssignmentPolicy::class,
        Ward::class => WardPolicy::class,
        VaccineStockBatch::class => VaccineStockBatchPolicy::class,
        VaccineRequest::class => VaccineRequestPolicy::class,
        HealthEducationArticle::class => HealthEducationPolicy::class,
        Child::class => ChildManagementPolicy::class,
        ChildRegistration::class => ChildManagementPolicy::class,
        VaccinationRecord::class => VaccinationRecordPolicy::class,
        VaccinationSession::class => MyVaccinationSessionPolicy::class,
        VaccinationSchedule::class => MyImmunizationMonitoringPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        Gate::define('view-assigned-villages', [MyVillagePolicy::class, 'viewAny']);
        Gate::define('view-assigned-village', [MyVillagePolicy::class, 'view']);
        Gate::define('my-vaccine-request.viewAny', [MyVaccineRequestPolicy::class, 'viewAny']);
        Gate::define('my-vaccine-request.create', [MyVaccineRequestPolicy::class, 'create']);
        Gate::define('my-vaccine-request.view', [MyVaccineRequestPolicy::class, 'view']);
        Gate::define('my-vaccine-request.export', [MyVaccineRequestPolicy::class, 'export']);
        Gate::define('my-vaccine-request.receive', [MyVaccineRequestPolicy::class, 'receive']);
        Gate::define('immunization-monitoring.viewAny', [ImmunizationMonitoringPolicy::class, 'viewAny']);
        Gate::define('parent-portal.view', [ParentPortalPolicy::class, 'view']);
        Gate::define('parent-portal.view-child', [ParentPortalPolicy::class, 'viewChild']);

        /*
         * Scope permission checks inside role-prefixed dashboards to the
         * selected role plus direct user permissions. This prevents a
         * permission inherited from another assigned role from leaking
         * into the active role's dashboard.
         */
        Gate::before(function (User $user, string $ability): ?bool {
            if (! request()->routeIs('role.*')) {
                return null;
            }

            $activeRole = request()->attributes->get('activeRole');

            if (! $activeRole instanceof Role) {
                return null;
            }

            $isWebPermission = Permission::query()
                ->where('guard_name', 'web')
                ->where('name', $ability)
                ->exists();

            if (! $isWebPermission) {
                return null;
            }

            return $activeRole->hasPermissionTo($ability, 'web')
                || $user->hasDirectPermission($ability);
        });

        Gate::define('access-admin-dashboard', [AdminDashboardAccess::class, 'allows']);
    }
}
