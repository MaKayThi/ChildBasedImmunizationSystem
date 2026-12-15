<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChildManagementRequest;
use App\Http\Requests\ChildRegistrationReviewRequest;
use App\Http\Requests\ChildRegistrationVerificationRequest;
use App\Http\Requests\ParentChildRegistrationRequest;
use App\Http\Requests\StoreHealthWorkerChildRequest;
use App\Models\Child;
use App\Models\ChildRegistration;
use App\Services\ChildManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ChildManagementController extends Controller
{
    public function __construct(ChildManagementService $service)
    {
        parent::__construct($service);
    }

    public function healthWorkerIndex(ChildManagementRequest $request): View
    {
        Gate::authorize('viewAny', Child::class);

        return view('health-workers.children.index', $this->service->healthWorkerIndexData(
            $request->validated(),
            (int) $request->user()->getKey()
        ));
    }

    public function showChild(string $roleSlug, Child $child, Request $request): View
    {
        Gate::authorize('viewChild', $child);

        return view('health-workers.children.child-show', [
            'child' => $this->service->findAssignedChild((int) $child->getKey(), (int) $request->user()->getKey()),
        ]);
    }

    public function createWorker(string $roleSlug, Request $request): View
    {
        Gate::authorize('create', Child::class);

        return view('health-workers.children.create', $this->service->workerCreateData((int) $request->user()->getKey()));
    }

    public function storeWorker(string $roleSlug, StoreHealthWorkerChildRequest $request): RedirectResponse
    {
        Gate::authorize('create', Child::class);
        $this->service->registerChildByHealthWorker($request->validated(), (int) $request->user()->getKey());

        return redirect()
            ->route('role.children.index', ['roleSlug' => $roleSlug, 'tab' => 'children'])
            ->with('success', 'Child registered successfully.');
    }

    public function showRegistration(string $roleSlug, ChildRegistration $childRegistration, Request $request): View
    {
        Gate::authorize('viewRegistration', $childRegistration);

        return view('health-workers.children.show', [
            'registration' => $this->service->findAssignedRegistration((int) $childRegistration->getKey(), (int) $request->user()->getKey()),
        ]);
    }

    public function verify(string $roleSlug, ChildRegistration $childRegistration, ChildRegistrationVerificationRequest $request): RedirectResponse
    {
        Gate::authorize('verify', $childRegistration);
        $this->service->verifyRegistration(
            $childRegistration,
            (int) $request->user()->getKey(),
            $request->validated()
        );

        return redirect()
            ->route('role.children.index', ['roleSlug' => $roleSlug, 'tab' => 'children'])
            ->with('success', 'Child registration verified and added to the child list.');
    }

    public function requestCorrection(string $roleSlug, ChildRegistration $childRegistration, ChildRegistrationReviewRequest $request): RedirectResponse
    {
        Gate::authorize('requestCorrection', $childRegistration);
        $this->service->requestCorrection($childRegistration, $request->validated('correction_note'), (int) $request->user()->getKey());

        return redirect()
            ->route('role.children.index', ['roleSlug' => $roleSlug, 'tab' => 'pending'])
            ->with('success', 'Correction requested. The parent can update and resubmit the registration.');
    }

    public function parentIndex(Request $request): View
    {
        return view('child-registrations.index', [
            'registrations' => $this->service->parentRegistrations((int) $request->user()->getKey()),
        ]);
    }

    public function createParent(): View
    {
        return view('child-registrations.create', $this->service->parentFormOptions());
    }

    public function storeParent(ParentChildRegistrationRequest $request): RedirectResponse
    {
        $this->service->submitParentRegistration($request->validated(), (int) $request->user()->getKey());

        return redirect()->route('child-registrations.index')
            ->with('success', 'Child registration submitted. A Health Worker will review it.');
    }

    public function editParent(ChildRegistration $childRegistration): View
    {
        Gate::authorize('viewParentRegistration', $childRegistration);
        abort_unless($childRegistration->status === ChildRegistration::STATUS_CORRECTION_REQUESTED, 404);

        return view('child-registrations.edit', [
            ...$this->service->parentFormOptions(),
            'registration' => $childRegistration,
        ]);
    }

    public function updateParent(ChildRegistration $childRegistration, ParentChildRegistrationRequest $request): RedirectResponse
    {
        Gate::authorize('updateParentRegistration', $childRegistration);
        $this->service->resubmitParentRegistration($childRegistration, $request->validated());

        return redirect()->route('child-registrations.index')
            ->with('success', 'Updated child registration resubmitted for verification.');
    }
}
