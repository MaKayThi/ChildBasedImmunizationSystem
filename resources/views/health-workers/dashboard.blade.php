@extends('layouts.app')

@section('title', 'Health Worker Dashboard')
@section('description', 'Your vaccination outreach at a glance.')

@section('content')
<section id="overview" aria-labelledby="health-worker-dashboard-heading" class="space-y-5">
    <header class="overflow-hidden rounded-2xl bg-gradient-to-r from-sky-900 via-sky-800 to-cyan-700 px-5 py-6 text-white shadow-lg shadow-sky-900/10 sm:px-7">
        <div class="flex flex-wrap items-end justify-between gap-5">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-sky-100">Child-Based Immunization</p>
                <h2 id="health-worker-dashboard-heading" class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">
                    Welcome, {{ auth()->user()->name ?: 'Health Worker' }}
                </h2>
                <p class="mt-2 max-w-xl text-sm leading-6 text-sky-50">
                    Your assigned villages, children, and upcoming vaccination work.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <span class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-medium backdrop-blur">
                    <x-icon name="map-pin" class="h-4 w-4" />
                    {{ number_format($assignedVillageCount) }} {{ \Illuminate\Support\Str::plural('assigned village', $assignedVillageCount) }}
                </span>
                <time datetime="{{ now()->toDateString() }}" class="rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-medium backdrop-blur">
                    {{ now()->format('l, j M Y') }}
                </time>
            </div>
        </div>
    </header>

    <div class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
        @foreach ($stats as $stat)
            <article data-metric="{{ \Illuminate\Support\Str::slug($stat['label']) }}" data-value="{{ $stat['value'] }}" @class([
                'surface-card border-t-4 p-5',
                'border-t-sky-500' => $stat['tone'] === 'sky',
                'border-t-emerald-500' => $stat['tone'] === 'emerald',
                'border-t-amber-500' => $stat['tone'] === 'amber',
                'border-t-rose-500' => $stat['tone'] === 'rose',
            ])>
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                        <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">{{ number_format($stat['value']) }}</p>
                    </div>
                    <span @class([
                        'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl',
                        'bg-sky-50 text-sky-700' => $stat['tone'] === 'sky',
                        'bg-emerald-50 text-emerald-700' => $stat['tone'] === 'emerald',
                        'bg-amber-50 text-amber-700' => $stat['tone'] === 'amber',
                        'bg-rose-50 text-rose-700' => $stat['tone'] === 'rose',
                    ])>
                        <x-icon :name="$stat['icon']" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-3 text-xs leading-5 text-slate-500">{{ $stat['description'] }}</p>
            </article>
        @endforeach
    </div>

    <div class="grid gap-5 xl:grid-cols-2">
        <section id="immunization-progress" class="surface-card p-5 sm:p-6" aria-labelledby="immunization-progress-heading">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 id="immunization-progress-heading" class="text-base font-semibold text-slate-900">Immunization Progress</h2>
                    <p class="mt-1 text-xs text-slate-500">Children with at least one recorded dose in your villages</p>
                </div>
                <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-medium text-sky-700">All time</span>
            </div>
            <div class="mt-5 flex flex-wrap items-center justify-center gap-8">
                <div
                    class="flex h-40 w-40 shrink-0 items-center justify-center rounded-full p-4"
                    role="img"
                    aria-label="{{ $coveragePercent }} percent vaccination coverage"
                    @style(['background' => "conic-gradient(#0284c7 0% {$coveragePercent}%, #e2e8f0 {$coveragePercent}% 100%)"])
                >
                    <div class="flex h-full w-full flex-col items-center justify-center rounded-full bg-white">
                        <span class="text-3xl font-bold tracking-tight text-slate-900">{{ $coveragePercent }}%</span>
                        <span class="text-xs font-medium text-slate-500">Coverage</span>
                    </div>
                </div>
                <dl class="space-y-4">
                    <div class="flex items-center gap-3">
                        <span class="h-3 w-3 rounded-full bg-sky-500"></span>
                        <div>
                            <dt class="text-sm text-slate-500">Vaccinated children</dt>
                            <dd class="font-semibold text-slate-800">{{ number_format($vaccinatedChildren) }}</dd>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="h-3 w-3 rounded-full bg-slate-300"></span>
                        <div>
                            <dt class="text-sm text-slate-500">Total children</dt>
                            <dd class="font-semibold text-slate-800">{{ number_format($totalChildren) }}</dd>
                        </div>
                    </div>
                </dl>
            </div>
            <div class="mt-5 flex items-center gap-3 rounded-xl bg-sky-50 px-4 py-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-sky-600 text-white">
                    <x-icon name="activity" class="h-4 w-4" />
                </span>
                <div>
                    <p class="text-sm font-semibold text-sky-800">Village coverage summary</p>
                    <p class="text-xs text-sky-700">Based on vaccination records for children in your active assignments.</p>
                </div>
            </div>
        </section>

        <section id="my-villages" class="surface-card p-5 sm:p-6" aria-labelledby="my-villages-heading">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="my-villages-heading" class="text-base font-semibold text-slate-900">My Villages Overview</h2>
                    <p class="mt-1 text-xs text-slate-500">Coverage and children due for vaccination</p>
                </div>
                <div class="flex flex-wrap gap-3 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-sky-500"></span>Coverage</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-500"></span>Due children</span>
                </div>
            </div>
            @if ($villages->isNotEmpty())
                <div class="mt-5 flex h-48 items-end gap-3 border-b border-l border-slate-200 px-3 pb-2 pt-3" role="img" aria-label="Village vaccination coverage chart">
                    @foreach ($villages as $village)
                        <div class="flex min-w-0 flex-1 flex-col items-center justify-end">
                            <div class="flex h-36 items-end gap-1">
                                <span class="w-4 rounded-t bg-sky-500" @style(['height' => $village->coverage_percent . '%']) title="{{ $village->coverage_percent }}% coverage"></span>
                                <span class="w-4 rounded-t bg-emerald-500" @style(['height' => $village->due_bar_percent . '%']) title="{{ $village->due_children }} children due"></span>
                            </div>
                            <span class="mt-2 block w-full truncate text-center text-[11px] text-slate-600" title="{{ $village->name }}">{{ $village->name }}</span>
                            <span class="mt-0.5 text-[10px] text-slate-400">{{ $village->coverage_percent }}% · {{ $village->due_children }} due</span>
                        </div>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-slate-500">
                    Showing up to five of your {{ number_format($assignedVillageCount) }} assigned villages.
                </p>
            @else
                <div class="mt-5 rounded-xl border border-dashed border-slate-200 px-4 py-10 text-center">
                    <x-icon name="map-pin" class="mx-auto h-7 w-7 text-slate-400" />
                    <p class="mt-2 text-sm font-medium text-slate-700">No villages assigned yet</p>
                    <p class="mt-1 text-xs text-slate-500">Contact an administrator to receive a village assignment.</p>
                </div>
            @endif
        </section>
    </div>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1.15fr)_minmax(18rem,0.85fr)]">
        <section id="upcoming-sessions" class="surface-card overflow-hidden" aria-labelledby="upcoming-sessions-heading">
            <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h2 id="upcoming-sessions-heading" class="text-base font-semibold text-slate-900">Upcoming Vaccination Sessions</h2>
                    <p class="mt-1 text-xs text-slate-500">Scheduled sessions in your assigned villages</p>
                </div>
                <a href="{{ route('role.my-vaccination-sessions.index') }}" class="shrink-0 text-xs font-semibold text-sky-700 hover:text-sky-900">View all sessions</a>
            </div>
            @if ($upcomingSessions->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[36rem] text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th scope="col" class="px-5 py-3 font-medium sm:px-6">Date</th>
                                <th scope="col" class="px-5 py-3 font-medium">Village</th>
                                <th scope="col" class="px-5 py-3 font-medium">Children</th>
                                <th scope="col" class="px-5 py-3 font-medium">Session</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($upcomingSessions as $session)
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-3 text-sm text-slate-600 sm:px-6">{{ $session->session_date?->format('M j, Y') }}</td>
                                    <td class="px-5 py-3 text-sm font-medium text-slate-800">{{ $session->village?->name ?? 'Village unavailable' }}</td>
                                    <td class="px-5 py-3 text-sm text-slate-600">{{ number_format($session->children_count) }}</td>
                                    <td class="px-5 py-3 text-sm text-slate-500">{{ $session->session_name ?: 'Vaccination session' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-6 py-10 text-center">
                    <p class="text-sm font-medium text-slate-700">No upcoming sessions</p>
                    <p class="mt-1 text-xs text-slate-500">Scheduled sessions for your villages will appear here.</p>
                </div>
            @endif
        </section>

        <section class="surface-card p-5 sm:p-6" aria-labelledby="quick-actions-heading">
            <div class="mb-4">
                <h2 id="quick-actions-heading" class="text-base font-semibold text-slate-900">Quick Actions</h2>
                <p class="mt-1 text-xs text-slate-500">Shortcuts to your assigned work and records</p>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('role.children.index') }}" class="group rounded-xl bg-sky-50 p-3 text-center transition hover:bg-sky-100">
                    <x-icon name="users-round" class="mx-auto h-5 w-5 text-sky-700" />
                    <span class="mt-2 block text-xs font-medium text-slate-700">Review Children</span>
                </a>
                <a href="{{ route('role.vaccination-records.index') }}" class="group rounded-xl bg-emerald-50 p-3 text-center transition hover:bg-emerald-100">
                    <x-icon name="syringe" class="mx-auto h-5 w-5 text-emerald-700" />
                    <span class="mt-2 block text-xs font-medium text-slate-700">Vaccination Records</span>
                </a>
                <a href="{{ route('role.my-vaccine-requests.index') }}" class="group rounded-xl bg-violet-50 p-3 text-center transition hover:bg-violet-100">
                    <x-icon name="clipboard-list" class="mx-auto h-5 w-5 text-violet-700" />
                    <span class="mt-2 block text-xs font-medium text-slate-700">Vaccine Requests</span>
                </a>
                <a href="{{ route('role.my-vaccination-sessions.index') }}" class="group rounded-xl bg-amber-50 p-3 text-center transition hover:bg-amber-100">
                    <x-icon name="calendar-check" class="mx-auto h-5 w-5 text-amber-700" />
                    <span class="mt-2 block text-xs font-medium text-slate-700">View Schedule</span>
                </a>
                <a href="{{ route('role.my-villages.index') }}" class="group rounded-xl bg-cyan-50 p-3 text-center transition hover:bg-cyan-100">
                    <x-icon name="map-pin" class="mx-auto h-5 w-5 text-cyan-700" />
                    <span class="mt-2 block text-xs font-medium text-slate-700">My Villages</span>
                </a>
                <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}" class="group rounded-xl bg-rose-50 p-3 text-center transition hover:bg-rose-100">
                    <x-icon name="user-round" class="mx-auto h-5 w-5 text-rose-700" />
                    <span class="mt-2 block text-xs font-medium text-slate-700">Profile Settings</span>
                </a>
            </div>
        </section>
    </div>

    <section id="children" class="surface-card overflow-hidden" aria-labelledby="children-heading">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h2 id="children-heading" class="text-base font-semibold text-slate-900">Children Due for Vaccination</h2>
            <p class="mt-1 text-xs text-slate-500">Upcoming and overdue doses in your assigned villages</p>
        </div>
        @if ($childrenNeedingVaccination->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[36rem] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th scope="col" class="px-5 py-3 font-medium sm:px-6">Child</th>
                            <th scope="col" class="px-5 py-3 font-medium">Vaccine</th>
                            <th scope="col" class="px-5 py-3 font-medium">Due date</th>
                            <th scope="col" class="px-5 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($childrenNeedingVaccination as $schedule)
                            <tr>
                                <td class="px-5 py-3 text-sm font-medium text-slate-800 sm:px-6">{{ $schedule->child?->full_name ?? 'Child unavailable' }}</td>
                                <td class="px-5 py-3 text-sm text-slate-600">{{ $schedule->vaccine?->vaccine_name ?? 'Vaccine unavailable' }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-sm text-slate-600">{{ $schedule->due_date?->format('M j, Y') }}</td>
                                <td class="px-5 py-3">
                                    @if ($schedule->due_date->lt(today()))
                                        <span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700">Overdue</span>
                                    @else
                                        <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">Due soon</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="px-6 py-10 text-center">
                <p class="text-sm font-medium text-slate-700">No due vaccinations found</p>
                <p class="mt-1 text-xs text-slate-500">Pending doses due in the next 30 days or overdue will appear here.</p>
            </div>
        @endif
    </section>

    <div class="grid gap-5 xl:grid-cols-2">
        <section id="vaccination-records" class="surface-card overflow-hidden" aria-labelledby="vaccination-records-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 id="vaccination-records-heading" class="text-base font-semibold text-slate-900">Recent Vaccination Records</h2>
                <p class="mt-1 text-xs text-slate-500">Doses recorded by you for children in your villages</p>
            </div>
            @if ($recentRecords->isNotEmpty())
                <ul class="divide-y divide-slate-100">
                    @foreach ($recentRecords as $record)
                        <li class="flex items-center justify-between gap-3 px-5 py-3 sm:px-6">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-800">{{ $record->child?->full_name ?? 'Child unavailable' }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $record->vaccine?->vaccine_name ?? 'Vaccine unavailable' }}{{ $record->dose_number ? ' · Dose '.$record->dose_number : '' }}</p>
                            </div>
                            <time class="shrink-0 text-xs text-slate-500">{{ $record->administered_at?->format('M j, Y') }}</time>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="px-6 py-10 text-center">
                    <p class="text-sm font-medium text-slate-700">No vaccination records yet</p>
                    <p class="mt-1 text-xs text-slate-500">Your recorded doses will appear here.</p>
                </div>
            @endif
        </section>

        <section id="vaccine-requests" class="surface-card overflow-hidden" aria-labelledby="vaccine-requests-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h2 id="vaccine-requests-heading" class="text-base font-semibold text-slate-900">My Vaccine Requests</h2>
                    <p class="mt-1 text-xs text-slate-500">Requests you submitted for your assigned villages</p>
                </div>
                <a href="{{ route('role.my-vaccine-requests.index') }}" class="text-xs font-semibold text-sky-700 hover:text-sky-900">View all requests</a>
            </div>
            @if ($vaccineRequests->isNotEmpty())
                <ul class="divide-y divide-slate-100">
                    @foreach ($vaccineRequests as $request)
                        <li class="flex items-center justify-between gap-3 px-5 py-3 sm:px-6">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-800">{{ $request->village?->name ?? 'Village unavailable' }}</p>
                                <p class="text-xs text-slate-500">Needed by {{ $request->needed_by_date?->format('M j, Y') ?? 'date not specified' }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ $request->status?->label ?? 'Status not set' }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="px-6 py-10 text-center">
                    <p class="text-sm font-medium text-slate-700">No vaccine requests found</p>
                    <p class="mt-1 text-xs text-slate-500">Your requests will appear here when available.</p>
                </div>
            @endif
        </section>
    </div>

    <footer class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400">
        <span>{{ config('app.name', 'CBIMS') }} · Health Worker Workspace</span>
        <span>Dashboard data is limited to your active village assignments.</span>
    </footer>
</section>
@endsection
