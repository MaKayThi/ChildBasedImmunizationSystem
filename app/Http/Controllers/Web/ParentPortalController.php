<?php

namespace App\Http\Controllers\Web;

use App\Models\Child;
use App\Models\ChildRegistration;
use App\Models\Guardian;
use App\Models\Notification;
use App\Models\User;
use App\Models\VaccinationRecord;
use App\Models\VaccinationSchedule;
use App\Models\VaccinationSession;
use App\Support\ParentPortalAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ParentPortalController
{
    public function dashboard(Request $request): View
    {
        $parent = $this->parentUser($request);
        $childrenQuery = $this->childrenQuery($parent);
        $childIds = $this->childIds($parent);
        $pendingRegistrations = ChildRegistration::query()
            ->where('parent_user_id', $parent->getKey())
            ->whereIn('status', [
                ChildRegistration::STATUS_PENDING,
                ChildRegistration::STATUS_CORRECTION_REQUESTED,
            ])
            ->count();

        $children = (clone $childrenQuery)
            ->with(['schedules' => fn ($query) => $query
                ->whereNull('completed_at')
                ->whereDoesntHave('latestRecord')
                ->whereNotNull('due_date')
                ->orderBy('due_date')])
            ->orderBy('full_name')
            ->limit(2)
            ->get();

        $nextSchedule = VaccinationSchedule::query()
            ->with([
                'child:child_id,full_name,guardian_id',
                'child.guardian.ward:id,name',
                'vaccine:vaccine_id,vaccine_name',
            ])
            ->whereIn('child_id', $childIds)
            ->whereNull('completed_at')
            ->whereDoesntHave('latestRecord')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>=', today())
            ->orderBy('due_date')
            ->first();

        $nextSession = $nextSchedule
            ? VaccinationSession::query()
                ->with('village:id,name')
                ->whereDate('session_date', '>=', today())
                ->whereHas('children', fn (Builder $query) => $query->where('child_id', $nextSchedule->child_id))
                ->orderBy('session_date')
                ->orderBy('start_time')
                ->first()
            : null;

        $notifications = $this->notificationsQuery($parent)
            ->orderByDesc('sent_at')
            ->limit(4)
            ->get();

        return view('parent-portal.dashboard', [
            'children' => $children,
            'pendingRegistrations' => $pendingRegistrations,
            'nextSchedule' => $nextSchedule,
            'nextSession' => $nextSession,
            'notifications' => $notifications,
            'notificationCount' => $this->notificationsQuery($parent)->count(),
            'stats' => [
                'children' => (clone $childrenQuery)->count(),
                'upcoming' => $this->schedulesQuery($parent)
                    ->whereNull('completed_at')
                    ->whereDoesntHave('latestRecord')
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '>=', today())
                    ->count(),
                'overdue' => $this->schedulesQuery($parent)
                    ->whereNull('completed_at')
                    ->whereDoesntHave('latestRecord')
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '<', today())
                    ->count(),
                'completed' => VaccinationRecord::query()->whereIn('child_id', $childIds)->count(),
            ],
        ]);
    }

    public function children(Request $request): View
    {
        $parent = $this->parentUser($request);
        $children = $this->childrenQuery($parent)
            ->with(['guardian.ward:id,name', 'schedules' => fn ($query) => $query
                ->whereNull('completed_at')
                ->whereDoesntHave('latestRecord')
                ->whereNotNull('due_date')
                ->orderBy('due_date')])
            ->orderBy('full_name')
            ->get();
        $registrations = ChildRegistration::query()
            ->with('ward:id,name')
            ->where('parent_user_id', $parent->getKey())
            ->whereNull('child_id')
            ->orderByDesc('created_at')
            ->get();

        return view('parent-portal.children', [
            'children' => $children,
            'registrations' => $registrations,
            'notificationCount' => $this->notificationsQuery($parent)->count(),
        ]);
    }

    public function showChild(Child $child, Request $request): View
    {
        $parent = $this->parentUser($request);
        abort_unless($this->childrenQuery($parent)->whereKey($child->getKey())->exists(), 404);
        $child->load([
            'guardian.ward:id,name',
            'schedules.vaccine:vaccine_id,vaccine_name',
            'schedules.latestRecord',
            'vaccinationRecords.vaccine:vaccine_id,vaccine_name',
        ]);

        return view('parent-portal.child', [
            'child' => $child,
            'notificationCount' => $this->notificationsQuery($parent)->count(),
        ]);
    }

    public function schedules(Request $request): View
    {
        $parent = $this->parentUser($request);
        $schedules = $this->schedulesQuery($parent)
            ->with(['child:child_id,full_name', 'vaccine:vaccine_id,vaccine_name', 'latestRecord'])
            ->orderByRaw('CASE WHEN completed_at IS NULL THEN 0 ELSE 1 END')
            ->orderBy('due_date')
            ->paginate(10)
            ->withQueryString();

        return view('parent-portal.schedules', [
            'schedules' => $schedules,
            'notificationCount' => $this->notificationsQuery($parent)->count(),
        ]);
    }

    public function history(Request $request): View
    {
        $parent = $this->parentUser($request);
        $records = VaccinationRecord::query()
            ->with(['child:child_id,full_name', 'vaccine:vaccine_id,vaccine_name', 'administeredBy:id,first_name,middle_name,last_name'])
            ->whereIn('child_id', $this->childIds($parent))
            ->orderByDesc('administered_at')
            ->paginate(10)
            ->withQueryString();

        return view('parent-portal.history', [
            'records' => $records,
            'notificationCount' => $this->notificationsQuery($parent)->count(),
        ]);
    }

    public function notifications(Request $request): View
    {
        $parent = $this->parentUser($request);
        $notifications = $this->notificationsQuery($parent)
            ->orderByDesc('sent_at')
            ->paginate(10)
            ->withQueryString();

        return view('parent-portal.notifications', [
            'notifications' => $notifications,
            'notificationCount' => $notifications->total(),
        ]);
    }

    private function childrenQuery(User $parent): Builder
    {
        return Child::query()->whereHas('guardian', fn (Builder $query) => $query
            ->where('user_id', $parent->getKey()));
    }

    private function childIds(User $parent): Builder
    {
        return $this->childrenQuery($parent)->select('children.child_id');
    }

    private function schedulesQuery(User $parent): Builder
    {
        return VaccinationSchedule::query()->whereIn('child_id', $this->childIds($parent));
    }

    private function notificationsQuery(User $parent): Builder
    {
        $guardianId = Guardian::query()->where('user_id', $parent->getKey())->value('guardian_id');

        return Notification::query()
            ->whereNotNull('sent_at')
            ->where(function (Builder $query) use ($parent, $guardianId): void {
                $query->where('user_id', $parent->getKey());
                if ($guardianId !== null) {
                    $query->orWhere('guardian_id', $guardianId);
                }
            });
    }

    private function parentUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && ParentPortalAccess::isParentGuardian($user), 403);

        return $user;
    }
}
