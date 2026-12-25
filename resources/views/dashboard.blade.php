@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
<section aria-labelledby="dashboard-overview-heading">
    <header class="relative isolate mb-6 overflow-hidden rounded-2xl bg-gradient-to-r from-sky-700 via-cyan-700 to-teal-500 px-5 py-6 text-white shadow-lg shadow-sky-900/10 sm:px-7">
        <div aria-hidden="true" class="pointer-events-none absolute -right-10 -top-20 -z-10 h-64 w-64 rounded-full border-[28px] border-white/5"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-36 right-1/4 -z-10 h-64 w-[32rem] rotate-[-8deg] rounded-[50%] border-[28px] border-white/5"></div>
        <div class="flex flex-wrap items-end justify-between gap-5">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-cyan-100">Child-Based Immunization</p>
                <h2 id="dashboard-overview-heading" class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">
                    Welcome, {{ auth()->user()->name ?: 'Administrator' }}
                </h2>
                <p class="mt-2 max-w-xl text-sm leading-6 text-sky-50">
                    Monitor children, vaccination coverage, health workers, and vaccine requests.
                </p>
            </div>
            <time datetime="{{ now()->toDateString() }}" class="rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-medium text-white backdrop-blur">
                {{ now()->format('l, j M Y') }}
            </time>
        </div>
    </header>

    @if (count($cbimsStats))
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($cbimsStats as $stat)
                <article @class([
                    'surface-card p-5',
                    'border-t-4 border-t-sky-500' => $stat['tone'] === 'sky',
                    'border-t-4 border-t-emerald-500' => $stat['tone'] === 'emerald',
                    'border-t-4 border-t-cyan-500' => $stat['tone'] === 'cyan',
                    'border-t-4 border-t-amber-500' => $stat['tone'] === 'amber',
                    'border-t-4 border-t-violet-500' => $stat['tone'] === 'violet',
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
                            'bg-cyan-50 text-cyan-700' => $stat['tone'] === 'cyan',
                            'bg-amber-50 text-amber-700' => $stat['tone'] === 'amber',
                            'bg-violet-50 text-violet-700' => $stat['tone'] === 'violet',
                        ])>
                            <x-icon :name="$stat['icon']" class="h-5 w-5" />
                        </span>
                    </div>
                    <p class="mt-3 text-xs leading-5 text-slate-500">{{ $stat['description'] }}</p>
                </article>
            @endforeach
        </div>
    @endif

    @if ($canManageUsers)
        <div class="mt-6">
            <section class="surface-card min-w-0 overflow-hidden" aria-labelledby="registrations-heading">
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h2 id="registrations-heading" class="text-base font-semibold text-slate-900">Recent registrations</h2>
                        <p class="mt-1 text-xs text-slate-500">Latest CBIMS accounts in the workspace</p>
                    </div>
                    <a href="{{ route('role.users.index') }}" class="inline-flex shrink-0 items-center gap-1 text-sm font-medium text-sky-700 hover:text-sky-800">
                        View users <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>
                @if ($recentUsers->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[34rem] text-left">
                            <thead>
                                <tr class="table-heading border-b border-slate-100">
                                    <th scope="col" class="px-5 py-3 font-medium sm:px-6">User</th>
                                    <th scope="col" class="px-5 py-3 font-medium">Status</th>
                                    <th scope="col" class="px-5 py-3 text-right font-medium sm:px-6">Registered</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($recentUsers as $user)
                                    <tr class="transition-colors hover:bg-sky-50/60">
                                        <td class="px-5 py-3.5 sm:px-6">
                                            <div class="flex items-center gap-3">
                                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-sky-100 text-xs font-semibold text-sky-700">
                                                    {{ strtoupper(substr($user->name ?: $user->email, 0, 1)) }}
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="truncate text-sm font-medium text-slate-800">{{ $user->name }}</p>
                                                    <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-5 py-3.5">
                                            @if ($user->email_verified_at)
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Verified
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Pending
                                                </span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-right text-sm text-slate-500 sm:px-6">
                                            {{ $user->created_at?->diffForHumans() }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-6 py-12 text-center">
                        <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-sky-50 text-sky-700"><x-icon name="users" class="h-5 w-5" /></span>
                        <h3 class="mt-3 text-sm font-semibold text-slate-900">No registrations yet</h3>
                        <p class="mt-1 text-sm text-slate-500">New accounts will appear here as they join.</p>
                    </div>
                @endif
            </section>
        </div>
    @endif

    @if ($canViewMonitoring)
        <section class="surface-card mt-6 overflow-hidden" aria-labelledby="recent-sessions-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Session Monitoring</p>
                <h2 id="recent-sessions-heading" class="mt-1 text-base font-semibold text-slate-900">Recent Sessions</h2>
                <p class="mt-1 text-xs text-slate-500">Latest vaccination sessions across CBIMS.</p>
            </div>
            @if ($recentSessions->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[52rem] text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100">
                                <th scope="col" class="px-5 py-3 font-medium sm:px-6">Session</th>
                                <th scope="col" class="px-5 py-3 font-medium">Village</th>
                                <th scope="col" class="px-5 py-3 font-medium">Date</th>
                                <th scope="col" class="px-5 py-3 text-right font-medium">Children</th>
                                <th scope="col" class="px-5 py-3 font-medium">Attendance</th>
                                <th scope="col" class="px-5 py-3 font-medium">Doses recorded</th>
                                <th scope="col" class="px-5 py-3 font-medium sm:px-6">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($recentSessions as $session)
                                @php
                                    $sessionStatusKey = strtolower($session->status?->key ?? '');
                                    $sessionStatus = $session->status?->label
                                        ?: $session->status?->value
                                        ?: ($session->status?->key ? \Illuminate\Support\Str::headline($session->status->key) : 'Status not set');
                                @endphp
                                <tr class="transition-colors hover:bg-sky-50/50">
                                    <td class="px-5 py-3.5 text-sm font-medium text-slate-800 sm:px-6">{{ $session->session_name ?: 'Vaccination Session #'.$session->session_id }}</td>
                                    <td class="px-5 py-3.5 text-sm text-slate-600">{{ $session->village?->name ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-sm text-slate-600">{{ $session->session_date?->format('d M Y') ?? '—' }}</td>
                                    <td class="px-5 py-3.5 text-right text-sm font-medium text-slate-700">{{ number_format($session->children_count) }}</td>
                                    <td class="px-5 py-3.5 text-sm text-slate-600">
                                        @if ($sessionStatusKey === 'completed')
                                            <span class="block text-emerald-700">{{ number_format($session->present_children_count) }} attended</span>
                                            <span class="block text-amber-700">{{ number_format($session->absent_children_count) }} not attended</span>
                                        @else
                                            <span class="text-slate-400">Available after completion</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-sm text-slate-600">
                                        @if ($sessionStatusKey === 'completed')
                                            {{ number_format($session->vaccination_records_count) }} doses
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-sm text-slate-600 sm:px-6">{{ $sessionStatus }}</td>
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
            <section class="surface-card overflow-hidden" aria-labelledby="follow-up-heading">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Follow-up Monitoring</p>
                    <h2 id="follow-up-heading" class="mt-1 text-base font-semibold text-slate-900">Follow-up Overview</h2>
                    <p class="mt-1 text-xs text-slate-500">Aggregate follow-up counts by due date.</p>
                </div>
                <div class="grid grid-cols-2 gap-3 p-5 sm:grid-cols-4 sm:px-6">
                    <div class="rounded-lg bg-rose-50 p-3">
                        <p class="text-xs font-medium text-rose-700">Overdue</p>
                        <p class="mt-1 text-2xl font-semibold text-rose-800">{{ number_format($followUpSummary->overdue ?? 0) }}</p>
                    </div>
                    <div class="rounded-lg bg-amber-50 p-3">
                        <p class="text-xs font-medium text-amber-700">Due Today</p>
                        <p class="mt-1 text-2xl font-semibold text-amber-800">{{ number_format($followUpSummary->due_today ?? 0) }}</p>
                    </div>
                    <div class="rounded-lg bg-sky-50 p-3">
                        <p class="text-xs font-medium text-sky-700">Next 7 Days</p>
                        <p class="mt-1 text-2xl font-semibold text-sky-800">{{ number_format($followUpSummary->due_next_7_days ?? 0) }}</p>
                    </div>
                    <div class="rounded-lg bg-slate-100 p-3">
                        <p class="text-xs font-medium text-slate-600">Later</p>
                        <p class="mt-1 text-2xl font-semibold text-slate-800">{{ number_format($followUpSummary->later ?? 0) }}</p>
                    </div>
                </div>
            </section>

            <section class="surface-card overflow-hidden" aria-labelledby="health-worker-activities-heading">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Health Worker Activities</p>
                    <h2 id="health-worker-activities-heading" class="mt-1 text-base font-semibold text-slate-900">Recent Vaccination Activity</h2>
                    <p class="mt-1 text-xs text-slate-500">Latest recorded activity and cumulative doses by worker.</p>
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
    @endif

    <footer class="mt-5 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400">
        <span>{{ config('app.name', 'CBIMS') }} - Immunization Administration</span>
        <span>Dashboard Overview</span>
    </footer>
</section>
@endsection
