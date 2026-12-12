@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
<section aria-labelledby="dashboard-overview-heading">
    <div class="mb-6 overflow-hidden rounded-2xl bg-gradient-to-r from-sky-700 via-sky-600 to-cyan-500 px-5 py-6 text-white shadow-lg shadow-sky-900/10 sm:px-7">
        <div class="flex flex-wrap items-end justify-between gap-5">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-sky-100">Child-Based Immunization</p>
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
    </div>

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

    <!-- @if (count($stats))
        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($stats as $stat)
                <article class="surface-card p-5">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                            <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ number_format($stat['value']) }}</p>
                        </div>
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                            <x-icon :name="$stat['icon']" class="h-5 w-5" />
                        </span>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">{{ $stat['description'] }}</p>
                </article>
            @endforeach
        </div>
    @endif -->

    <div class="mt-6 grid gap-4 xl:grid-cols-[minmax(0,1.55fr)_minmax(18rem,0.8fr)]">
        @if ($canManageUsers)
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
        @endif

        <section class="surface-card" aria-labelledby="immunization-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 id="immunization-heading" class="text-base font-semibold text-slate-900">Immunization monitoring</h2>
                <p class="mt-1 text-xs text-slate-500">Operational overview of CBIMS coverage</p>
            </div>
            <div class="p-5 sm:p-6">
                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-sky-50 text-sky-700"><x-icon name="calendar-check" class="h-4 w-4" /></span>
                            <div><p class="text-sm font-medium text-slate-800">Completed doses</p><p class="text-xs text-slate-500">Recorded vaccinations</p></div>
                        </div>
                        <span class="text-sm font-semibold text-slate-700">{{ number_format($immunizationSummary['completed_doses']) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-700"><x-icon name="clipboard-list" class="h-4 w-4" /></span>
                            <div><p class="text-sm font-medium text-slate-800">Vaccine requests</p><p class="text-xs text-slate-500">Stock requests awaiting action</p></div>
                        </div>
                        <span class="text-sm font-semibold text-slate-700">{{ number_format($immunizationSummary['vaccine_requests']) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700"><x-icon name="heart" class="h-4 w-4" /></span>
                            <div><p class="text-sm font-medium text-slate-800">Registered children</p><p class="text-xs text-slate-500">Active CBIMS records</p></div>
                        </div>
                        <span class="text-sm font-semibold text-slate-700">{{ number_format($immunizationSummary['registered_children']) }}</span>
                    </div>
                </div>
            </div>
        </section>
    </div>

    @if ($accountStatus)
        <section class="surface-card mt-4 p-5 sm:p-6" aria-labelledby="account-status-heading">
            <div class="mb-4">
                <h2 id="account-status-heading" class="text-base font-semibold text-slate-900">Account status overview</h2>
                <p class="mt-1 text-xs text-slate-500">Email verification across registered workspace accounts</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl bg-emerald-50 p-4"><p class="text-sm font-medium text-emerald-800">Verified accounts</p><p class="mt-2 text-2xl font-semibold text-emerald-700">{{ number_format($accountStatus['verified']) }}</p></div>
                <div class="rounded-xl bg-amber-50 p-4"><p class="text-sm font-medium text-amber-900">Pending verification</p><p class="mt-2 text-2xl font-semibold text-amber-700">{{ number_format($accountStatus['pending']) }}</p></div>
            </div>
        </section>
    @endif

    <div class="mt-4 grid gap-4 xl:grid-cols-2">
        <section class="surface-card" aria-labelledby="activity-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 id="activity-heading" class="text-base font-semibold text-slate-900">Administrative activity</h2>
                <p class="mt-1 text-xs text-slate-500">Recent changes across your workspace</p>
            </div>
            <div class="px-6 py-8 text-center">
                <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-sky-50 text-sky-700"><x-icon name="activity" class="h-5 w-5" /></span>
                <h3 class="mt-3 text-sm font-medium text-slate-800">Activity tracking is not enabled</h3>
                <p class="mx-auto mt-1.5 max-w-xs text-sm leading-6 text-slate-500">Administrative activity will appear here when activity tracking is enabled.</p>
            </div>
        </section>

        @if (auth()->user()->can('manage users') || auth()->user()->can('manage roles') || auth()->user()->can('manage permissions'))
            <section class="surface-card p-5 sm:p-6" aria-labelledby="quick-actions-heading">
                <div class="mb-4">
                    <h2 id="quick-actions-heading" class="text-base font-semibold text-slate-900">Quick actions</h2>
                    <p class="mt-1 text-xs text-slate-500">Shortcuts to your administration tools</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @can('viewAny', \App\Models\User::class)
                        <a href="{{ route('role.users.index') }}" class="btn-primary">Manage users</a>
                    @endcan
                    @can('viewAny', \App\Models\Role::class)
                        <a href="{{ route('role.roles.index') }}" class="btn-secondary">Manage roles</a>
                    @endcan
                    @can('viewAny', \App\Models\Permission::class)
                        <a href="{{ route('role.permissions.index') }}" class="btn-secondary">Manage permissions</a>
                    @endcan
                    @can('manage master data')
                        <a href="{{ route('role.villages.index') }}" class="btn-secondary">Manage villages</a>
                    @endcan
                </div>
            </section>
        @endif
    </div>

    <footer class="mt-5 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400">
        <span>{{ config('app.name', 'CBIMS') }} - Immunization Administration</span>
        <span>Dashboard Overview</span>
    </footer>
</section>
@endsection
