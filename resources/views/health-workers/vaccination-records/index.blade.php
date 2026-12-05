@extends('layouts.app')

@section('title', 'Vaccination Records')
@section('description', 'Manage and view actual vaccination records for your assigned villages.')

@section('content')
<section class="space-y-5" aria-labelledby="vaccination-records-title">
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 id="vaccination-records-title" class="text-2xl font-semibold tracking-tight text-slate-900">Vaccination Records</h2>
            <p class="mt-1 text-sm text-slate-500">Manage and view actual vaccination records for your assigned villages.</p>
        </div>
        <a href="{{ route('role.vaccination-records.create') }}" class="btn-primary">
            <x-icon name="plus" class="h-4 w-4" />
            Add Vaccination Record
        </a>
    </header>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Records', 'value' => $stats['total'], 'icon' => 'clipboard-list', 'tone' => 'sky'],
            ['label' => 'Completed Today', 'value' => $stats['today'], 'icon' => 'check-circle', 'tone' => 'emerald'],
            ['label' => 'This Month', 'value' => $stats['this_month'], 'icon' => 'calendar-check', 'tone' => 'sky'],
            ['label' => 'Assigned Villages', 'value' => $stats['villages'], 'icon' => 'house', 'tone' => 'sky'],
        ] as $stat)
            <article class="surface-card flex items-center justify-between gap-3 p-4 sm:p-5">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $stat['label'] }}</p>
                    <p class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">{{ number_format($stat['value']) }}</p>
                </div>
                <span @class([
                    'flex h-10 w-10 shrink-0 items-center justify-center rounded-full',
                    'bg-emerald-50 text-emerald-600' => $stat['tone'] === 'emerald',
                    'bg-sky-50 text-sky-700' => $stat['tone'] === 'sky',
                ])>
                    <x-icon :name="$stat['icon']" class="h-4 w-4" />
                </span>
            </article>
        @endforeach
    </div>

    <section class="surface-card overflow-hidden" aria-labelledby="record-search-heading">
        <div class="border-b border-slate-100 px-4 py-3 sm:px-5">
            <h3 id="record-search-heading" class="text-sm font-semibold text-slate-900">Search &amp; Filter Records</h3>
        </div>
        <form method="GET" action="{{ route('role.vaccination-records.index') }}" class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-4">
            <label>
                <span class="sr-only">Search child name or ID</span>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search Child Name or Child ID" class="input-control">
            </label>
            <label>
                <span class="sr-only">Filter by village</span>
                <select name="ward_id" class="input-control">
                    <option value="">All Villages</option>
                    @foreach ($assignedVillages as $village)
                        <option value="{{ $village->id }}" @selected((string) ($filters['ward_id'] ?? '') === (string) $village->id)>{{ $village->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="sr-only">Filter by vaccine</span>
                <select name="vaccine_id" class="input-control">
                    <option value="">All Vaccines</option>
                    @foreach ($vaccines as $vaccine)
                        <option value="{{ $vaccine->vaccine_id }}" @selected((string) ($filters['vaccine_id'] ?? '') === (string) $vaccine->vaccine_id)>{{ $vaccine->vaccine_name }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="sr-only">Filter by status</span>
                <select name="status" class="input-control">
                    <option value="">All Status</option>
                    <option value="verified" @selected(($filters['status'] ?? '') === 'verified')>Verified</option>
                    <option value="recorded" @selected(($filters['status'] ?? '') === 'recorded')>Recorded</option>
                </select>
            </label>
            <label>
                <span class="mb-1 block text-xs text-slate-500">Date From</span>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="input-control">
            </label>
            <label>
                <span class="mb-1 block text-xs text-slate-500">Date To</span>
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="input-control">
            </label>
            <div class="flex flex-wrap items-end gap-2">
                <button type="submit" class="btn-primary">Search</button>
                <a href="{{ route('role.vaccination-records.index') }}" class="btn-secondary">Reset</a>
            </div>
            <div class="flex items-end justify-start xl:justify-end">
                <a href="{{ route('role.vaccination-records.export', request()->query()) }}" class="btn-secondary">
                    <x-icon name="download" class="h-4 w-4" />
                    Export
                </a>
            </div>
        </form>
    </section>

    <section class="surface-card overflow-hidden" aria-labelledby="record-list-heading">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-5">
            <h3 id="record-list-heading" class="text-base font-semibold text-slate-900">Vaccination Records List</h3>
            <p class="mt-1 text-xs text-slate-500">Showing actual vaccination records from your assigned villages.</p>
        </div>
        @if ($records->isNotEmpty())
            <div class="overflow-x-auto px-4 sm:px-5">
                <table class="w-full min-w-[900px] text-left">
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
                            <tr class="hover:bg-sky-50/50">
                                <td class="whitespace-nowrap px-3 py-3 text-xs font-medium text-slate-600">CH-{{ str_pad((string) $record->child_id, 5, '0', STR_PAD_LEFT) }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-xs font-semibold text-slate-800">{{ $record->child?->full_name ?? 'Child unavailable' }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-xs text-slate-600">{{ $activeAddress?->ward?->name ?? $record->child?->guardian?->ward?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-xs text-slate-600">{{ $record->vaccine?->vaccine_name ?? '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-xs text-slate-600">{{ $record->dose_number ?? '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-xs text-slate-600">{{ $record->administered_at?->format('d M Y') ?? '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-xs text-slate-600">{{ $record->administeredBy?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-[10px] font-semibold',
                                        'bg-emerald-50 text-emerald-700' => $record->verified_by_user_id,
                                        'bg-sky-50 text-sky-700' => ! $record->verified_by_user_id,
                                    ])>{{ $record->verified_by_user_id ? 'Verified' : 'Completed' }}</span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-right">
                                    <a href="{{ route('role.children.records.show', ['child' => $record->child_id]) }}" class="text-xs font-semibold text-sky-700 hover:text-sky-900">View</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <p class="text-xs text-slate-500">Showing {{ $records->firstItem() }}–{{ $records->lastItem() }} of {{ number_format($records->total()) }} records</p>
                {{ $records->links() }}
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
