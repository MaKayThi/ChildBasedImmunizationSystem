@extends('layouts.app')

@section('title', 'Vaccine Requests')
@section('description', 'Track submitted vaccine requests and their approval status.')

@section('content')
<section class="space-y-5" aria-labelledby="my-vaccine-requests-heading">
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 id="my-vaccine-requests-heading" class="text-2xl font-semibold tracking-tight text-slate-900">My Vaccine Requests</h2>
            <p class="mt-1 text-sm text-slate-500">Track submitted vaccine requests and their approval status.</p>
        </div>
        <a href="{{ route('role.my-vaccine-requests.create') }}" class="btn-primary">
            <x-icon name="plus" class="h-4 w-4" />
            New Vaccine Request
        </a>
    </header>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ([
            ['label' => 'Total Requests', 'value' => $stats['total'], 'caption' => 'All submitted requests', 'tone' => 'slate', 'icon' => 'clipboard-list'],
            ['label' => 'Pending Requests', 'value' => $stats['pending'], 'caption' => 'Waiting for admin review', 'tone' => 'amber', 'icon' => 'clock'],
            ['label' => 'Processing Requests', 'value' => $stats['processing'], 'caption' => 'Approved or shipped', 'tone' => 'blue', 'icon' => 'activity'],
            ['label' => 'Received Requests', 'value' => $stats['received'], 'caption' => 'Vaccine received', 'tone' => 'emerald', 'icon' => 'check-circle'],
            ['label' => 'Rejected Requests', 'value' => $stats['rejected'], 'caption' => 'Request rejected', 'tone' => 'rose', 'icon' => 'x'],
        ] as $stat)
            <article class="surface-card p-4">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-slate-500">{{ $stat['label'] }}</p>
                        <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ str_pad((string) $stat['value'], 2, '0', STR_PAD_LEFT) }}</p>
                        <p @class([
                            'mt-1 truncate text-[10px]',
                            'text-slate-500' => $stat['tone'] === 'slate',
                            'text-amber-600' => $stat['tone'] === 'amber',
                            'text-blue-600' => $stat['tone'] === 'blue',
                            'text-emerald-600' => $stat['tone'] === 'emerald',
                            'text-rose-600' => $stat['tone'] === 'rose',
                        ])>{{ $stat['caption'] }}</p>
                    </div>
                    <span @class([
                        'flex h-8 w-8 shrink-0 items-center justify-center rounded-full',
                        'bg-slate-100 text-slate-600' => $stat['tone'] === 'slate',
                        'bg-amber-50 text-amber-700' => $stat['tone'] === 'amber',
                        'bg-blue-50 text-blue-700' => $stat['tone'] === 'blue',
                        'bg-emerald-50 text-emerald-700' => $stat['tone'] === 'emerald',
                        'bg-rose-50 text-rose-700' => $stat['tone'] === 'rose',
                    ])>
                        <x-icon :name="$stat['icon']" class="h-4 w-4" />
                    </span>
                </div>
            </article>
        @endforeach
    </div>

    <section class="surface-card p-4" aria-label="Filter vaccine requests">
        <form method="GET" action="{{ route('role.my-vaccine-requests.index') }}" class="grid gap-2 sm:grid-cols-2 xl:grid-cols-[minmax(12rem,1.5fr)_minmax(9rem,.9fr)_minmax(9rem,.8fr)_minmax(9rem,.8fr)_minmax(9rem,.8fr)_auto]">
            <label class="relative">
                <span class="sr-only">Search request ID or vaccine</span>
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Search Request ID or Vaccine..." class="input-control !pl-9">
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
                    @foreach ($statusOptions as $key => $label)
                        <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="sr-only">Submitted from</span>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="input-control" aria-label="Date from">
            </label>
            <label>
                <span class="sr-only">Submitted to</span>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="input-control" aria-label="Date to">
            </label>
            <a href="{{ route('role.my-vaccine-requests.export', request()->only(['search', 'village_id', 'status', 'date_from', 'date_to'])) }}" class="btn-secondary justify-center">
                <x-icon name="download" class="h-4 w-4" />
                Export
            </a>
            <div class="flex gap-2 xl:col-span-6">
                <button type="submit" class="btn-primary">Search</button>
                <a href="{{ route('role.my-vaccine-requests.index') }}" class="btn-secondary">Reset</a>
            </div>
        </form>
    </section>

    <section class="surface-card overflow-hidden" aria-labelledby="request-history-heading">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-5">
            <h3 id="request-history-heading" class="text-base font-semibold text-slate-900">Request History</h3>
            <p class="mt-1 text-xs text-slate-500">Vaccine requests submitted to Admin.</p>
        </div>
        @if ($requests->isNotEmpty())
            <div class="overflow-x-auto px-4 sm:px-5">
                <table class="w-full min-w-[900px] text-left">
                    <thead>
                        <tr class="table-heading text-[10px] uppercase tracking-wide">
                            <th scope="col" class="px-3 py-3 font-semibold">Request ID</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Date</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Village</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Vaccine Types</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Requested Qty</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Approved Qty</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-3 py-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($requests as $vaccineRequest)
                            @php
                                $statusKey = strtolower($vaccineRequest->status?->key ?? 'pending');
                                $statusLabel = $vaccineRequest->status?->label ?: $vaccineRequest->status?->value ?: \Illuminate\Support\Str::headline($statusKey);
                                $approvedQuantities = $vaccineRequest->items
                                    ->map(fn ($item) => $item->approved_quantity === null ? '—' : number_format($item->approved_quantity))
                                    ->join(', ');
                            @endphp
                            <tr class="transition-colors hover:bg-sky-50/50">
                                <td class="whitespace-nowrap px-3 py-3.5 text-xs font-semibold text-slate-800">REQ-{{ str_pad((string) $vaccineRequest->request_id, 3, '0', STR_PAD_LEFT) }}</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-xs text-slate-600">{{ $vaccineRequest->created_at?->format('d M Y') ?? '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-xs text-slate-600">{{ $vaccineRequest->village?->name ?? '—' }}</td>
                                <td class="px-3 py-3.5 text-xs text-slate-600">
                                    <span>{{ $vaccineRequest->items->pluck('vaccine.vaccine_name')->filter()->join(', ') ?: '—' }}</span>
                                    <span class="mt-1 block text-[10px] text-slate-400">{{ $vaccineRequest->items->count() }} {{ \Illuminate\Support\Str::plural('vaccine type', $vaccineRequest->items->count()) }}</span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-xs text-slate-600">{{ $vaccineRequest->items->pluck('requested_quantity')->map(fn ($quantity) => number_format($quantity))->join(', ') }} doses</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-xs text-slate-600">{{ $approvedQuantities === '' || $vaccineRequest->items->every(fn ($item) => $item->approved_quantity === null) ? '—' : $approvedQuantities }}</td>
                                <td class="px-3 py-3.5">
                                    <span @class([
                                        'inline-flex rounded-full px-2.5 py-1 text-[10px] font-semibold',
                                        'bg-amber-50 text-amber-700' => $statusKey === 'pending',
                                        'bg-blue-50 text-blue-700' => $statusKey === 'approved',
                                        'bg-sky-50 text-sky-700' => $statusKey === 'shipped',
                                        'bg-emerald-50 text-emerald-700' => $statusKey === 'received',
                                        'bg-rose-50 text-rose-700' => $statusKey === 'rejected',
                                        'bg-slate-100 text-slate-600' => ! in_array($statusKey, ['pending', 'approved', 'shipped', 'received', 'rejected'], true),
                                    ])>{{ $statusLabel }}</span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right">
                                    <a href="{{ route('role.my-vaccine-requests.show', ['vaccineRequest' => $vaccineRequest]) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-sky-700 hover:text-sky-900">
                                        View Details <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <p class="text-xs text-slate-500">Showing {{ $requests->firstItem() }}–{{ $requests->lastItem() }} of {{ number_format($requests->total()) }} requests</p>
                {{ $requests->links() }}
            </div>
        @else
            <div class="px-6 py-12 text-center">
                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-sky-50 text-sky-700">
                    <x-icon name="clipboard-list" class="h-5 w-5" />
                </span>
                <h3 class="mt-3 text-sm font-semibold text-slate-900">No vaccine requests found</h3>
                <p class="mt-1 text-sm text-slate-500">Your submitted requests will appear here. Try adjusting your filters.</p>
                <a href="{{ route('role.my-vaccine-requests.create') }}" class="btn-primary mt-4">Create a Request</a>
            </div>
        @endif
    </section>
</section>
@endsection
