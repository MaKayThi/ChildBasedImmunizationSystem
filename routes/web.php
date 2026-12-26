<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\Web\AddressController;
use App\Http\Controllers\Web\AddressLocationController;
use App\Http\Controllers\Web\CampaignController;
use App\Http\Controllers\Web\ChildManagementController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\HealthEducationController;
use App\Http\Controllers\Web\HealthWorkerAssignmentController;
use App\Http\Controllers\Web\ImmunizationMonitoringController;
use App\Http\Controllers\Web\MasterDataCategoryController;
use App\Http\Controllers\Web\MasterDataItemController;
use App\Http\Controllers\Web\MessageController;
use App\Http\Controllers\Web\MyCampaignController;
use App\Http\Controllers\Web\MyImmunizationScheduleController;
use App\Http\Controllers\Web\MyVaccinationSessionController;
use App\Http\Controllers\Web\MyVaccineRequestController;
use App\Http\Controllers\Web\MyVillagesController;
use App\Http\Controllers\Web\ParentPortalController;
use App\Http\Controllers\Web\PaymentController;
use App\Http\Controllers\Web\PermissionController;
use App\Http\Controllers\Web\RoleController;
use App\Http\Controllers\Web\UserController;
use App\Http\Controllers\Web\VaccinationRecordController;
use App\Http\Controllers\Web\VaccineManagementController;
use App\Http\Controllers\Web\VaccineRequestController;
use App\Http\Controllers\Web\VillageController;
use App\Services\HealthEducationService;
use App\Support\AdminDashboardAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function (HealthEducationService $healthEducationService) {
    return view('home', [
        'articles' => $healthEducationService->publishedArticles(),
    ]);
})->name('home');

Route::redirect('/immunization-schedule', '/#schedule');

Route::get('/health-education/{article}/image', function (
    string $article,
    HealthEducationService $healthEducationService
) {
    $article = $healthEducationService->findPublishedArticle((int) $article);

    $media = $article->media->first();

    if (! $media || ! Storage::disk('private')->exists($media->url)) {
        abort(404);
    }

    $stream = Storage::disk('private')->readStream($media->url);

    abort_unless(is_resource($stream), 404);

    return response()->streamDownload(
        static function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        },
        $media->original_filename,
        ['Cache-Control' => 'private, max-age=3600']
    );
})->whereNumber('article')->name('health-education.image');

Route::get('/health-education/{article}', function (
    string $article,
    HealthEducationService $healthEducationService
) {
    return view('health-education.public-show', [
        'article' => $healthEducationService->findPublishedArticle((int) $article),
    ]);
})->whereNumber('article')->name('health-education.show');
Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified', 'can:access-admin-dashboard'])
    ->name('dashboard');

Route::post('/active-role', function (Request $request) {
    $validated = $request->validate([
        'role_id' => ['required', 'integer'],
    ]);
    $role = AdminDashboardAccess::assignedRoles($request->user())
        ->firstWhere('id', (int) $validated['role_id']);

    abort_unless($role, 403);

    $request->session()->put('active_role_id', $role->getKey());

    return redirect()->route('role.dashboard', [
        'roleSlug' => AdminDashboardAccess::slugFor($role),
    ]);
})->middleware('auth')->name('active-role.update');

Route::middleware(['auth', 'resolve.role.dashboard', 'share.active.role'])
    ->prefix('{roleSlug}')
    ->where(['roleSlug' => '[A-Za-z0-9][A-Za-z0-9-]*'])
    ->name('role.')
    ->group(function () {
        Route::get('/dashboard', DashboardController::class)
            ->middleware('verified')
            ->name('dashboard');

        Route::prefix('vaccines')
            ->name('vaccines.')
            ->middleware('can:manage master data')
            ->controller(VaccineManagementController::class)
            ->group(function () {
                Route::get('/', '__invoke')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'storeStockBatch')->name('store');
            });

        Route::prefix('vaccine-requests')
            ->name('vaccine-requests.')
            ->middleware('can:manage master data')
            ->controller(VaccineRequestController::class)
            ->group(function () {
                Route::get('/', 'requestsIndex')->name('index');
                Route::get('/export', 'export')->name('export');

                Route::post('/{vaccineRequest}/approve', 'approve')
                    ->whereNumber('vaccineRequest')
                    ->name('approve');

                Route::post('/{vaccineRequest}/reject', 'reject')
                    ->whereNumber('vaccineRequest')
                    ->name('reject');

                Route::post('/{vaccineRequest}/dispatch', 'dispatch')
                    ->whereNumber('vaccineRequest')
                    ->name('dispatch');

                Route::get('/{vaccineRequest}', 'showRequest')
                    ->whereNumber('vaccineRequest')
                    ->name('show');
            });

        Route::prefix('campaigns')
            ->name('campaigns.')
            ->middleware('can:manage master data')
            ->controller(CampaignController::class)
            ->group(function () {
                Route::get('/', 'campaignsIndex')->name('index');
                Route::get('/create', 'createCampaignPage')->name('create');
                Route::post('/', 'storeCampaign')->name('store');

                Route::post('/{campaign}/interventions', 'storeCampaignIntervention')
                    ->whereNumber('campaign')
                    ->name('interventions.store');

                Route::patch(
                    '/{campaign}/interventions/{campaignIntervention}',
                    'updateCampaignIntervention'
                )
                    ->whereNumber('campaign')
                    ->whereNumber('campaignIntervention')
                    ->name('interventions.update');

                Route::delete(
                    '/{campaign}/interventions/{campaignIntervention}',
                    'destroyCampaignIntervention'
                )
                    ->whereNumber('campaign')
                    ->whereNumber('campaignIntervention')
                    ->name('interventions.destroy');

                Route::post('/{campaign}/wards', 'storeCampaignWard')
                    ->whereNumber('campaign')
                    ->name('wards.store');

                Route::delete('/{campaign}/wards/{campaignWard}', 'destroyCampaignWard')
                    ->whereNumber('campaign')
                    ->whereNumber('campaignWard')
                    ->name('wards.destroy');

                Route::post('/{campaign}/assignments', 'storeCampaignAssignment')
                    ->whereNumber('campaign')
                    ->name('assignments.store');

                Route::post(
                    '/{campaign}/assignments/{assignment}/end',
                    'endCampaignHealthWorkerAssignment'
                )
                    ->whereNumber('campaign')
                    ->whereNumber('assignment')
                    ->name('assignments.end');

                Route::post(
                    '/{campaign}/assessments/{assessment}/review',
                    'reviewCampaignAssessment'
                )
                    ->whereNumber('campaign')
                    ->whereNumber('assessment')
                    ->name('assessments.review');

                Route::get('/{campaign}/edit', 'editCampaign')
                    ->whereNumber('campaign')
                    ->name('edit');

                Route::put('/{campaign}', 'updateCampaign')
                    ->whereNumber('campaign')
                    ->name('update');

                Route::get('/{campaign}', 'showCampaign')
                    ->whereNumber('campaign')
                    ->name('show');
            });

        Route::prefix('health-education')
            ->name('health-education.')
            ->middleware('can:manage master data')
            ->controller(HealthEducationController::class)
            ->group(function () {
                Route::get('/', 'articlesIndex')->name('index');
                Route::get('/create', 'createArticle')->name('create');
                Route::post('/', 'storeArticle')->name('store');

                Route::get('/{article}/edit', 'editArticle')
                    ->whereNumber('article')
                    ->name('edit');

                Route::put('/{article}', 'updateArticle')
                    ->whereNumber('article')
                    ->name('update');

                Route::get('/{article}', 'showArticle')
                    ->whereNumber('article')
                    ->name('show');

                Route::post('/{article}/publish', 'publishArticle')
                    ->whereNumber('article')
                    ->name('publish');

                Route::post('/{article}/unpublish', 'unpublishArticle')
                    ->whereNumber('article')
                    ->name('unpublish');

                Route::post('/{article}/archive', 'archiveArticle')
                    ->whereNumber('article')
                    ->name('archive');

                Route::get('/{article}/image', 'articleImage')
                    ->whereNumber('article')
                    ->name('image');
            });

        Route::prefix('my-villages')
            ->name('my-villages.')
            ->controller(MyVillagesController::class)
            ->group(function () {
                Route::get('/', 'myVillagesIndex')->name('index');
                Route::get('/export', 'myVillagesExport')->name('export');
                Route::get('/{ward}', 'myVillageShow')
                    ->whereNumber('ward')
                    ->name('show');
            });

        Route::get('/my-vaccine-stock', [MyVaccineRequestController::class, 'myVaccineStock'])
            ->name('my-vaccine-stock.index');

        Route::prefix('my-vaccine-requests')
            ->name('my-vaccine-requests.')
            ->controller(MyVaccineRequestController::class)
            ->group(function () {
                Route::get('/', 'myVaccineRequestsIndex')->name('index');
                Route::get('/create', 'createMyVaccineRequest')->name('create');
                Route::post('/', 'storeMyVaccineRequest')->name('store');
                Route::get('/export', 'exportMyVaccineRequests')->name('export');
                Route::post('/{vaccineRequest}/receive', 'receiveMyVaccineRequest')
                    ->whereNumber('vaccineRequest')
                    ->name('receive');
                Route::get('/{vaccineRequest}', 'myVaccineRequestShow')->whereNumber('vaccineRequest')->name('show');
            });

        Route::prefix('my-vaccination-sessions')
            ->name('my-vaccination-sessions.')
            ->controller(MyVaccinationSessionController::class)
            ->group(function () {
                Route::get('/', 'myVaccinationSessionsIndex')->name('index');
                Route::get('/create', 'createMyVaccinationSession')->name('create');
                Route::post('/', 'storeMyVaccinationSession')->name('store');
                Route::get('/export', 'export')->name('export');
                Route::get('/eligible-children', 'eligibleChildren')->name('eligible-children');
                Route::post('/{session}/attendance', 'recordAttendance')->whereNumber('session')->name('attendance');
                Route::get('/{session}/edit', 'editMyVaccinationSession')->whereNumber('session')->name('edit');
                Route::put('/{session}', 'updateMyVaccinationSession')->whereNumber('session')->name('update');
                Route::get('/{session}', 'myVaccinationSessionShow')->whereNumber('session')->name('show');
            });

        Route::prefix('my-campaigns')
            ->name('my-campaigns.')
            ->controller(MyCampaignController::class)
            ->group(function () {
                Route::get('/', 'myCampaignsIndex')->name('index');
                Route::get('/assignments/{assignment}', 'myCampaignAssignmentShow')
                    ->whereNumber('assignment')
                    ->name('show');
                Route::get('/assignments/{assignment}/assessments/create', 'createCampaignAssessmentPage')
                    ->whereNumber('assignment')
                    ->name('assessments.create');
                Route::post('/assignments/{assignment}/assessments', 'storeCampaignAssessment')
                    ->whereNumber('assignment')
                    ->name('assessments.store');
                Route::get(
                    '/assignments/{assignment}/assessments/{assessment}/edit',
                    'editCampaignAssessmentPage'
                )
                    ->whereNumber('assignment')
                    ->whereNumber('assessment')
                    ->name('assessments.edit');
                Route::put(
                    '/assignments/{assignment}/assessments/{assessment}',
                    'updateCampaignAssessment'
                )
                    ->whereNumber('assignment')
                    ->whereNumber('assessment')
                    ->name('assessments.update');
                Route::post('/assignments/{assignment}/activities', 'storeCampaignActivity')
                    ->whereNumber('assignment')
                    ->name('activities.store');
            });

        Route::get('/immunization-monitoring', ImmunizationMonitoringController::class)
            ->middleware('can:manage master data')
            ->name('immunization-monitoring.index');

        Route::prefix('my-immunization-monitoring')
            ->name('my-immunization-monitoring.')
            ->controller(MyImmunizationScheduleController::class)
            ->group(function () {
                Route::get('/', 'myImmunizationMonitoringIndex')->name('index');
                Route::get('/export', 'exportMyImmunizationMonitoring')->name('export');
                Route::get('/schedules/{schedule}/edit', 'editMyImmunizationSchedule')->whereNumber('schedule')->name('edit');
                Route::put('/schedules/{schedule}', 'updateMyImmunizationSchedule')->whereNumber('schedule')->name('update');
            });

        Route::prefix('health-workers')
            ->name('health-workers.')
            ->middleware('can:manage master data')
            ->controller(HealthWorkerAssignmentController::class)
            ->group(function () {
                Route::get('/', 'healthWorkersIndex')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/assignments', 'storeAssignment')->name('assignments.store');
                Route::get('/export', 'export')->name('export');
                Route::patch('/{user}/status', 'updateStatus')->whereNumber('user')->name('status');
                Route::get('/{user}', 'showHealthWorker')->whereNumber('user')->name('show');
            });

        Route::prefix('villages')
            ->name('villages.')
            ->middleware('can:manage master data')
            ->controller(VillageController::class)
            ->group(function () {
                Route::get('/', 'villagesIndex')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'storeVillage')->name('store');
                Route::get('/export', 'export')->name('export');
                Route::get('/{ward}', 'showVillage')->whereNumber('ward')->name('show');
            });

        Route::prefix('vaccination-records')
            ->name('vaccination-records.')
            ->controller(VaccinationRecordController::class)
            ->group(function () {
                Route::get('/', 'vaccinationRecordsIndex')->name('index');

                Route::get('/create', 'createVaccinationRecord')->name('create');

                Route::post('/', 'storeVaccinationRecord')->name('store');

                Route::get('/export', 'exportVaccinationRecords')->name('export');
            });

        Route::prefix('children')
            ->name('children.')
            ->controller(ChildManagementController::class)
            ->group(function () {
                Route::get('/', 'healthWorkerIndex')->name('index');
                Route::get('/create', 'createWorker')->name('create');
                Route::post('/', 'storeWorker')->name('store');
                Route::get('/records/{child}', 'showChild')->whereNumber('child')->name('records.show');
                Route::get('/registrations/{childRegistration}', 'showRegistration')->whereNumber('childRegistration')->name('registrations.show');
                Route::post('/registrations/{childRegistration}/verify', 'verify')->whereNumber('childRegistration')->name('registrations.verify');
                Route::post('/registrations/{childRegistration}/request-correction', 'requestCorrection')->whereNumber('childRegistration')->name('registrations.correction');
            });

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/image', [ProfileController::class, 'updateImage'])->name('profile.image.update');
        Route::delete('/profile/image', [ProfileController::class, 'deleteImage'])->name('profile.image.delete');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

        Route::prefix('two-factor')
            ->name('twofactor.')
            ->group(function () {
                Route::get('/setup', [TwoFactorController::class, 'setup'])->name('setup');
                Route::post('/enable', [TwoFactorController::class, 'enable'])->name('enable');
                Route::post('/disable', [TwoFactorController::class, 'disable'])->name('disable');
            });

        Route::prefix('users')
            ->name('users.')
            ->middleware('can:manage users')
            ->group(function () {
                Route::get('/', [UserController::class, 'index'])->name('index');
                Route::get('/create', [UserController::class, 'create'])->name('create');
                Route::post('/', [UserController::class, 'store'])->name('store');
                Route::get('/{user}', [UserController::class, 'show'])->name('show');
                Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
                Route::put('/{user}', [UserController::class, 'update'])->name('update');
                Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
            });

        Route::prefix('roles')
            ->name('roles.')
            ->middleware('can:manage roles')
            ->group(function () {
                Route::get('/', [RoleController::class, 'index'])->name('index');
                Route::get('/create', [RoleController::class, 'create'])->name('create');
                Route::post('/', [RoleController::class, 'store'])->name('store');
                Route::get('/{role}/edit', [RoleController::class, 'edit'])->name('edit');
                Route::put('/{role}', [RoleController::class, 'update'])->name('update');
                Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
            });

        Route::prefix('permissions')
            ->name('permissions.')
            ->middleware('can:manage permissions')
            ->group(function () {
                Route::get('/', [PermissionController::class, 'index'])->name('index');
                Route::get('/create', [PermissionController::class, 'create'])->name('create');
                Route::post('/', [PermissionController::class, 'store'])->name('store');
                Route::get('/{permission}/edit', [PermissionController::class, 'edit'])->name('edit');
                Route::put('/{permission}', [PermissionController::class, 'update'])->name('update');
                Route::delete('/{permission}', [PermissionController::class, 'destroy'])->name('destroy');
            });
    });

Route::middleware('auth')
    ->prefix('my-child-registrations')
    ->name('child-registrations.')
    ->controller(ChildManagementController::class)
    ->group(function () {
        Route::get('/', 'parentIndex')->name('index');
        Route::get('/create', 'createParent')->name('create');
        Route::post('/', 'storeParent')->name('store');
        Route::get('/{childRegistration}/edit', 'editParent')->whereNumber('childRegistration')->name('edit');
        Route::put('/{childRegistration}', 'updateParent')->whereNumber('childRegistration')->name('update');
    });

Route::middleware('auth')
    ->prefix('parent-portal')
    ->name('parent.')
    ->controller(ParentPortalController::class)
    ->group(function () {
        Route::get('/', 'dashboard')->name('dashboard');
        Route::get('/my-children', 'children')->name('children.index');
        Route::get('/my-children/{child}', 'showChild')->whereNumber('child')->name('children.show');
        Route::get('/vaccination-schedule', 'schedules')->name('schedules.index');
        Route::get('/vaccination-sessions', 'vaccinationSessions')->name('vaccination-sessions.index');
        Route::get('/history', 'history')->name('history.index');
        Route::get('/notifications', 'notifications')->name('notifications.index');
        Route::patch('/notifications/{notification}/read', 'markNotificationAsRead')
            ->whereNumber('notification')
            ->name('notifications.read');
    });

// Dynamic Master Data CRUD.
// Permission is assigned to roles through the existing RBAC system.
// Keep these routes outside the {roleSlug} group because the generic
// parent controller reads the first route parameter as the resource ID.
Route::middleware(['auth', 'share.active.role', 'can:manage master data'])->group(function () {
    Route::prefix('master-data-categories')
        ->name('master-data-categories.')
        ->group(function () {
            Route::get('/create', [MasterDataCategoryController::class, 'createPage'])->name('create');
            Route::get('/', [MasterDataCategoryController::class, 'index'])->name('index');
            Route::get('/{id}', [MasterDataCategoryController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [MasterDataCategoryController::class, 'editPage'])->name('edit');
            Route::post('/', [MasterDataCategoryController::class, 'store'])->name('store');
            Route::put('/{id}', [MasterDataCategoryController::class, 'update'])->name('update');
            Route::delete('/{id}', [MasterDataCategoryController::class, 'destroy'])->name('destroy');
        });

    Route::prefix('master-data-items')
        ->name('master-data-items.')
        ->group(function () {
            Route::get('/create', [MasterDataItemController::class, 'createPage'])->name('create');
            Route::get('/', [MasterDataItemController::class, 'index'])->name('index');
            Route::get('/{id}', [MasterDataItemController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [MasterDataItemController::class, 'editPage'])->name('edit');
            Route::post('/', [MasterDataItemController::class, 'store'])->name('store');
            Route::put('/{id}', [MasterDataItemController::class, 'update'])->name('update');
            Route::delete('/{id}', [MasterDataItemController::class, 'destroy'])->name('destroy');
        });
});

Route::get('/profile/image/{user}', [ProfileController::class, 'image'])
    ->middleware('auth')
    ->name('profile.image');

Route::middleware(['auth', 'share.active.role'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/image', [ProfileController::class, 'updateImage'])->name('profile.image.update');
    Route::delete('/profile/image', [ProfileController::class, 'deleteImage'])->name('profile.image.delete');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

foreach ([
    'users' => 'manage users',
    'roles' => 'manage roles',
    'permissions' => 'manage permissions',
] as $resource => $permission) {
    Route::any("/{$resource}/{path?}", function (Request $request, ?string $path = null) use ($resource) {
        $role = AdminDashboardAccess::activeRole($request->user());
        abort_unless($role, 403);

        $suffix = $path === null || $path === ''
            ? ''
            : '/'.implode('/', array_map('rawurlencode', explode('/', trim($path, '/'))));
        $target = '/'.AdminDashboardAccess::slugFor($role)."/{$resource}{$suffix}";
        $query = $request->getQueryString();

        return redirect()->to($query ? "{$target}?{$query}" : $target, 307);
    })
        ->where('path', '.*')
        ->middleware(['auth', 'share.active.role', "can:{$permission}"])
        ->name("legacy.{$resource}");
}

Route::prefix('messages')
    ->name('messages.')
    ->middleware(['auth', 'can:manage messages'])
    ->group(function () {
        Route::get('/', [MessageController::class, 'index'])->name('index');
        Route::get('/create', [MessageController::class, 'create'])->name('create');
        Route::post('/', [MessageController::class, 'store'])->name('store');
        Route::get('/{message}/edit', [MessageController::class, 'edit'])->name('edit');
        Route::put('/{message}', [MessageController::class, 'update'])->name('update');
        Route::delete('/{message}/{key}', [MessageController::class, 'destroy'])->name('destroy');
    });

Route::middleware('auth')->group(function () {
    Route::get('/payment/select', [PaymentController::class, 'showPaymentForm'])->name('payment.select');
    Route::post('/payment/process', [PaymentController::class, 'processPayment'])->name('payment.process');
    Route::get('/payment/success', [PaymentController::class, 'paymentSuccess'])->name('payment.success');
    Route::get('/payment/cancel', [PaymentController::class, 'paymentCancel'])->name('payment.cancel');
});

Route::middleware('auth')->group(function () {
    Route::resource('addresses', AddressController::class)
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);

    Route::prefix('address-locations')->name('address-locations.')->group(function () {
        Route::get('/countries/{country}/states', [AddressLocationController::class, 'states'])
            ->name('states');

        Route::get('/states/{state}/districts', [AddressLocationController::class, 'districts'])
            ->name('districts');

        Route::get('/districts/{district}/townships', [AddressLocationController::class, 'townships'])
            ->name('townships');

        Route::get('/townships/{township}/wards', [AddressLocationController::class, 'wards'])
            ->name('wards');
    });
});

require __DIR__.'/auth.php';
