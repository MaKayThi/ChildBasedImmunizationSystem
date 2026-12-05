@extends('layouts.app')

@section('title', 'Health Worker Assignment')

@section('content')
<section aria-labelledby="health-workers-heading">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-sky-700">Administration / Workforce</p>
            <h2 id="health-workers-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Health Workers Management</h2>
            <p class="mt-1 text-sm text-slate-500">Manage health worker accounts and their village assignments.</p>
        </div>
        <a href="{{ route('role.health-workers.create') }}" class="btn-primary">
            <x-icon name="plus" class="h-4 w-4" />
            Assign Health Worker
        </a>
    </div>

    <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Health Workers', 'value' => $stats['total'], 'caption' => 'Registered worker accounts', 'icon' => 'users-round', 'tone' => 'sky'],
            ['label' => 'Active Workers', 'value' => $stats['active'], 'caption' => 'Currently active accounts', 'icon' => 'check', 'tone' => 'emerald'],
            ['label' => 'Inactive Workers', 'value' => $stats['inactive'], 'caption' => 'Inactive worker accounts', 'icon' => 'activity', 'tone' => 'rose'],
            ['label' => 'Assigned Villages', 'value' => $stats['assigned_villages'], 'caption' => 'Villages with an active assignment', 'icon' => 'map-pin', 'tone' => 'violet'],
        ] as $stat)
            <article @class([
                'surface-card border-t-4 p-4 sm:p-5',
                'border-t-sky-500' => $stat['tone'] === 'sky',
                'border-t-emerald-500' => $stat['tone'] === 'emerald',
                'border-t-rose-500' => $stat['tone'] === 'rose',
                'border-t-violet-500' => $stat['tone'] === 'violet',
            ])>
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                        <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">{{ number_format($stat['value']) }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $stat['caption'] }}</p>
                    </div>
                    <span @class([
                        'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl',
                        'bg-sky-50 text-sky-700' => $stat['tone'] === 'sky',
                        'bg-emerald-50 text-emerald-700' => $stat['tone'] === 'emerald',
                        'bg-rose-50 text-rose-700' => $stat['tone'] === 'rose',
                        'bg-violet-50 text-violet-700' => $stat['tone'] === 'violet',
                    ])>
                        <x-icon :name="$stat['icon']" class="h-5 w-5" />
                    </span>
                </div>
            </article>
        @endforeach
    </div>

    <section class="surface-card mb-4 p-4 sm:p-5" aria-label="Filter health workers">
        <form method="GET" action="{{ route('role.health-workers.index') }}" class="grid gap-3 md:grid-cols-[minmax(14rem,1fr)_minmax(12rem,0.8fr)_minmax(10rem,0.65fr)_auto]">
            <label class="relative min-w-0">
                <span class="sr-only">Search health workers</span>
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search name, Worker ID, or phone..." class="input-control !pl-9">
            </label>
            <label>
                <span class="sr-only">Filter by assigned village</span>
                <select name="ward_id" class="input-control">
                    <option value="">All Villages</option>
                    @foreach ($villages as $village)
                        <option value="{{ $village->id }}" @selected((string) ($filters['ward_id'] ?? '') === (string) $village->id)>
                            {{ $village->name }}{{ $village->township ? ' · '.$village->township->name : '' }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="sr-only">Filter by worker status</span>
                <select name="status" class="input-control">
                    <option value="">All Status</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
                </select>
            </label>
            <div class="flex flex-wrap gap-2">
                <button type="submit" class="btn-primary">Filter</button>
                <a href="{{ route('role.health-workers.index') }}" class="btn-secondary">Reset</a>
                <a href="{{ route('role.health-workers.export', request()->only(['search', 'ward_id', 'status'])) }}" class="btn-secondary">
                    <x-icon name="download" class="h-4 w-4" /> Export
                </a>
            </div>
        </form>
    </section>

    <section class="surface-card overflow-hidden" aria-labelledby="health-workers-list-heading">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h3 id="health-workers-list-heading" class="text-base font-semibold text-slate-900">Health Workers List</h3>
            <p class="mt-1 text-xs text-slate-500">View worker contact details, account status, and active village assignments.</p>
        </div>

        @if ($workers->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[880px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100 uppercase tracking-wide">
                            <th scope="col" class="px-5 py-3.5 font-semibold sm:px-6">Worker ID</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Name</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Phone</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Assigned Villages</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Status</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Joined Date</th>
                            <th scope="col" class="px-5 py-3.5 text-right font-semibold sm:px-6">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($workers as $worker)
                            @php($assigned = $worker->activeHealthWorkerAssignments)
                            <tr class="transition-colors hover:bg-sky-50/50">
                                <td class="whitespace-nowrap px-5 py-4 text-xs font-semibold text-slate-500 sm:px-6">
                                    HW-{{ str_pad((string) $worker->id, 6, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-sky-100 text-xs font-semibold text-sky-800">
                                            {{ strtoupper(substr($worker->name ?: $worker->email, 0, 2)) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-slate-800">{{ $worker->name }}</p>
                                            <p class="truncate text-xs text-slate-500">{{ $worker->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $worker->phone ?: '—' }}</td>
                                <td class="px-5 py-4">
                                    @if ($assigned->isNotEmpty())
                                        <div class="flex max-w-60 flex-wrap gap-1">
                                            @foreach ($assigned->take(2) as $assignment)
                                                <span class="rounded-md bg-sky-50 px-2 py-1 text-xs font-medium text-sky-800">
                                                    {{ $assignment->ward?->name ?? 'Village' }}
                                                </span>
                                            @endforeach
                                            @if ($assigned->count() > 2)
                                                <span class="rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-600">+{{ $assigned->count() - 2 }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-sm text-slate-400">No Assigned Village</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    @if ($worker->is_active)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Active</span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700"><span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>Inactive</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $worker->created_at?->format('j M Y') }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-right sm:px-6">
                                    <a href="{{ route('role.health-workers.show', $worker) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-sky-700 hover:text-sky-900">
                                        View Details <x-icon name="arrow-right" class="h-4 w-4" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p class="text-xs text-slate-500">Showing {{ $workers->firstItem() }}–{{ $workers->lastItem() }} of {{ number_format($workers->total()) }} health workers</p>
                {{ $workers->links() }}
            </div>
        @else
            <div class="px-6 py-12 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-sky-700"><x-icon name="users-round" class="h-6 w-6" /></span>
                <h3 class="mt-4 text-sm font-semibold text-slate-900">No health workers found</h3>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $healthWorkerRoleExists ? 'Try changing your filters or add a village assignment.' : 'Create a Health Worker role and assign it to staff accounts to see them here.' }}
                </p>
                @if ($healthWorkerRoleExists)
                    <a href="{{ route('role.health-workers.create') }}" class="btn-primary mt-4">Add Health Worker</a>
                @endif
            </div>
        @endif
    </section>

    <footer class="mt-5 text-xs text-slate-400">{{ config('app.name', 'CBIMS') }} · Child Immunization Management System</footer>
</section>
@endsection
