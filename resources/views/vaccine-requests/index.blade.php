@extends('layouts.app')

@section('title', 'Vaccine Requests')
@section('description', 'Review and manage vaccine requests submitted by Health Workers.')

@section('content')
<section aria-labelledby="vaccine-requests-heading">
    <div class="mb-1 text-xs text-slate-400">
        <a href="{{ route('role.dashboard') }}" class="hover:text-sky-700">Dashboard</a>
        <span class="mx-1.5">/</span>
        <span class="text-sky-700">Vaccine Requests</span>
    </div>
    <div class="mb-5">
        <h2 id="vaccine-requests-heading" class="text-2xl font-semibold tracking-tight text-slate-900">Vaccine Requests</h2>
        <p class="mt-1 text-sm text-slate-500">Review and manage vaccine requests submitted by Health Workers.</p>
    </div>

    <div class="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Requests', 'value' => $stats['total'], 'icon' => 'clipboard-list', 'tone' => 'sky'],
            ['label' => 'Pending Review', 'value' => $stats['pending'], 'icon' => 'clock', 'tone' => 'amber'],
            ['label' => 'Approved Requests', 'value' => $stats['approved'], 'icon' => 'check', 'tone' => 'blue'],
            ['label' => 'Awaiting Receipt Confirmation', 'value' => $stats['awaiting_receipt'], 'icon' => 'arrow-left-right', 'tone' => 'orange'],
        ] as $stat)
            <article class="surface-card p-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500">{{ $stat['label'] }}</p>
                        <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ number_format($stat['value']) }}</p>
                    </div>
                    <span @class([
                        'flex h-9 w-9 items-center justify-center rounded-full',
                        'bg-sky-50 text-sky-700' => $stat['tone'] === 'sky',
                        'bg-amber-50 text-amber-700' => $stat['tone'] === 'amber',
                        'bg-blue-50 text-blue-700' => $stat['tone'] === 'blue',
                        'bg-orange-50 text-orange-700' => $stat['tone'] === 'orange',
                    ])>
                        <x-icon :name="$stat['icon']" class="h-4 w-4" />
                    </span>
                </div>
            </article>
        @endforeach
    </div>

    <section class="surface-card mb-4 p-4" aria-labelledby="request-status-heading">
        <h3 id="request-status-heading" class="mb-2 text-sm font-semibold text-slate-800">Request Status Overview</h3>
        <div class="flex flex-wrap gap-2">
            @foreach ($statusOptions as $key => $label)
                @php
                    $count = $statusCounts->get($key, 0);
                @endphp
                <a href="{{ route('role.vaccine-requests.index', array_merge(request()->query(), ['status' => $key])) }}" @class([
                    'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium transition',
                    'bg-amber-50 text-amber-700 hover:bg-amber-100' => $key === 'pending',
                    'bg-blue-50 text-blue-700 hover:bg-blue-100' => $key === 'approved',
                    'bg-indigo-50 text-indigo-700 hover:bg-indigo-100' => $key === 'partially_approved',
                    'bg-rose-50 text-rose-700 hover:bg-rose-100' => $key === 'rejected',
                    'bg-sky-50 text-sky-700 hover:bg-sky-100' => $key === 'shipped',
                    'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' => $key === 'received',
                    'bg-slate-100 text-slate-600 hover:bg-slate-200' => ! in_array($key, ['pending', 'approved', 'partially_approved', 'rejected', 'shipped', 'received'], true),
                    'ring-2 ring-slate-300' => $filters['status'] === $key,
                ])>
                    {{ $label }} ({{ number_format($count) }})
                </a>
            @endforeach
        </div>
    </section>

    <section class="surface-card overflow-hidden" aria-labelledby="all-requests-heading">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h3 id="all-requests-heading" class="text-base font-semibold text-slate-900">All Vaccine Requests</h3>
            <p class="mt-1 text-xs text-slate-500">View submitted requests and their current processing status.</p>
        </div>

        <form method="GET" action="{{ route('role.vaccine-requests.index') }}" class="grid gap-2 border-b border-slate-100 bg-slate-50/60 p-4 sm:grid-cols-2 xl:grid-cols-[minmax(12rem,1.4fr)_repeat(3,minmax(8rem,1fr))_minmax(8rem,.7fr)_auto_auto]">
            <label class="relative">
                <span class="sr-only">Search request ID or health worker</span>
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Search ID or Health Worker..." class="input-control !pl-9">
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
                <span class="sr-only">Filter by status</span>
                <select name="status" class="input-control">
                    <option value="">All Statuses</option>
                    @foreach ($statusOptions as $key => $label)
                        <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="sr-only">Filter by required date</span>
                <input type="date" name="needed_by" value="{{ $filters['needed_by'] }}" class="input-control" aria-label="Required date">
            </label>
            <button type="submit" class="btn-primary justify-center">Filter</button>
            <a href="{{ route('role.vaccine-requests.export', request()->only(['search', 'village_id', 'vaccine_id', 'status', 'needed_by'])) }}" class="btn-secondary justify-center">
                <x-icon name="download" class="h-4 w-4" /> Export
            </a>
        </form>

        @if ($requests->isNotEmpty())
            <div class="overflow-x-auto px-4 sm:px-5">
                <table class="w-full min-w-[850px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100 uppercase tracking-wide">
                            <th scope="col" class="px-3 py-3 font-semibold">Request ID</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Health Worker</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Village</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Vaccine</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Requested</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Required Date</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-3 py-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($requests as $vaccineRequest)
                            @php
                                $statusKey = strtolower($vaccineRequest->status?->key ?? 'unassigned');
                                $statusLabel = $vaccineRequest->status?->label ?: $vaccineRequest->status?->value ?: \Illuminate\Support\Str::headline($statusKey);
                            @endphp
                            <tr class="transition-colors hover:bg-sky-50/50">
                                <td class="whitespace-nowrap px-3 py-3.5 text-xs font-semibold text-sky-700">
                                    REQ-{{ str_pad((string) $vaccineRequest->request_id, 5, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="px-3 py-3.5 text-xs text-slate-600">{{ $vaccineRequest->requester?->name ?: '—' }}</td>
                                <td class="px-3 py-3.5 text-xs text-slate-600">{{ $vaccineRequest->village?->name ?: '—' }}</td>
                                <td class="px-3 py-3.5 text-xs text-slate-600">{{ $vaccineRequest->items->pluck('vaccine.vaccine_name')->filter()->join(', ') ?: '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-xs text-slate-600">{{ number_format($vaccineRequest->items->sum('requested_quantity')) }} doses</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-xs text-slate-600">{{ $vaccineRequest->needed_by_date?->format('d M Y') ?? '—' }}</td>
                                <td class="px-3 py-3.5">
                                    <span @class([
                                        'inline-flex rounded-full px-2.5 py-1 text-[11px] font-medium',
                                        'bg-amber-50 text-amber-700' => $statusKey === 'pending',
                                        'bg-blue-50 text-blue-700' => $statusKey === 'approved',
                                        'bg-indigo-50 text-indigo-700' => $statusKey === 'partially_approved',
                                        'bg-rose-50 text-rose-700' => $statusKey === 'rejected',
                                        'bg-sky-50 text-sky-700' => $statusKey === 'shipped',
                                        'bg-emerald-50 text-emerald-700' => $statusKey === 'received',
                                       'bg-slate-100 text-slate-600' => ! in_array($statusKey, ['pending', 'approved', 'partially_approved', 'rejected', 'shipped', 'received'], true),
                                    ])>{{ $statusLabel }}</span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right">
                                    <a href="{{ route('role.vaccine-requests.show', $vaccineRequest) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-sky-700 hover:text-sky-900">
                                        View <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p class="text-xs text-slate-500">Showing {{ $requests->firstItem() }}–{{ $requests->lastItem() }} of {{ number_format($requests->total()) }} requests</p>
                {{ $requests->links() }}
            </div>
        @else
            <div class="px-6 py-12 text-center">
                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-sky-50 text-sky-700"><x-icon name="clipboard-list" class="h-5 w-5" /></span>
                <h3 class="mt-3 text-sm font-semibold text-slate-900">No vaccine requests found</h3>
                <p class="mt-1 text-sm text-slate-500">Requests submitted by health workers will appear here. Try clearing or adjusting your filters.</p>
            </div>
        @endif
    </section>

    <aside class="mt-3 flex items-start gap-2 rounded-lg bg-sky-50 px-4 py-3 text-xs leading-5 text-sky-800">
        <x-icon name="info" class="mt-0.5 h-4 w-4 shrink-0" />
        <p><span class="font-semibold">Workflow information:</span> Approve requests before shipping. A request is completed only after the Health Worker confirms receipt.</p>
    </aside>
</section>
@endsection
