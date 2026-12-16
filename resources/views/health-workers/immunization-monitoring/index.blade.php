@extends('layouts.app')

@section('title', '')
@section('description', '')

@section('content')
<section class="space-y-5" aria-labelledby="immunization-schedules-heading">

    <header>
        <h2 id="immunization-schedules-heading" class="text-2xl font-semibold tracking-tight text-slate-900">Immunization Monitoring</h2>
        <p class="mt-1 text-sm text-slate-500">Manage individual children's vaccination schedules and follow-up activities.</p>
    </header>

    <aside class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-sky-100 bg-sky-50 px-4 py-3" aria-label="Assigned villages">
        <div class="flex min-w-0 items-start gap-3">
            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-sky-700 text-white"><x-icon name="map-pin" class="h-4 w-4" /></span>
            <div class="min-w-0">
                <h3 class="text-sm font-semibold text-slate-800">Assigned Villages</h3>
                @if ($villages->isNotEmpty())
                    <p class="mt-0.5 text-xs leading-5 text-slate-600">{{ $villages->pluck('name')->join(', ') }}</p>
                @else
                    <p class="mt-0.5 text-xs leading-5 text-slate-600">No active village assignments. Contact an administrator for help.</p>
                @endif
            </div>
        </div>
        <span class="ml-11 rounded-full bg-white px-3 py-1 text-xs font-semibold text-sky-800 sm:ml-0">Total assigned villages <strong class="ml-1">{{ $villages->count() }}</strong></span>
    </aside>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['key' => 'upcoming', 'label' => 'Upcoming', 'value' => $stats['upcoming'], 'caption' => 'Scheduled doses', 'icon' => 'clock', 'tone' => 'blue'],
            ['key' => 'due-overdue', 'label' => 'Overdue', 'value' => $stats['due_overdue'], 'caption' => 'Within the six-month window', 'icon' => 'triangle-alert', 'tone' => 'amber'],
            ['key' => 'completed', 'label' => 'Completed', 'value' => $stats['completed'], 'caption' => 'Doses recorded', 'icon' => 'check-circle', 'tone' => 'emerald'],
            ['key' => 'follow-up', 'label' => 'Follow-up', 'value' => $stats['follow_up'], 'caption' => 'Children to follow up', 'icon' => 'users-round', 'tone' => 'violet'],
        ] as $stat)
            <article data-metric="{{ \Illuminate\Support\Str::slug($stat['label']) }}" data-value="{{ $stat['value'] }}" class="surface-card flex items-center justify-between gap-3 p-4">
                <div>
                    <p class="text-xs font-medium text-slate-500">{{ $stat['label'] }}</p>
                    <p class="mt-1.5 text-2xl font-semibold tabular-nums text-slate-900">{{ number_format($stat['value']) }}</p>
                    <p class="mt-1 text-[10px] text-slate-500">{{ $stat['caption'] }}</p>
                </div>
                <span @class([
                    'flex h-9 w-9 shrink-0 items-center justify-center rounded-full',
                    'bg-blue-50 text-blue-700' => $stat['tone'] === 'blue',
                    'bg-amber-50 text-amber-700' => $stat['tone'] === 'amber',
                    'bg-emerald-50 text-emerald-700' => $stat['tone'] === 'emerald',
                    'bg-violet-50 text-violet-700' => $stat['tone'] === 'violet',
                ])><x-icon :name="$stat['icon']" class="h-4 w-4" /></span>
            </article>
        @endforeach
    </div>

    <nav class="surface-card flex gap-1 overflow-x-auto p-1.5" aria-label="Vaccination schedule groups">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('role.my-immunization-monitoring.index', array_merge(request()->except('page'), ['tab' => $key])) }}"
                @class([
                    'inline-flex shrink-0 items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium transition',
                    'bg-sky-50 text-sky-800' => $filters['tab'] === $key,
                    'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => $filters['tab'] !== $key,
                ])
                @if ($filters['tab'] === $key) aria-current="page" @endif>
                {{ $label }}
                @if ($key === 'defaulter-follow-up')
                    <span class="rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">{{ number_format($stats['follow_up']) }}</span>
                @else
                    <span class="text-[10px] opacity-70">{{ number_format($tabCounts[$key]) }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    <section class="surface-card p-4" aria-labelledby="schedule-filters-heading">
        <h3 id="schedule-filters-heading" class="mb-3 text-sm font-semibold text-slate-800">Search &amp; Filter Schedules</h3>
        <form method="GET" action="{{ route('role.my-immunization-monitoring.index') }}" class="grid gap-2 sm:grid-cols-2 xl:grid-cols-[minmax(12rem,1.3fr)_minmax(8rem,.9fr)_minmax(8rem,.9fr)_minmax(8rem,.9fr)_minmax(9rem,1fr)_minmax(9rem,1fr)_auto]">
            <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
            <label class="relative">
                <span class="sr-only">Search child ID or name</span>
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Search Child ID or Name" class="input-control !pl-9">
            </label>
            <label>
                <span class="sr-only">Filter by village</span>
                <select name="village_id" class="input-control">
                    <option value="">All Villages</option>
                    @foreach ($villages as $village)
                        <option value="{{ $village->id }}" @selected((string) $filters['village_id'] === (string) $village->id)>{{ $village->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="sr-only">Filter by vaccine</span>
                <select name="vaccine_id" class="input-control">
                    <option value="">All Vaccines</option>
                    @foreach ($vaccines as $vaccine)
                        <option value="{{ $vaccine->vaccine_id }}" @selected((string) $filters['vaccine_id'] === (string) $vaccine->vaccine_id)>{{ $vaccine->vaccine_name }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="sr-only">Filter by schedule status</span>
                <select name="status" class="input-control">
                    <option value="">All Status</option>
                    @foreach ($statuses as $key => $label)
                        <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="sr-only">Due date from</span>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="input-control" aria-label="Due date from">
            </label>
            <label>
                <span class="sr-only">Due date to</span>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="input-control" aria-label="Due date to">
            </label>
            <button type="submit" class="btn-primary justify-center">Search</button>
            <div class="flex flex-wrap items-center gap-3 sm:col-span-2 xl:col-span-7">
                <a href="{{ route('role.my-immunization-monitoring.index', ['tab' => $filters['tab']]) }}" class="text-xs font-medium text-slate-500 hover:text-slate-800">↻ Reset Filters</a>
                <a href="{{ route('role.my-immunization-monitoring.export', request()->only(['tab', 'search', 'village_id', 'vaccine_id', 'status', 'date_from', 'date_to'])) }}" class="ml-auto inline-flex items-center gap-1 text-xs font-semibold text-sky-700 hover:text-sky-900">
                    <x-icon name="download" class="h-3.5 w-3.5" /> Export
                </a>
            </div>
        </form>
    </section>

    <section class="surface-card overflow-hidden" aria-labelledby="schedule-list-heading">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-5">
            <h3 id="schedule-list-heading" class="text-sm font-semibold text-slate-900">Vaccination Schedule List</h3>
            <p class="mt-1 text-xs text-slate-500">View and manage vaccination due dates for children in your assigned villages.</p>
        </div>
        @if ($schedules->isNotEmpty())
            <div class="overflow-x-auto px-3 sm:px-4">
                <table class="w-full min-w-[1050px] text-left">
                    <thead>
                        <tr class="table-heading text-[9px] uppercase tracking-wide">
                            <th scope="col" class="px-2.5 py-3 font-semibold">Schedule ID</th>
                            <th scope="col" class="px-2.5 py-3 font-semibold">Child Name / ID</th>
                            <th scope="col" class="px-2.5 py-3 font-semibold">Village</th>
                            <th scope="col" class="px-2.5 py-3 font-semibold">Vaccine</th>
                            <th scope="col" class="px-2.5 py-3 font-semibold">Dose</th>
                            <th scope="col" class="px-2.5 py-3 font-semibold">Due Date</th>
                            <th scope="col" class="px-2.5 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-2.5 py-3 font-semibold">Last Record</th>
                            <th scope="col" class="px-2.5 py-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($schedules as $schedule)
                            @php
                                $statusLabel = $schedule->completed_at || $schedule->latestRecord || $schedule->status?->key === 'completed'
                                    ? 'Completed'
                                    : ($schedule->requires_manual_review
                                        ? 'Manual Review'
                                        : (! $schedule->due_date
                                            ? 'Scheduled'
                                            : match ($schedule->calculatedStatusKey(today())) {
                                                'upcoming' => 'Upcoming',
                                                'overdue' => 'Overdue',
                                                'skipped' => 'Skipped',
                                                default => 'Scheduled',
                                            }));
                                $statusKey = \Illuminate\Support\Str::slug($statusLabel);
                                $child = $schedule->child;
                                $villageName = $child?->guardian?->user?->userAddresses?->first()?->ward?->name
                                    ?? $child?->guardian?->ward?->name
                                    ?? '—';
                            @endphp
                            <tr class="transition-colors hover:bg-sky-50/50">
                                <td class="whitespace-nowrap px-2.5 py-3 text-[10px] font-medium text-slate-700">SCH-{{ str_pad((string) $schedule->schedule_id, 3, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-2.5 py-3">
                                    <p class="text-[11px] font-semibold text-slate-800">{{ $child?->full_name ?? 'Child unavailable' }}</p>
                                    <p class="mt-0.5 text-[9px] text-slate-400">CH-{{ str_pad((string) $child?->child_id, 3, '0', STR_PAD_LEFT) }}</p>
                                </td>
                                <td class="whitespace-nowrap px-2.5 py-3 text-[10px] text-slate-600">{{ $villageName }}</td>
                                <td class="whitespace-nowrap px-2.5 py-3 text-[10px] text-slate-600">{{ $schedule->vaccine?->vaccine_name ?? '—' }}</td>
                                <td class="whitespace-nowrap px-2.5 py-3 text-[10px] text-slate-600">Dose {{ $schedule->dose_number }}</td>
                                <td class="whitespace-nowrap px-2.5 py-3 text-[10px] text-slate-600">{{ $schedule->due_date?->format('d M Y') ?? 'Not set' }}</td>
                                <td class="px-2.5 py-3">
                                    <span @class([
                                        'inline-flex rounded-full px-2 py-1 text-[9px] font-semibold',
                                        'bg-blue-50 text-blue-700' => in_array($statusKey, ['upcoming', 'scheduled'], true),
                                        'bg-orange-50 text-orange-800' => $statusKey === 'overdue',
                                        'bg-emerald-50 text-emerald-700' => $statusKey === 'completed',
                                        'bg-violet-50 text-violet-700' => $statusKey === 'manual-review',
                                        'bg-slate-100 text-slate-700' => $statusKey === 'skipped',
                                    ])>{{ $statusLabel }}</span>
                                    @if ($schedule->requires_manual_review && $schedule->review_reason)
                                        <p class="mt-1 max-w-48 text-[9px] text-violet-700">{{ $schedule->review_reason }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-2.5 py-3 text-[10px] text-slate-500">{{ $schedule->latestRecord?->administered_at?->format('d M Y') ?? '—' }}</td>
                                <td class="whitespace-nowrap px-2.5 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        @if ($child)
                                            <a href="{{ route('role.children.records.show', ['child' => $child]) }}" class="text-[10px] font-semibold text-sky-700 hover:text-sky-900">View Details</a>
                                        @endif
                                        @if (! $schedule->completed_at)
                                            <a href="{{ route('role.my-immunization-monitoring.edit', ['schedule' => $schedule]) }}" class="text-[10px] font-medium text-slate-600 hover:text-sky-900">Edit</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-slate-100 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <p class="text-[10px] text-slate-500">Showing {{ $schedules->firstItem() }}–{{ $schedules->lastItem() }} of {{ number_format($schedules->total()) }} schedules</p>
                {{ $schedules->links() }}
            </div>
        @else
            <div class="px-6 py-12 text-center">
                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-sky-50 text-sky-700"><x-icon name="calendar-check" class="h-5 w-5" /></span>
                <h3 class="mt-3 text-sm font-semibold text-slate-900">No vaccination schedules found</h3>
                <p class="mt-1 text-sm text-slate-500">Schedules for children in your assigned villages will appear here.</p>
            </div>
        @endif
    </section>
</section>
@endsection
