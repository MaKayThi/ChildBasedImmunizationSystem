<?php

namespace App\Repositories;

use App\Contracts\ParentPortalInterface;
use App\Models\Child;
use App\Models\ChildRegistration;
use App\Models\Guardian;
use App\Models\Notification;
use App\Models\UserAddress;
use App\Models\VaccinationSession;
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
                'sexValue:id,key,value,label',
                'schedules.vaccine:vaccine_id,vaccine_name',
                'schedules.guideline',
                'schedules.latestRecord.administeredBy:id,first_name,middle_name,last_name',
                'schedules.latestRecord.verifiedBy:id,first_name,middle_name,last_name',
                'vaccinationRecords.vaccine:vaccine_id,vaccine_name',
                'vaccinationRecords.vaccine.guidelines',
                'vaccinationRecords.administeredBy:id,first_name,middle_name,last_name',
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

    public function vaccinationSessionsForParent(int $parentId): array
    {
        $address = UserAddress::query()
            ->where('user_id', $parentId)
            ->where('is_active', true)
            ->whereNull('ended_at')
            ->whereDate('assigned_at', '<=', today()->toDateString())
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('child_registrations')
                    ->whereColumn(
                        'child_registrations.parent_user_id',
                        'user_addresses.user_id'
                    )
                    ->whereColumn(
                        'child_registrations.ward_id',
                        'user_addresses.ward_id'
                    )
                    ->where('child_registrations.status', ChildRegistration::STATUS_VERIFIED)
                    ->whereNotNull('child_registrations.child_id')
                    ->whereNotNull('child_registrations.reviewed_at');
            })
            ->with(config('eager.parent_portal.residential_address', []))
            ->orderByDesc('is_primary')
            ->orderByDesc('assigned_at')
            ->orderByDesc('address_id')
            ->first();

        if (! $address?->ward) {
            return [
                'residentialWard' => null,
                'sessions' => collect(),
            ];
        }

        $sessions = VaccinationSession::query()
            ->where('village_id', $address->ward_id)
            ->whereDate('session_date', '>=', today()->toDateString())
            ->whereHas('status', fn (Builder $query) => $query
                ->whereIn('key', ['planned', 'published'])
                ->where('is_active', true)
                ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery
                    ->where('key', 'status')
                    ->where('is_active', true)))
            ->with(config('eager.parent_portal.vaccination_sessions', []))
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->orderBy('session_id')
            ->get();

        foreach ($sessions as $session) {
            $sessionDate = $session->session_date->copy();
            $sessionVaccineIds = $session->vaccines
                ->pluck('vaccine_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $dueSchedules = $sessionVaccineIds === []
                ? collect()
                : VaccinationSchedule::query()
                    ->whereIn('child_id', $this->childIds($parentId))
                    ->whereIn('vaccine_id', $sessionVaccineIds)
                    ->whereNotNull('due_date')
                    ->whereNull('completed_at')
                    ->where('requires_manual_review', false)
                    ->whereDate('due_date', '>=', $sessionDate->copy()->subDays(30)->toDateString())
                    ->whereDate('due_date', '<=', $sessionDate->copy()->addDays(30)->toDateString())
                    ->whereDoesntHave('latestRecord')
                    ->with(config('eager.parent_portal.child_due_schedules', []))
                    ->orderBy('child_id')
                    ->orderBy('due_date')
                    ->orderBy('vaccine_id')
                    ->orderBy('dose_number')
                    ->get()
                    ->filter(fn (VaccinationSchedule $schedule): bool =>
                        ! $schedule->isSkippedAt($sessionDate)
                    )
                    ->values();

            $session->setRelation('parentDueSchedules', $dueSchedules);
        }

        return [
            'residentialWard' => $address->ward,
            'sessions' => $sessions,
        ];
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
        return $this->notificationsQuery($parentId)
            ->whereNull('read_at')
            ->count();
    }

    public function markNotificationAsRead(int $parentId, int $notificationId): bool
    {
        $notification = $this->notificationsQuery($parentId)
            ->whereKey($notificationId)
            ->first();

        if (! $notification) {
            return false;
        }

        if (! $notification->read_at) {
            $notification->read_at = now();
            $notification->save();
        }

        return true;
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
