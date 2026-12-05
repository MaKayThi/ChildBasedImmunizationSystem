@extends('layouts.app')

@section('title', 'Vaccination Sessions')
@section('description', 'Manage and plan vaccination sessions for your assigned villages.')

@section('content')
<section class="space-y-5" aria-labelledby="vaccination-sessions-heading">
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 id="vaccination-sessions-heading" class="text-2xl font-semibold tracking-tight text-slate-900">Vaccination Sessions</h2>
            <p class="mt-1 text-sm text-slate-500">Manage and plan vaccination sessions for your assigned villages.</p>
        </div>
        <a href="{{ route('role.my-vaccination-sessions.create') }}" class="btn-primary">
            <x-icon name="plus" class="h-4 w-4" />
            Create Vaccination Session
        </a>
    </header>

    <aside class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-sky-100 bg-sky-50 px-4 py-3" aria-label="Assigned villages">
        <div class="flex min-w-0 items-start gap-3">
            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-sky-700 text-white"><x-icon name="info" class="h-4 w-4" /></span>
            <div class="min-w-0">
                <h3 class="text-sm font-semibold text-slate-800">Assigned Villages</h3>
                @if ($villages->isNotEmpty())
                    <p class="mt-0.5 text-xs leading-5 text-slate-600">{{ $villages->pluck('name')->join(', ') }}</p>
                @else
                    <p class="mt-0.5 text-xs leading-5 text-slate-600">No active village assignments. Contact an administrator for help.</p>
                @endif
            </div>
        </div>
        <span class="ml-11 rounded-full bg-sky-100 px-3 py-1 text-xs font-semibold text-sky-800 sm:ml-0">{{ $villages->count() }} {{ \Illuminate\Support\Str::plural('Village', $villages->count()) }}</span>
    </aside>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Upcoming Sessions', 'value' => $stats['upcoming'], 'caption' => 'Scheduled sessions', 'icon' => 'calendar-check', 'tone' => 'blue'],
            ['label' => 'Due Today', 'value' => $stats['today'], 'caption' => 'Sessions today', 'icon' => 'clock', 'tone' => 'amber'],
            ['label' => 'Completed Sessions', 'value' => $stats['completed'], 'caption' => 'Sessions completed', 'icon' => 'check-circle', 'tone' => 'emerald'],
            ['label' => 'Parents Informed', 'value' => $stats['parents_notified'], 'caption' => 'Notifications sent', 'icon' => 'users-round', 'tone' => 'blue'],
        ] as $stat)
            <article data-metric="{{ \Illuminate\Support\Str::slug($stat['label']) }}" data-value="{{ $stat['value'] }}" class="surface-card flex items-center justify-between gap-3 p-4 sm:p-5">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $stat['label'] }}</p>
                    <p class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">{{ number_format($stat['value']) }}</p>
                    <p class="mt-1 text-[10px] text-slate-500">{{ $stat['caption'] }}</p>
                </div>
                <span @class([
                    'flex h-9 w-9 shrink-0 items-center justify-center rounded-full',
                    'bg-blue-50 text-blue-700' => $stat['tone'] === 'blue',
                    'bg-amber-50 text-amber-700' => $stat['tone'] === 'amber',
                    'bg-emerald-50 text-emerald-700' => $stat['tone'] === 'emerald',
                ])><x-icon :name="$stat['icon']" class="h-4 w-4" /></span>
            </article>
        @endforeach
    </div>

    <section class="surface-card p-4" aria-label="Search and filter vaccination sessions">
        <form method="GET" action="{{ route('role.my-vaccination-sessions.index') }}" class="grid gap-2 sm:grid-cols-2 xl:grid-cols-[minmax(12rem,1.4fr)_minmax(9rem,.9fr)_minmax(9rem,.8fr)_minmax(9rem,.8fr)_minmax(9rem,.8fr)_auto_auto]">
            <label class="relative">
                <span class="sr-only">Search session ID or location</span>
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Search Session ID or Location..." class="input-control !pl-9">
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
                <span class="sr-only">Filter by status</span>
                <select name="status" class="input-control">
                    <option value="">All Status</option>
                    @foreach ($statuses as $key => $label)
                        <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="sr-only">Sessions from</span>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="input-control" aria-label="Date from">
            </label>
            <label>
                <span class="sr-only">Sessions to</span>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="input-control" aria-label="Date to">
            </label>
            <button type="submit" class="btn-primary">Search</button>
            <a href="{{ route('role.my-vaccination-sessions.export', request()->only(['search', 'village_id', 'status', 'date_from', 'date_to'])) }}" class="btn-secondary justify-center">
                <x-icon name="download" class="h-4 w-4" /> Export
            </a>
            <div class="flex gap-2 xl:col-span-7">
                <a href="{{ route('role.my-vaccination-sessions.index') }}" class="btn-secondary">Reset</a>
            </div>
        </form>
    </section>

    <section class="surface-card overflow-hidden" aria-labelledby="session-list-heading">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-5">
            <h3 id="session-list-heading" class="text-base font-semibold text-slate-900">Vaccination Session List</h3>
            <p class="mt-1 text-xs text-slate-500">View and manage planned and completed sessions in your assigned villages.</p>
        </div>
        @if ($sessions->isNotEmpty())
            <div class="overflow-x-auto px-4 sm:px-5">
                <table class="w-full min-w-[1050px] text-left">
                    <thead>
                        <tr class="table-heading text-[10px] uppercase tracking-wide">
                            <th scope="col" class="px-3 py-3 font-semibold">Session ID</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Village</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Date &amp; Time</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Location</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Vaccine Types</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Eligible</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Parents Notified</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-3 py-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($sessions as $session)
                            @php
                                $statusKey = strtolower($session->status?->key ?? 'planned');
                                $statusLabel = $session->status?->label ?: $session->status?->value ?: \Illuminate\Support\Str::headline($statusKey);
                                $canEdit = (int) $session->created_by_user_id === (int) auth()->id() && $statusKey !== 'completed';
                            @endphp
                            <tr class="transition-colors hover:bg-sky-50/50">
                                <td class="whitespace-nowrap px-3 py-3 text-xs font-semibold text-slate-800">SES-{{ str_pad((string) $session->session_id, 3, '0', STR_PAD_LEFT) }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-xs text-slate-600">{{ $session->village?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-xs text-slate-600">
                                    <time datetime="{{ $session->session_date?->toDateString() }}">{{ $session->session_date?->format('d M Y') ?? '—' }}</time>
                                    <span class="mt-1 block text-[10px] text-slate-400">
                                        {{ $session->start_time ? substr($session->start_time, 0, 5) : 'Time not set' }}{{ $session->end_time ? ' – '.substr($session->end_time, 0, 5) : '' }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-xs text-slate-600">{{ $session->location ?: '—' }}</td>
                                <td class="px-3 py-3 text-xs text-slate-600">
                                    {{ $session->vaccines->pluck('vaccine.vaccine_name')->filter()->join(', ') ?: '—' }}
                                    <span class="mt-1 block text-[10px] text-slate-400">{{ $session->vaccines->count() }} {{ \Illuminate\Support\Str::plural('vaccine type', $session->vaccines->count()) }}</span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-xs text-slate-600">{{ number_format($session->children_count) }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-xs font-medium text-emerald-700">{{ number_format($session->parents_notified_count) }} / {{ number_format($session->children_count) }}</td>
                                <td class="px-3 py-3">
                                    <span @class([
                                        'inline-flex rounded-full px-2.5 py-1 text-[10px] font-semibold',
                                        'bg-blue-50 text-blue-700' => $statusKey === 'planned',
                                        'bg-emerald-50 text-emerald-700' => $statusKey === 'completed',
                                        'bg-slate-100 text-slate-600' => ! in_array($statusKey, ['planned', 'completed'], true),
                                    ])>{{ $statusLabel }}</span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-right">
                                    <div class="inline-flex items-center gap-3">
                                        <a href="{{ route('role.my-vaccination-sessions.show', ['session' => $session]) }}" class="text-xs font-semibold text-sky-700 hover:text-sky-900">View</a>
                                        @if ($canEdit)
                                            <a href="{{ route('role.my-vaccination-sessions.edit', ['session' => $session]) }}" class="text-xs font-semibold text-slate-600 hover:text-sky-900">Edit</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <p class="text-xs text-slate-500">Showing {{ $sessions->firstItem() }}–{{ $sessions->lastItem() }} of {{ number_format($sessions->total()) }} sessions</p>
                {{ $sessions->links() }}
            </div>
        @else
            <div class="px-6 py-12 text-center">
                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-sky-50 text-sky-700"><x-icon name="calendar-check" class="h-5 w-5" /></span>
                <h3 class="mt-3 text-sm font-semibold text-slate-900">No vaccination sessions found</h3>
                <p class="mt-1 text-sm text-slate-500">Sessions in your assigned villages will appear here.</p>
                <a href="{{ route('role.my-vaccination-sessions.create') }}" class="btn-primary mt-4">Create a Session</a>
            </div>
        @endif
    </section>
</section>
@endsection
