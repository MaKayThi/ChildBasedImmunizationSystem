@extends('layouts.app')

@section('title', '')
@section('description', '')

@section('content')
<!-- <section aria-labelledby="vaccine-inventory-heading"> -->
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 id="vaccine-inventory-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Vaccine Inventory</h2>
            <p class="mt-1 text-sm text-slate-500">Manage vaccine stock, batches, and expiry information.</p>
        </div>
        <a href="{{ route('role.vaccines.create') }}" class="btn-primary">
            <x-icon name="plus" class="h-4 w-4" />
            Add New Stock
        </a>
    </div>

    <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Available Doses', 'value' => $stats['available_doses'], 'caption' => 'In unexpired batches', 'icon' => 'syringe', 'color' => 'sky'],
            ['label' => 'Low Stock Batches', 'value' => $stats['low_stock'], 'caption' => 'Below their minimum stock levels', 'icon' => 'triangle-alert', 'color' => 'amber'],
            ['label' => 'Expiring Soon', 'value' => $stats['expiring_soon'], 'caption' => 'Within the next 90 days', 'icon' => 'calendar-check', 'color' => 'rose'],
            ['label' => 'Pending Stock Requests', 'value' => $stats['pending_requests'], 'caption' => 'Awaiting approval', 'icon' => 'clipboard-list', 'color' => 'emerald'],
        ] as $stat)
            <article class="surface-card p-4 sm:p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                        <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">{{ number_format($stat['value']) }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $stat['caption'] }}</p>
                    </div>
                    <span @class([
                        'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl',
                        'bg-sky-50 text-sky-700' => $stat['color'] === 'sky',
                        'bg-amber-50 text-amber-700' => $stat['color'] === 'amber',
                        'bg-rose-50 text-rose-700' => $stat['color'] === 'rose',
                        'bg-emerald-50 text-emerald-700' => $stat['color'] === 'emerald',
                    ])>
                        <x-icon :name="$stat['icon']" class="h-5 w-5" />
                    </span>
                </div>
            </article>
        @endforeach
    </div>

    <section id="inventory-list" class="surface-card overflow-hidden" aria-labelledby="stock-overview-heading">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
            <div>
                <h3 id="stock-overview-heading" class="text-base font-semibold text-slate-900">Vaccine Stock Overview</h3>
                <p class="mt-1 text-xs text-slate-500">Current stock by vaccine batch and expiry date</p>
            </div>
            <form method="GET" action="{{ route('role.vaccines.index') }}" class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
                <label>
                    <span class="sr-only">Filter vaccine batches</span>
                    <select name="status" class="input-control min-w-40" onchange="this.form.submit()">
                        <option value="">All batches</option>
                        <option value="low" @selected($filters['status'] === 'low')>Low stock</option>
                        <option value="expiring" @selected($filters['status'] === 'expiring')>Expiring soon</option>
                    </select>
                </label>
                <label class="relative min-w-0 sm:w-52">
                    <span class="sr-only">Search vaccine inventory</span>
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Search..." class="input-control !pl-9">
                </label>
                <button type="submit" class="btn-secondary">Search</button>
            </form>
        </div>

        @if ($batches->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[700px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100 uppercase tracking-wide">
                            <th scope="col" class="px-5 py-3.5 font-semibold sm:px-6">Vaccine</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Batch Number</th>
                            <th scope="col" class="px-5 py-3.5 text-right font-semibold">Available Doses</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Expiry Date</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold sm:px-6">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($batches as $batch)
                            @php
                                $expiryDate = \Illuminate\Support\Carbon::parse($batch->expiry_date);
                                $isExpired = $expiryDate->isBefore(today());
                                $isExpiring = ! $isExpired && $expiryDate->lte(today()->addDays(90));
                                $onHandDoses = max(0, (int) $batch->quantity_on_hand);
                                $availableDoses = $isExpired ? 0 : $onHandDoses;
                                $isOutOfStock = $availableDoses === 0;
                                $isLowStock = ! $isOutOfStock && $availableDoses <= (int) $batch->minimum_stock_level;
                                $status = $isOutOfStock ? 'Out of stock' : ($isExpiring ? 'Expiring Soon' : ($isLowStock ? 'Low Stock' : 'Available'));
                            @endphp
                            <tr class="transition-colors hover:bg-sky-50/50">
                                <td class="px-5 py-4 text-sm font-semibold text-slate-800 sm:px-6">{{ $batch->vaccine_name }}</td>
                                <td class="px-5 py-4 text-sm text-slate-500">{{ $batch->batch_number }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-semibold text-slate-700">
                                    <span>{{ number_format($availableDoses) }} doses</span>
                                    @if ($isExpired)
                                        <span class="block text-xs font-normal text-rose-700">
                                            Expired batch ({{ number_format($onHandDoses) }} on hand)
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-500">{{ $expiryDate->format('d M Y') }}</td>
                                <td class="px-5 py-4 sm:px-6">
                                    <span @class([
                                        'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium',
                                        'bg-emerald-50 text-emerald-700' => $status === 'Available',
                                        'bg-amber-50 text-amber-700' => $status === 'Low Stock',
                                        'bg-rose-50 text-rose-700' => in_array($status, ['Expiring Soon', 'Out of stock'], true),
                                    ])>
                                        <span @class([
                                            'h-1.5 w-1.5 rounded-full',
                                            'bg-emerald-500' => $status === 'Available',
                                            'bg-amber-500' => $status === 'Low Stock',
                                            'bg-rose-500' => in_array($status, ['Expiring Soon', 'Out of stock'], true),
                                        ])></span>
                                        {{ $status }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p class="text-xs text-slate-500">Showing {{ $batches->firstItem() }}–{{ $batches->lastItem() }} of {{ number_format($batches->total()) }} batches</p>
                {{ $batches->links() }}
            </div>
        @else
            <div class="px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-sky-700"><x-icon name="syringe" class="h-6 w-6" /></span>
                <h3 class="mt-4 text-sm font-semibold text-slate-900">No vaccine batches found</h3>
                <p class="mt-1 text-sm text-slate-500">Try another search or filter. Vaccine batch records will appear here when available.</p>
            </div>
        @endif
    </section>

    <div class="mt-4 grid gap-4 xl:grid-cols-2">
        <section class="surface-card p-5 sm:p-6" aria-labelledby="stock-by-vaccine-heading">
            <div class="mb-5">
                <h3 id="stock-by-vaccine-heading" class="text-base font-semibold text-slate-900">Stock by Vaccine</h3>
                <p class="mt-1 text-xs text-slate-500">Available doses in unexpired batches</p>
            </div>
            @if ($stockByVaccine->isNotEmpty())
                <div class="space-y-4">
                    @foreach ($stockByVaccine as $vaccineStock)
                        @php($barWidth = min(100, (int) round($vaccineStock->available_doses / $maxVaccineStock * 100)))
                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-3 text-xs">
                                <span class="truncate text-slate-600">{{ $vaccineStock->vaccine_name }}</span>
                                <span class="shrink-0 font-semibold text-slate-700">{{ number_format($vaccineStock->available_doses) }}</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-sky-600" style="width: {{ $barWidth }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-slate-500">No active vaccines are available.</p>
            @endif
        </section>

        <section class="surface-card p-5 sm:p-6" aria-labelledby="inventory-alerts-heading">
            <div class="mb-5">
                <h3 id="inventory-alerts-heading" class="text-base font-semibold text-slate-900">Inventory Alerts</h3>
                <p class="mt-1 text-xs text-slate-500">Batches that may need your attention</p>
            </div>
            <div class="space-y-3">
                @if ($lowStockAlert)
                    <div class="flex items-start gap-3 rounded-xl bg-amber-50 px-3.5 py-3">
                        <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700"><x-icon name="triangle-alert" class="h-4 w-4" /></span>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-800">Low stock: {{ $lowStockAlert->vaccine_name }} · {{ $lowStockAlert->batch_number }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ number_format($lowStockAlert->quantity_on_hand) }} doses remaining; alert level is {{ number_format($lowStockAlert->minimum_stock_level) }}.</p>
                        </div>
                    </div>
                @endif
                @if ($expiringAlert)
                    <div class="flex items-start gap-3 rounded-xl bg-rose-50 px-3.5 py-3">
                        <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-700"><x-icon name="calendar-check" class="h-4 w-4" /></span>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-800">Expiring soon: {{ $expiringAlert->vaccine_name }} · {{ $expiringAlert->batch_number }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">Expiry date: {{ \Illuminate\Support\Carbon::parse($expiringAlert->expiry_date)->format('d M Y') }}.</p>
                        </div>
                    </div>
                @endif
                @unless ($lowStockAlert || $expiringAlert)
                    <p class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">No stock alerts right now.</p>
                @endunless
            </div>
        </section>
    </div>

    <footer class="mt-5 text-xs text-slate-400">{{ config('app.name', 'CBIMS') }} · Child Immunization Management System</footer>
</section>
@endsection
