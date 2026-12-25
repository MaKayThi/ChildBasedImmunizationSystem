@extends('layouts.app')

@section('title', '')
@section('description', '')

@section('content')
<section class="space-y-5" aria-labelledby="my-villages-heading">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 id="my-villages-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">My Villages</h2>
            <p class="mt-1 text-sm text-slate-500">Review village assignments, household counts, coverage, and upcoming sessions.</p>
        </div>
        <span class="inline-flex items-center gap-2 rounded-full bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-800">
            <x-icon name="map-pin" class="h-4 w-4" />
            Admin-assigned villages
        </span>
    </header>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Assigned Villages', 'value' => $stats['assigned_villages'], 'caption' => 'Active assignments', 'icon' => 'map-pin', 'tone' => 'sky'],
            ['label' => 'Total Children', 'value' => $stats['children'], 'caption' => 'Registered in assigned villages', 'icon' => 'users-round', 'tone' => 'emerald'],
            ['label' => 'Children Due', 'value' => $stats['due_children'], 'caption' => 'Due within the next 30 days', 'icon' => 'syringe', 'tone' => 'amber'],
            ['label' => 'Upcoming Sessions', 'value' => $stats['upcoming_sessions'], 'caption' => 'Scheduled in your villages', 'icon' => 'calendar-check', 'tone' => 'violet'],
        ] as $stat)
            <article data-metric="{{ \Illuminate\Support\Str::slug($stat['label']) }}" data-value="{{ $stat['value'] }}" @class([
                'surface-card border-t-4 p-4 sm:p-5',
                'border-t-sky-500' => $stat['tone'] === 'sky',
                'border-t-emerald-500' => $stat['tone'] === 'emerald',
                'border-t-amber-500' => $stat['tone'] === 'amber',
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
                        'bg-amber-50 text-amber-700' => $stat['tone'] === 'amber',
                        'bg-violet-50 text-violet-700' => $stat['tone'] === 'violet',
                    ])>
                        <x-icon :name="$stat['icon']" class="h-5 w-5" />
                    </span>
                </div>
            </article>
        @endforeach
    </div>

    <form method="GET" action="{{ route('role.my-villages.index') }}" class="surface-card grid gap-3 p-4 md:grid-cols-[minmax(14rem,1fr)_minmax(12rem,0.7fr)_auto]">
        <label class="relative min-w-0">
            <span class="sr-only">Search assigned villages</span>
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search village or township..." class="input-control !pl-9">
        </label>
        <label>
            <span class="sr-only">Filter by village</span>
            <select name="ward_id" class="input-control">
                <option value="">All Villages</option>
                @foreach ($assignedWards as $ward)
                    <option value="{{ $ward->id }}" @selected((string) ($filters['ward_id'] ?? '') === (string) $ward->id)>{{ $ward->name }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex flex-wrap gap-2">
            <button type="submit" class="btn-primary">
                <x-icon name="list" class="h-4 w-4" />
                Filter
            </button>
            <a href="{{ route('role.my-villages.index') }}" class="btn-secondary">Reset</a>
            <a href="{{ route('role.my-villages.export', request()->only(['search', 'ward_id'])) }}" class="btn-secondary">
                <x-icon name="download" class="h-4 w-4" />
                Export
            </a>
        </div>
    </form>

    <section class="surface-card overflow-hidden" aria-labelledby="assigned-villages-heading">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
            <div>
                <h3 id="assigned-villages-heading" class="text-base font-semibold text-slate-900">Assigned Villages</h3>
                <p class="mt-1 text-xs text-slate-500">Village data is limited to your current active assignments.</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">{{ number_format($villages->total()) }} {{ \Illuminate\Support\Str::plural('village', $villages->total()) }}</span>
        </div>

        @if ($villages->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[980px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100 uppercase tracking-wide">
                            <th scope="col" class="px-5 py-3.5 font-semibold sm:px-6">Village</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold"> Registered Households</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Children</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Up-to-date</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Children Due</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Next Session</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Status</th>
                            <th scope="col" class="px-5 py-3.5 text-right font-semibold sm:px-6">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($villages as $village)
                            <tr class="transition-colors hover:bg-sky-50/50">
                                <td class="px-5 py-4 sm:px-6">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700"><x-icon name="map-pin" class="h-4 w-4" /></span>
                                        <div>
                                            <p class="text-sm font-semibold text-slate-800">{{ $village->village_name }}</p>
                                            <p class="mt-0.5 text-xs text-slate-500">{{ $village->township_name ?: 'Township not recorded' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm font-medium tabular-nums text-slate-700">{{ number_format($village->households) }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm font-medium tabular-nums text-slate-700">{{ number_format($village->children_count) }}</td>
                                <td class="min-w-36 px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 w-20 overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full rounded-full bg-sky-500" style="width: {{ $village->up_to_date_percent }}%"></div>
                                        </div>
                                        <span class="text-xs font-semibold tabular-nums text-slate-700">{{ $village->up_to_date_percent }}%</span>
                                    </div>
                                    <p class="mt-1 text-[10px] text-slate-500">{{ number_format($village->up_to_date_children) }} / {{ number_format($village->eligible_children) }} with doses due</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm tabular-nums text-slate-600">{{ number_format($village->due_children) }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                    @if ($village->next_session_date)
                                        <span class="font-medium text-slate-700">{{ $village->next_session_name ?: 'Vaccination session' }}</span>
                                        <span class="mt-0.5 block text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($village->next_session_date)->format('j M Y') }}</span>
                                    @else
                                        Not scheduled
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Active</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right sm:px-6">
                                    <a href="{{ route('role.my-villages.show', ['ward' => $village->ward_id]) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-sky-700 hover:text-sky-900">
                                        View <x-icon name="arrow-right" class="h-4 w-4" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p class="text-xs text-slate-500">Showing {{ $villages->firstItem() }}–{{ $villages->lastItem() }} of {{ number_format($villages->total()) }} assigned villages</p>
                {{ $villages->links() }}
            </div>
        @else
            <div class="px-6 py-12 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-sky-700"><x-icon name="map-pin" class="h-6 w-6" /></span>
                <h3 class="mt-4 text-sm font-semibold text-slate-900">{{ $stats['assigned_villages'] ? 'No villages match these filters' : 'No villages assigned yet' }}</h3>
                <p class="mt-1 text-sm text-slate-500">{{ $stats['assigned_villages'] ? 'Try another village name or reset the filters.' : 'Contact an administrator to receive a village assignment.' }}</p>
            </div>
        @endif
    </section>

    <div class="grid gap-4 lg:grid-cols-2">
        <aside class="flex gap-3 rounded-2xl border border-sky-100 bg-sky-50 p-4 sm:p-5">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-sky-700"><x-icon name="info" class="h-5 w-5" /></span>
            <div>
                <h3 class="text-sm font-semibold text-sky-900">Assignment information</h3>
                <p class="mt-1 text-xs leading-5 text-sky-800">Village assignments are managed by your administrator. Contact them if your assigned villages need to be updated.</p>
            </div>
        </aside>
        <aside class="flex gap-3 rounded-2xl border border-amber-100 bg-amber-50 p-4 sm:p-5">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-amber-700"><x-icon name="calendar-check" class="h-5 w-5" /></span>
            <div>
                <h3 class="text-sm font-semibold text-amber-900">Session reminders</h3>
                <p class="mt-1 text-xs leading-5 text-amber-800">Upcoming session dates appear when they have been scheduled for one of your active villages.</p>
            </div>
        </aside>
    </div>
</section>
@endsection
