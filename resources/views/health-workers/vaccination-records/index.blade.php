@extends('layouts.app')

@section('title', 'Vaccination Records')
@section('description', '')

@section('content')
<section class="space-y-5" aria-labelledby="vaccination-records-title">
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 id="vaccination-records-title" class="text-2xl font-semibold tracking-tight text-slate-900">Vaccination Records</h2>
            <p class="mt-1 text-sm text-slate-500">Manage, track, and review vaccination records for children in your assigned villages.</p>
        </div>
    </header>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Records', 'value' => $stats['total'], 'icon' => 'clipboard-list', 'caption' => 'Across assigned villages', 'tone' => 'blue'],
            ['label' => 'Completed Today', 'value' => $stats['today'], 'icon' => 'check-circle', 'caption' => 'Doses recorded today', 'tone' => 'green'],
            ['label' => 'Records This Month', 'value' => $stats['this_month'], 'icon' => 'calendar-check', 'caption' => 'Current calendar month', 'tone' => 'purple'],
            ['label' => 'Assigned Villages', 'value' => $stats['villages'], 'icon' => 'house', 'caption' => 'Coverage monitored', 'tone' => 'teal'],
        ] as $stat)
            <article @class([
                'flex items-center justify-between gap-3 rounded-xl border p-4 shadow-sm sm:p-5',
                'border-blue-200 bg-gradient-to-br from-blue-50 to-white' => $stat['tone'] === 'blue',
                'border-emerald-200 bg-gradient-to-br from-emerald-50 to-white' => $stat['tone'] === 'green',
                'border-purple-200 bg-gradient-to-br from-purple-50 to-white' => $stat['tone'] === 'purple',
                'border-teal-200 bg-gradient-to-br from-teal-50 to-white' => $stat['tone'] === 'teal',
            ])>
                <div>
                    <p @class([
                        'text-2xl font-bold tabular-nums',
                        'text-blue-700' => $stat['tone'] === 'blue',
                        'text-emerald-700' => $stat['tone'] === 'green',
                        'text-purple-700' => $stat['tone'] === 'purple',
                        'text-teal-700' => $stat['tone'] === 'teal',
                    ])>{{ number_format($stat['value']) }}</p>
                    <p class="mt-1 text-sm font-medium text-slate-900">{{ $stat['label'] }}</p>
                    <p class="mt-2 text-[11px] text-slate-500">{{ $stat['caption'] }}</p>
                </div>
                <span @class([
                    'flex h-10 w-10 shrink-0 items-center justify-center rounded-lg',
                    'bg-blue-100 text-blue-700' => $stat['tone'] === 'blue',
                    'bg-emerald-100 text-emerald-700' => $stat['tone'] === 'green',
                    'bg-purple-100 text-purple-700' => $stat['tone'] === 'purple',
                    'bg-teal-100 text-teal-700' => $stat['tone'] === 'teal',
                ])>
                    <x-icon :name="$stat['icon']" class="h-4 w-4" />
                </span>
            </article>
        @endforeach
    </div>

    <section class="surface-card overflow-hidden" aria-labelledby="record-search-heading">
        <div class="flex items-center gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
            <x-icon name="search" class="h-4 w-4 text-slate-500" />
            <h3 id="record-search-heading" class="text-sm font-semibold text-slate-900">Search &amp; Filter Records</h3>
        </div>
        <form method="GET" action="{{ route('role.vaccination-records.index') }}" class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-[minmax(180px,1.8fr)_minmax(105px,1fr)_minmax(105px,1fr)_minmax(105px,1fr)_minmax(90px,.9fr)_minmax(90px,.9fr)_auto_auto]">
            <label class="min-w-0">
                <span class="mb-1 block text-[11px] font-medium text-slate-600">Search</span>
                <span class="relative block">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Child name or ID" class="input-control !pl-9">
                </span>
            </label>
            <label class="min-w-0">
                <span class="mb-1 block text-[11px] font-medium text-slate-600">Village Filter</span>
                <span class="relative block">
                    <x-icon name="map-pin" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <select name="ward_id" class="input-control !pl-9">
                        <option value="">All Villages</option>
                        @foreach ($assignedVillages as $village)
                            <option value="{{ $village->id }}" @selected((string) ($filters['ward_id'] ?? '') === (string) $village->id)>{{ $village->name }}</option>
                        @endforeach
                    </select>
                </span>
            </label>
            <label class="min-w-0">
                <span class="mb-1 block text-[11px] font-medium text-slate-600">Vaccine Filter</span>
                <span class="relative block">
                    <x-icon name="syringe" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <select name="vaccine_id" class="input-control !pl-9">
                        <option value="">All Vaccines</option>
                        @foreach ($vaccines as $vaccine)
                            <option value="{{ $vaccine->vaccine_id }}" @selected((string) ($filters['vaccine_id'] ?? '') === (string) $vaccine->vaccine_id)>{{ $vaccine->vaccine_name }}</option>
                        @endforeach
                    </select>
                </span>
            </label>
            <label class="min-w-0">
                <span class="mb-1 block text-[11px] font-medium text-slate-600">Verification Filter</span>
                <select name="status" class="input-control">
                    <option value="">All Verification States</option>
                    <option value="verified" @selected(($filters['status'] ?? '') === 'verified')>Verified</option>
                    <option value="recorded" @selected(($filters['status'] ?? '') === 'recorded')>Unverified</option>
                </select>
            </label>
            <label class="min-w-0">
                <span class="mb-1 block text-[11px] font-medium text-slate-600">Date From</span>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="input-control">
            </label>
            <label class="min-w-0">
                <span class="mb-1 block text-[11px] font-medium text-slate-600">Date To</span>
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="input-control">
            </label>
            <button type="submit" class="btn-primary self-end justify-center !px-3">
                <x-icon name="search" class="h-4 w-4" />
                Search
            </button>
            <a href="{{ route('role.vaccination-records.index') }}" class="btn-secondary self-end justify-center !px-3">
                <x-icon name="rotate-cw" class="h-4 w-4" />
                Reset
            </a>
        </form>
    </section>

    <section class="surface-card overflow-hidden" aria-labelledby="record-list-heading">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-5">
            <div class="flex flex-wrap items-center gap-2">
                <h3 id="record-list-heading" class="text-sm font-semibold text-slate-900">Vaccination Records List</h3>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-medium text-slate-600">
                    Showing {{ number_format($records->total()) }} {{ \Illuminate\Support\Str::plural('record', $records->total()) }} from your assigned villages
                </span>
            </div>
            <a href="{{ route('role.vaccination-records.export', request()->query()) }}" class="btn-secondary !px-3 !py-2 text-xs">
                <x-icon name="download" class="h-4 w-4" />
                Export
            </a>
        </div>
        @if ($records->isNotEmpty())
            <div class="overflow-x-auto px-4 sm:px-5">
                <table class="w-full min-w-[1000px] text-left">
                    <thead>
                        <tr class="table-heading text-[10px] uppercase tracking-wide">
                            <th scope="col" class="px-3 py-3 font-semibold">Child ID</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Child Name</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Village</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Vaccine</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Dose</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Date Given</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Health Worker</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-3 py-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($records as $record)
                            @php($activeAddress = $record->child?->guardian?->user?->userAddresses?->first())
                            @php($healthWorkerName = $record->administeredBy?->name ?: 'Health Worker')
                            <tr class="transition-colors hover:bg-sky-50/60">
                                <td class="whitespace-nowrap px-3 py-3 text-xs font-semibold text-slate-600">CH-{{ str_pad((string) $record->child_id, 5, '0', STR_PAD_LEFT) }}</td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-sky-100 text-[10px] font-semibold text-sky-800">
                                            {{ mb_strtoupper(mb_substr($record->child?->full_name ?? 'C', 0, 1)) }}
                                        </span>
                                        <span class="text-xs font-semibold text-slate-800">{{ $record->child?->full_name ?? 'Child unavailable' }}</span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-xs text-slate-600">{{ $activeAddress?->ward?->name ?? $record->child?->guardian?->ward?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    <span class="rounded-full border border-slate-200 bg-white px-2 py-1 text-[10px] font-medium text-slate-700">{{ $record->vaccine?->vaccine_name ?? '—' }}</span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-xs text-slate-600">Dose {{ $record->dose_number ?? '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-xs text-slate-600">{{ $record->administered_at?->format('d M Y') ?? '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[10px] font-semibold text-slate-600">
                                            {{ mb_strtoupper(mb_substr($healthWorkerName, 0, 1)) }}
                                        </span>
                                        <span class="text-xs text-slate-700">{{ $healthWorkerName }}</span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold text-emerald-700">
                                        <x-icon name="check" class="h-3 w-3" />
                                        Completed
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-right">
                                    <a href="{{ route('role.children.records.show', ['child' => $record->child_id]) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-sky-700 hover:text-sky-900">
                                        View Detail
                                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="grid gap-3 border-t border-slate-100 px-4 py-4 sm:grid-cols-[1fr_auto_1fr] sm:items-center sm:px-5">
                <p class="text-xs text-slate-500">Showing {{ $records->firstItem() }}–{{ $records->lastItem() }} of {{ number_format($records->total()) }} records</p>
                <div class="justify-self-start sm:justify-self-center">{{ $records->links() }}</div>
                <form method="GET" action="{{ route('role.vaccination-records.index') }}" class="flex items-center gap-2 justify-self-start sm:justify-self-end">
                    @foreach ($filters as $key => $value)
                        @if ($key !== 'per_page' && $value !== null && $value !== '')
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <label for="records-per-page" class="whitespace-nowrap text-xs text-slate-500">Rows per page</label>
                    <select id="records-per-page" name="per_page" class="input-control !h-9 !w-auto !py-1 text-xs" onchange="this.form.submit()">
                        @foreach ([10, 25, 50] as $pageSize)
                            <option value="{{ $pageSize }}" @selected((int) ($filters['per_page'] ?? 10) === $pageSize)>{{ $pageSize }} per page</option>
                        @endforeach
                    </select>
                </form>
            </div>
        @else
            <div class="px-6 py-12 text-center">
                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                    <x-icon name="syringe" class="h-5 w-5" />
                </span>
                <h3 class="mt-3 text-sm font-semibold text-slate-900">No vaccination records found</h3>
                <p class="mt-1 text-xs text-slate-500">Recorded doses for your assigned villages will appear here.</p>
            </div>
        @endif
    </section>
</section>
@endsection
