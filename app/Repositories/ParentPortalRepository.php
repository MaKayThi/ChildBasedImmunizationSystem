<?php

namespace App\Repositories;

use App\Contracts\ParentPortalInterface;
use App\Models\Child;
use App\Models\ChildRegistration;
use App\Models\Guardian;
use App\Models\Notification;
use App\Models\VaccinationRecord;
use App\Models\VaccinationSchedule;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ParentPortalRepository extends BaseRepository implements ParentPortalInterface
{
    public function __construct()
    {
        parent::__construct('Child');
    }

    public function childrenForParent(int $parentId): Collection
    {
        return $this->childrenQuery($parentId)
            ->with([
                'guardian.ward:id,name',
                'schedules' => fn ($query) => $query
                    ->whereNull('completed_at')
                    ->whereDoesntHave('latestRecord')
                    ->where(fn ($scheduleQuery) => $scheduleQuery
                        ->whereNotNull('due_date')
                        ->orWhere('requires_manual_review', true))
                    ->orderBy('due_date'),
            ])
            ->orderBy('full_name')
            ->get();
    }

    public function registrationsForParent(int $parentId): Collection
    {
        return ChildRegistration::query()
            ->with([
                'ward:id,name',
                'priorVaccinations.vaccine:vaccine_id,vaccine_name',
            ])
            ->where('parent_user_id', $parentId)
            ->whereNull('child_id')
            ->orderByDesc('created_at')
            ->get();
    }

    public function findChildForParent(int $parentId, int $childId): ?Child
    {
        return $this->childrenQuery($parentId)
            ->whereKey($childId)
            ->with([
                'guardian.ward:id,name',
                'schedules.vaccine:vaccine_id,vaccine_name',
                'schedules.latestRecord',
                'vaccinationRecords.vaccine:vaccine_id,vaccine_name',
                'vaccinationRecords.verifiedBy:id,first_name,middle_name,last_name',
            ])
            ->first();
    }

    public function schedulesForParent(int $parentId): LengthAwarePaginator
    {
        return VaccinationSchedule::query()
            ->whereIn('child_id', $this->childIds($parentId))
            ->with([
                'child:child_id,full_name',
                'vaccine:vaccine_id,vaccine_name',
                'latestRecord',
            ])
            ->orderByRaw('CASE WHEN completed_at IS NULL THEN 0 ELSE 1 END')
            ->orderBy('due_date')
            ->paginate(10)
            ->withQueryString();
    }

    public function historyForParent(int $parentId): LengthAwarePaginator
    {
        return VaccinationRecord::query()
            ->with([
                'child:child_id,full_name',
                'vaccine:vaccine_id,vaccine_name',
                'administeredBy:id,first_name,middle_name,last_name',
                'verifiedBy:id,first_name,middle_name,last_name',
            ])
            ->whereIn('child_id', $this->childIds($parentId))
            ->orderByDesc('administered_at')
            ->paginate(10)
            ->withQueryString();
    }

    public function notificationsForParent(int $parentId): LengthAwarePaginator
    {
        return $this->notificationsQuery($parentId)
            ->orderByDesc('sent_at')
            ->paginate(10)
            ->withQueryString();
    }

    public function notificationCount(int $parentId): int
    {
        return $this->notificationsQuery($parentId)->count();
    }

    private function childrenQuery(int $parentId): Builder
    {
        return Child::query()->whereHas(
            'guardian',
            fn (Builder $query) => $query->where('user_id', $parentId)
        );
    }

    private function childIds(int $parentId): Builder
    {
        return $this->childrenQuery($parentId)->select('children.child_id');
    }

    private function notificationsQuery(int $parentId): Builder
    {
        $guardianId = Guardian::query()
            ->where('user_id', $parentId)
            ->value('guardian_id');

        return Notification::query()
            ->whereNotNull('sent_at')
            ->where(function (Builder $query) use ($parentId, $guardianId): void {
                $query->where('user_id', $parentId);

                if ($guardianId !== null) {
                    $query->orWhere('guardian_id', $guardianId);
                }
            });
    }
}
