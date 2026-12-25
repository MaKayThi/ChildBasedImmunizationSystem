
@extends('layouts.app')

@section('title', 'Immunization Monitoring')
@section('description', $isHealthWorker
    ? 'Monitor vaccination coverage and field operations in your assigned villages.'
    : 'Monitor vaccination coverage, villages, sessions, follow-ups, and health worker activity.')

@section('content')
<section aria-labelledby="immunization-monitoring-heading">
    <div class="mb-5">
      
        <h2 id="immunization-monitoring-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Immunization Monitoring</h2>
        <p class="mt-1 text-sm text-slate-500">{{ $isHealthWorker ? 'A live overview of vaccination coverage and field operations in your assigned villages.' : 'A live overview of vaccination coverage and field operations.' }}</p>
    </div>

    <nav aria-label="Immunization monitoring sections" class="mb-5 overflow-x-auto rounded-xl border border-slate-200 bg-white p-1.5">
        <div class="flex min-w-max gap-1">
            @foreach ([
                ['id' => 'overview', 'label' => 'Overview'],
                ['id' => 'village-monitoring', 'label' => 'Village Monitoring'],
                ['id' => 'vaccination-coverage', 'label' => 'Vaccination Coverage'],
                ['id' => 'session-monitoring', 'label' => 'Session Monitoring'],
                ['id' => 'follow-up-monitoring', 'label' => 'Follow-up Monitoring'],
                ['id' => 'health-worker-activities', 'label' => 'Health Worker Activities'],
            ] as $section)
                <a href="#{{ $section['id'] }}" class="rounded-lg px-3 py-2 text-xs font-medium text-slate-600 transition hover:bg-sky-50 hover:text-sky-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500">
                    {{ $section['label'] }}
                </a>
            @endforeach
        </div>
    </nav>

    <section id="overview" class="scroll-mt-24" aria-labelledby="monitoring-overview-heading">
        <div class="mb-3">
            <h3 id="monitoring-overview-heading" class="text-base font-semibold text-slate-900">Overview</h3>
            <p class="mt-1 text-xs text-slate-500">Up-to-date coverage counts children with doses due by today who have completed every dose due{{ $isHealthWorker ? ' in your assigned villages' : '' }}. Children with any recorded dose are shown separately.</p>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ([
                ['label' => 'Registered Children', 'value' => $stats['registered_children'], 'caption' => 'Active child records', 'icon' => 'users-round', 'tone' => 'sky'],
                ['label' => 'Children with Any Dose', 'value' => $stats['vaccinated_children'], 'caption' => 'At least one recorded dose', 'icon' => 'heart', 'tone' => 'emerald'],
                ['label' => 'Any-dose Reach', 'value' => $stats['dose_reach_percent'].'%', 'caption' => 'Of registered children with at least one recorded dose', 'icon' => 'activity', 'tone' => 'blue'],
                ['label' => 'Up-to-date Coverage', 'value' => $stats['up_to_date_percent'].'%', 'caption' => number_format($stats['up_to_date_children']).' of '.number_format($stats['eligible_children']).' children with doses due', 'icon' => 'check-circle', 'tone' => 'emerald'],
                ['label' => 'Doses Administered', 'value' => $stats['total_doses'], 'caption' => 'All recorded vaccination doses', 'icon' => 'syringe', 'tone' => 'violet'],
                ['label' => 'Vaccination Sessions', 'value' => $stats['sessions'], 'caption' => 'Sessions on record', 'icon' => 'calendar-check', 'tone' => 'amber'],
            ] as $stat)
                <article class="surface-card p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500">{{ $stat['label'] }}</p>
                            <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ is_numeric($stat['value']) ? number_format($stat['value']) : $stat['value'] }}</p>
                            <p class="mt-1 text-[11px] leading-4 text-slate-500">{{ $stat['caption'] }}</p>
                        </div>
                        <span @class([
                            'flex h-9 w-9 shrink-0 items-center justify-center rounded-full',
                            'bg-sky-50 text-sky-700' => $stat['tone'] === 'sky',
                            'bg-emerald-50 text-emerald-700' => $stat['tone'] === 'emerald',
                            'bg-blue-50 text-blue-700' => $stat['tone'] === 'blue',
                            'bg-violet-50 text-violet-700' => $stat['tone'] === 'violet',
                            'bg-amber-50 text-amber-700' => $stat['tone'] === 'amber',
                        ])>
                            <x-icon :name="$stat['icon']" class="h-4 w-4" />
                        </span>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <div class="mt-4 grid gap-4 xl:grid-cols-2">
        <section id="vaccination-coverage" class="surface-card scroll-mt-24 p-5 sm:p-6" aria-labelledby="coverage-chart-heading">
            <div class="mb-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Dose Reach</p>
                <h3 id="coverage-chart-heading" class="mt-1 text-base font-semibold text-slate-900">Children with a Recorded Dose by Vaccine</h3>
                <p class="mt-1 text-xs text-slate-500">Share of registered children with at least one recorded dose of each vaccine.</p>
            </div>
            @if ($coverageByVaccine->isNotEmpty())
                <div class="space-y-4">
                    @foreach ($coverageByVaccine as $vaccine)
                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-3">
                                <span class="truncate text-xs font-medium text-slate-700">{{ $vaccine->vaccine_name }}</span>
                                <span class="shrink-0 text-xs text-slate-500">{{ number_format($vaccine->children_covered) }} / {{ number_format($stats['registered_children']) }} children <span class="ml-1 font-semibold text-slate-800">{{ $vaccine->dose_reach_percent }}%</span></span>
                            </div>
                            <div class="h-2.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="{{ $vaccine->vaccine_name }} recorded-dose reach" aria-valuenow="{{ $vaccine->dose_reach_percent }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="h-full rounded-full bg-sky-600 transition-all" style="width: {{ max(0, min(100, (int) $vaccine->dose_reach_percent)) }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-xl bg-slate-50 px-4 py-8 text-center">
                    <x-icon name="syringe" class="mx-auto h-6 w-6 text-slate-400" />
                    <p class="mt-2 text-sm font-medium text-slate-700">No active vaccines to chart</p>
                    <p class="mt-1 text-xs text-slate-500">Active vaccine records will appear here.</p>
                </div>
            @endif
        </section>

        <section id="village-monitoring" class="surface-card scroll-mt-24 p-5 sm:p-6" aria-labelledby="village-comparison-heading">
            <div class="mb-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Village Monitoring</p>
                <h3 id="village-comparison-heading" class="mt-1 text-base font-semibold text-slate-900">Up-to-date Coverage by Village</h3>
                <p class="mt-1 text-xs text-slate-500">Children with all doses due by today completed, among children with doses due.</p>
            </div>
            @if ($villageComparison->isNotEmpty())
                <div class="space-y-4">
                    @foreach ($villageComparison as $village)
                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-3">
                                @if ($isHealthWorker)
                                    <a href="{{ route('role.my-villages.show', ['ward' => $village->id]) }}" class="truncate text-xs font-medium text-slate-700 hover:text-sky-700">{{ $village->name }}</a>
                                @else
                                    <a href="{{ route('role.villages.show', $village->id) }}" class="truncate text-xs font-medium text-slate-700 hover:text-sky-700">{{ $village->name }}</a>
                                @endif
                                <span class="shrink-0 text-xs text-slate-500">{{ number_format($village->up_to_date_children) }} / {{ number_format($village->eligible_children) }} children with doses due <span class="ml-1 font-semibold text-slate-800">{{ $village->up_to_date_percent }}%</span></span>
                            </div>
                            <div class="h-2.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="{{ $village->name }} up-to-date coverage" aria-valuenow="{{ $village->up_to_date_percent }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ max(0, min(100, (int) $village->up_to_date_percent)) }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="mt-4 border-t border-slate-100 pt-3 text-[11px] leading-4 text-slate-400">Village totals include children whose guardian has an active address in that village.</p>
            @else
                <div class="rounded-xl bg-slate-50 px-4 py-8 text-center">
                    <x-icon name="map-pin" class="mx-auto h-6 w-6 text-slate-400" />
                    <p class="mt-2 text-sm font-medium text-slate-700">No village coverage data yet</p>
                    <p class="mt-1 text-xs text-slate-500">Link guardian addresses and vaccination records to compare villages.</p>
                </div>
            @endif
        </section>
    </div>

    <section id="session-monitoring" class="surface-card scroll-mt-24 mt-4 overflow-hidden" aria-labelledby="recent-sessions-heading">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Session Monitoring</p>
                <h3 id="recent-sessions-heading" class="mt-1 text-base font-semibold text-slate-900">Recent Sessions</h3>
                <p class="mt-1 text-xs text-slate-500">{{ $isHealthWorker ? 'Latest vaccination sessions in your assigned villages.' : 'Latest vaccination sessions recorded in the system.' }}</p>
            </div>
            <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-medium text-sky-700">{{ number_format($stats['sessions']) }} total</span>
        </div>
        @if ($recentSessions->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[700px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100 uppercase tracking-wide">
                            <th scope="col" class="px-5 py-3 font-semibold sm:px-6">Session</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Village</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Date</th>
                            <th scope="col" class="px-5 py-3 text-right font-semibold">Children</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-5 py-3 font-semibold sm:px-6">Created By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($recentSessions as $session)
                            @php
                                $sessionStatus = $session->status?->label ?: $session->status?->value ?: ($session->status?->key ? \Illuminate\Support\Str::headline($session->status->key) : 'Status not set');
                            @endphp
                            <tr class="transition-colors hover:bg-sky-50/50">
                                <td class="px-5 py-3.5 text-sm font-medium text-slate-800 sm:px-6">{{ $session->session_name ?: 'Vaccination Session #'.$session->session_id }}</td>
                                <td class="px-5 py-3.5 text-sm text-slate-600">{{ $session->village?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-sm text-slate-600">{{ $session->session_date?->format('d M Y') }}</td>
                                <td class="px-5 py-3.5 text-right text-sm font-medium text-slate-700">{{ number_format($session->children_count) }}</td>
                                <td class="px-5 py-3.5 text-xs text-slate-600">{{ $sessionStatus }}</td>
                                <td class="px-5 py-3.5 text-sm text-slate-600 sm:px-6">{{ $session->creator?->name ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="px-6 py-10 text-center">
                <x-icon name="calendar-check" class="mx-auto h-6 w-6 text-slate-400" />
                <p class="mt-2 text-sm font-medium text-slate-700">No vaccination sessions yet</p>
                <p class="mt-1 text-xs text-slate-500">Newly recorded sessions will appear here.</p>
            </div>
        @endif
    </section>

    <div class="mt-4 grid gap-4 xl:grid-cols-2">
        <section id="follow-up-monitoring" class="surface-card scroll-mt-24 overflow-hidden" aria-labelledby="follow-up-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Follow-up Monitoring</p>
                <h3 id="follow-up-heading" class="mt-1 text-base font-semibold text-slate-900">Follow-up Overview</h3>
                <p class="mt-1 text-xs text-slate-500">
                    {{ number_format($stats['follow_ups_due']) }} due or overdue ·
                    {{ number_format($stats['follow_ups']) }} follow-ups recorded
                </p>
            </div>

            <div class="grid grid-cols-2 gap-3 p-5 sm:grid-cols-4 sm:px-6">
                <div class="rounded-lg bg-rose-50 p-3">
                    <p class="text-xs font-medium text-rose-700">Overdue</p>
                    <p class="mt-1 text-2xl font-semibold text-rose-800">
                        {{ number_format($followUpSummary->overdue ?? 0) }}
                    </p>
                </div>

                <div class="rounded-lg bg-amber-50 p-3">
                    <p class="text-xs font-medium text-amber-700">Due Today</p>
                    <p class="mt-1 text-2xl font-semibold text-amber-800">
                        {{ number_format($followUpSummary->due_today ?? 0) }}
                    </p>
                </div>

                <div class="rounded-lg bg-sky-50 p-3">
                    <p class="text-xs font-medium text-sky-700">Next 7 Days</p>
                    <p class="mt-1 text-2xl font-semibold text-sky-800">
                        {{ number_format($followUpSummary->due_next_7_days ?? 0) }}
                    </p>
                </div>

                <div class="rounded-lg bg-slate-100 p-3">
                    <p class="text-xs font-medium text-slate-600">Later</p>
                    <p class="mt-1 text-2xl font-semibold text-slate-800">
                        {{ number_format($followUpSummary->later ?? 0) }}
                    </p>
                </div>
            </div>

            <div class="border-t border-slate-100">
                <div class="px-5 py-4 sm:px-6">
                    <h4 class="text-sm font-semibold text-slate-900">Village Follow-up Workload</h4>
                    <p class="mt-1 text-xs text-slate-500">Follow-up records due or overdue within the next 7 days.</p>
                </div>

                @if ($followUpVillageWorkload->isNotEmpty())
                    <div class="divide-y divide-slate-100">
                        @foreach ($followUpVillageWorkload as $workload)
                            <div class="flex items-center justify-between gap-3 px-5 py-3 sm:px-6">
                                <p class="min-w-0 truncate text-sm font-medium text-slate-800">
                                    {{ $workload->name }}
                                </p>

                                <div class="flex shrink-0 items-center gap-3 text-xs">
                                    <span class="font-semibold text-rose-700">
                                        {{ number_format($workload->overdue) }} overdue
                                    </span>
                                    <span class="font-semibold text-amber-700">
                                        {{ number_format($workload->due_today) }} today
                                    </span>
                                    <span class="font-semibold text-sky-700">
                                        {{ number_format($workload->due_next_7_days) }} upcoming
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="px-6 py-8 text-center">
                        <x-icon name="calendar-check" class="mx-auto h-6 w-6 text-slate-400" />
                        <p class="mt-2 text-sm font-medium text-slate-700">No village follow-up workload</p>
                        <p class="mt-1 text-xs text-slate-500">No follow-ups are due or overdue within the next 7 days.</p>
                    </div>
                @endif
            </div>
        </section>

        <section id="health-worker-activities" class="surface-card scroll-mt-24 overflow-hidden" aria-labelledby="health-worker-activities-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Health Worker Activities</p>
                <h3 id="health-worker-activities-heading" class="mt-1 text-base font-semibold text-slate-900">Recent Vaccination Activity</h3>
                <p class="mt-1 text-xs text-slate-500">Health workers ranked by doses they have recorded.</p>
            </div>
            @if ($healthWorkerActivities->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($healthWorkerActivities as $activity)
                        @php
                            $activityName = trim(implode(' ', array_filter([$activity->first_name, $activity->middle_name, $activity->last_name])));
                        @endphp
                        <div class="flex items-center justify-between gap-3 px-5 py-3.5 sm:px-6">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-sky-50 text-xs font-semibold text-sky-700">{{ strtoupper(substr($activityName ?: 'H', 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-800">{{ $activityName ?: 'Health Worker' }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">Last recorded {{ \Illuminate\Support\Carbon::parse($activity->last_activity_at)->diffForHumans() }}</p>
                                </div>
                            </div>
                            <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">{{ number_format($activity->doses_administered) }} doses</span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="px-6 py-9 text-center">
                    <x-icon name="users-round" class="mx-auto h-6 w-6 text-slate-400" />
                    <p class="mt-2 text-sm font-medium text-slate-700">No health worker activity yet</p>
                    <p class="mt-1 text-xs text-slate-500">Recorded vaccinations will show activity here.</p>
                </div>
            @endif
        </section>
    </div>

    <footer class="mt-5 text-xs text-slate-400">{{ config('app.name', 'CBIMS') }} · Child Immunization Management System</footer>
</section>
@endsection
