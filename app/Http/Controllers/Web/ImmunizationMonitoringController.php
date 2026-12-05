<?php

namespace App\Http\Controllers\Web;

use App\Models\Child;
use App\Models\FollowUpLog;
use App\Models\VaccinationRecord;
use App\Models\VaccinationSession;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class ImmunizationMonitoringController
{
    public function __invoke(): View
    {
        $registeredChildren = Child::query()->count();
        $vaccinatedChildren = VaccinationRecord::query()->distinct()->count('child_id');
        $totalDoses = VaccinationRecord::query()->count();
        $sessionCount = VaccinationSession::query()->count();
        $followUpCount = FollowUpLog::query()->count();
        $followUpsDue = FollowUpLog::query()
            ->whereNotNull('next_follow_up_date')
            ->whereDate('next_follow_up_date', '<=', today()->toDateString())
            ->count();
        $coveragePercent = $registeredChildren > 0
            ? (int) round($vaccinatedChildren / $registeredChildren * 100)
            : 0;

        $coverageByVaccine = DB::table('vaccines')
            ->leftJoin('vaccination_records', 'vaccines.vaccine_id', '=', 'vaccination_records.vaccine_id')
            ->where('vaccines.is_active', true)
            ->groupBy('vaccines.vaccine_id', 'vaccines.vaccine_name')
            ->select('vaccines.vaccine_name')
            ->selectRaw('COUNT(DISTINCT vaccination_records.child_id) AS children_covered')
            ->orderByDesc('children_covered')
            ->orderBy('vaccines.vaccine_name')
            ->limit(8)
            ->get()
            ->map(function ($vaccine) use ($registeredChildren) {
                $vaccine->coverage_percent = $registeredChildren > 0
                    ? (int) round($vaccine->children_covered / $registeredChildren * 100)
                    : 0;

                return $vaccine;
            });

        $childLocations = DB::table('children')
            ->join('guardians', 'children.guardian_id', '=', 'guardians.guardian_id')
            ->leftJoin('user_addresses', function ($join): void {
                $join->on('guardians.user_id', '=', 'user_addresses.user_id')
                    ->where('user_addresses.is_active', true)
                    ->whereNull('user_addresses.ended_at');
            })
            ->where(fn ($query) => $query
                ->whereNotNull('guardians.ward_id')
                ->orWhereNotNull('user_addresses.ward_id'))
            ->select('children.child_id')
            ->selectRaw('COALESCE(guardians.ward_id, user_addresses.ward_id) AS ward_id');

        $villageComparison = DB::table('wards')
            ->joinSub($childLocations, 'child_locations', fn ($join) => $join
                ->on('wards.id', '=', 'child_locations.ward_id'))
            ->join('children', 'child_locations.child_id', '=', 'children.child_id')
            ->leftJoin('vaccination_records', 'children.child_id', '=', 'vaccination_records.child_id')
            ->groupBy('wards.id', 'wards.name')
            ->select('wards.id', 'wards.name')
            ->selectRaw('COUNT(DISTINCT children.child_id) AS registered_children')
            ->selectRaw('COUNT(DISTINCT vaccination_records.child_id) AS vaccinated_children')
            ->orderByRaw('CASE WHEN COUNT(DISTINCT children.child_id) = 0 THEN 0 ELSE COUNT(DISTINCT vaccination_records.child_id) * 100.0 / COUNT(DISTINCT children.child_id) END DESC')
            ->limit(6)
            ->get()
            ->map(function ($village) {
                $village->coverage_percent = (int) round(
                    $village->registered_children > 0
                        ? $village->vaccinated_children / $village->registered_children * 100
                        : 0
                );

                return $village;
            });

        $recentSessions = VaccinationSession::query()
            ->with([
                'village:id,name',
                'creator:id,first_name,middle_name,last_name',
                'status:id,key,value,label',
            ])
            ->withCount(['children', 'vaccines'])
            ->orderByDesc('session_date')
            ->limit(6)
            ->get();

        $followUps = DB::table('follow_up_logs')
            ->join('children', 'follow_up_logs.child_id', '=', 'children.child_id')
            ->leftJoin('users', 'follow_up_logs.user_id', '=', 'users.id')
            ->whereNotNull('follow_up_logs.next_follow_up_date')
            ->orderBy('follow_up_logs.next_follow_up_date')
            ->limit(6)
            ->get([
                'follow_up_logs.follow_up_id',
                'follow_up_logs.follow_up_date',
                'follow_up_logs.next_follow_up_date',
                'children.full_name AS child_name',
                'users.first_name',
                'users.middle_name',
                'users.last_name',
            ]);

        $healthWorkerActivities = DB::table('vaccination_records')
            ->join('users', 'vaccination_records.administered_by_user_id', '=', 'users.id')
            ->groupBy('users.id', 'users.first_name', 'users.middle_name', 'users.last_name')
            ->select('users.id', 'users.first_name', 'users.middle_name', 'users.last_name')
            ->selectRaw('COUNT(*) AS doses_administered')
            ->selectRaw('MAX(vaccination_records.administered_at) AS last_activity_at')
            ->orderByDesc('doses_administered')
            ->limit(6)
            ->get();

        return view('immunization-monitoring.index', [
            'isHealthWorker' => false,
            'stats' => [
                'registered_children' => $registeredChildren,
                'vaccinated_children' => $vaccinatedChildren,
                'total_doses' => $totalDoses,
                'sessions' => $sessionCount,
                'follow_ups' => $followUpCount,
                'follow_ups_due' => $followUpsDue,
                'coverage_percent' => $coveragePercent,
            ],
            'coverageByVaccine' => $coverageByVaccine,
            'villageComparison' => $villageComparison,
            'recentSessions' => $recentSessions,
            'followUps' => $followUps,
            'healthWorkerActivities' => $healthWorkerActivities,
        ]);
    }
}
