<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChildManagementRequest;
use App\Http\Requests\ChildRegistrationReviewRequest;
use App\Http\Requests\ParentChildRegistrationRequest;
use App\Http\Requests\StoreHealthWorkerChildRequest;
use App\Models\Child;
use App\Models\ChildRegistration;
use App\Services\ChildManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ChildManagementController extends Controller
{
    private const GUARDIAN_RELATIONSHIPS = [
        'Mother',
        'Father',
        'Parent',
        'Grandparent',
        'Sibling',
        'Other',
    ];

    public function __construct(ChildManagementService $service)
    {
        parent::__construct($service);
    }

    /*
    |--------------------------------------------------------------------------
    | Health Worker Child Management
    |--------------------------------------------------------------------------
    */

    public function healthWorkerIndex(
        ChildManagementRequest $request
    ): View {
        Gate::authorize('viewAny', Child::class);

        $filters = $request->validated();
        $wardIds = $this->activeWardIds(
            (int) $request->user()->getKey()
        );

        $tab = $filters['tab'] ?? 'children';

        $records = $tab === 'children'
            ? $this->service->childrenForIndex($filters, $wardIds)
            : $this->service->registrationsForIndex($filters, $wardIds);

        return view('health-workers.children.index', [
            'tab' => $tab,
            'records' => $records,
            'filters' => $filters,
            'villages' => $this->service->assignedWards($wardIds),
            'genderOptions' => $this->service->genderOptions(),
            'stats' => $this->service->childStats($wardIds),
        ]);
    }

    public function showChild(
        string $roleSlug,
        Child $child,
        Request $request
    ): View {
        Gate::authorize('viewChild', $child);

        $child = $this->service->findAssignedChild(
            (int) $child->getKey(),
            $this->activeWardIds(
                (int) $request->user()->getKey()
            )
        );

        return view(
            'health-workers.children.child-show',
            compact('child')
        );
    }

    public function createWorker(
        string $roleSlug,
        Request $request
    ): View {
        Gate::authorize('create', Child::class);

        $wardIds = $this->activeWardIds(
            (int) $request->user()->getKey()
        );

        return view('health-workers.children.create', [
            'villages' => $this->service->workerWards($wardIds),
            'townships' => $this->service->townshipsForWards($wardIds),
            'genderOptions' => $this->service->genderOptions(),
            'guardianRelationships' => self::GUARDIAN_RELATIONSHIPS,
        ]);
    }

    public function storeWorker(
        string $roleSlug,
        StoreHealthWorkerChildRequest $request
    ): RedirectResponse {
        Gate::authorize('create', Child::class);

        $this->service->registerChildByHealthWorker(
            $request->validated(),
            (int) $request->user()->getKey(),
            $this->activeWardIds(
                (int) $request->user()->getKey()
            )
        );

        return redirect()
            ->route('role.children.index', [
                'roleSlug' => $roleSlug,
                'tab' => 'children',
            ])
            ->with('success', 'Child registered successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Parent Registration Review by Health Worker
    |--------------------------------------------------------------------------
    */

    public function showRegistration(
        string $roleSlug,
        ChildRegistration $childRegistration,
        Request $request
    ): View {
        Gate::authorize('viewRegistration', $childRegistration);

        $registration = $this->service->findAssignedRegistration(
            (int) $childRegistration->getKey(),
            $this->activeWardIds(
                (int) $request->user()->getKey()
            )
        );

        return view('health-workers.children.show', [
            'registration' => $registration,
        ]);
    }

    public function verify(
        string $roleSlug,
        ChildRegistration $childRegistration,
        Request $request
    ): RedirectResponse {
        Gate::authorize('verify', $childRegistration);

        $this->service->verifyRegistration(
            $childRegistration,
            (int) $request->user()->getKey()
        );

        return redirect()
            ->route('role.children.index', [
                'roleSlug' => $roleSlug,
                'tab' => 'children',
            ])
            ->with(
                'success',
                'Child registration verified and added to the child list.'
            );
    }

    public function requestCorrection(
        string $roleSlug,
        ChildRegistration $childRegistration,
        ChildRegistrationReviewRequest $request
    ): RedirectResponse {
        Gate::authorize('requestCorrection', $childRegistration);

        $this->service->requestCorrection(
            $childRegistration,
            $request->validated('correction_note'),
            (int) $request->user()->getKey()
        );

        return redirect()
            ->route('role.children.index', [
                'roleSlug' => $roleSlug,
                'tab' => 'pending',
            ])
            ->with(
                'success',
                'Correction requested. The parent can update and resubmit the registration.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Parent Child Registration
    |--------------------------------------------------------------------------
    */

    public function parentIndex(Request $request): View
    {
        $registrations = $this->service->parentRegistrations(
            (int) $request->user()->getKey()
        );

        return view(
            'child-registrations.index',
            compact('registrations')
        );
    }

    public function createParent(): View
    {
        return view(
            'child-registrations.create',
            $this->service->parentFormOptions()
        );
    }

    public function storeParent(
        ParentChildRegistrationRequest $request
    ): RedirectResponse {
        $this->service->submitParentRegistration(
            $request->validated(),
            (int) $request->user()->getKey()
        );

        return redirect()
            ->route('child-registrations.index')
            ->with(
                'success',
                'Child registration submitted. A Health Worker will review it.'
            );
    }

    public function editParent(
        ChildRegistration $childRegistration
    ): View {
        Gate::authorize(
            'viewParentRegistration',
            $childRegistration
        );

        abort_unless(
            $childRegistration->status
                === ChildRegistration::STATUS_CORRECTION_REQUESTED,
            404
        );

        return view('child-registrations.edit', [
            ...$this->service->parentFormOptions(),
            'registration' => $childRegistration,
        ]);
    }

    public function updateParent(
        ChildRegistration $childRegistration,
        ParentChildRegistrationRequest $request
    ): RedirectResponse {
        Gate::authorize(
            'updateParentRegistration',
            $childRegistration
        );

        $this->service->resubmitParentRegistration(
            $childRegistration,
            $request->validated()
        );

        return redirect()
            ->route('child-registrations.index')
            ->with(
                'success',
                'Updated child registration resubmitted for verification.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Shared Helper
    |--------------------------------------------------------------------------
    */

    private function activeWardIds(int $userId): Collection
    {
        return $this->service->activeWardIds($userId);
    }
}
