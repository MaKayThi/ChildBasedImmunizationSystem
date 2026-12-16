@extends('layouts.app')

@section('title', 'My Vaccine Stock')
@section('description', 'View vaccine stock balances and transaction history for your assigned villages.')

@section('content')
<section class="space-y-5" aria-labelledby="my-vaccine-stock-heading">
    <header>
        <h2 id="my-vaccine-stock-heading" class="text-2xl font-semibold tracking-tight text-slate-900">My Vaccine Stock</h2>
        <p class="mt-1 text-sm text-slate-500">Village stock received, administered, and currently available in your assigned villages.</p>
    </header>

    <section class="surface-card p-4" aria-label="Filter village stock">
        <form method="GET" action="{{ route('role.my-vaccine-stock.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <label>
                <span class="sr-only">Filter by assigned village</span>
                <select name="village_id" class="input-control">
                    <option value="">All Assigned Villages</option>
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
                <span class="sr-only">Transaction date from</span>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="input-control" aria-label="Transaction date from">
            </label>
            <label>
                <span class="sr-only">Transaction date to</span>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="input-control" aria-label="Transaction date to">
            </label>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary flex-1 justify-center">Filter</button>
                <a href="{{ route('role.my-vaccine-stock.index') }}" class="btn-secondary justify-center">Reset</a>
            </div>
        </form>
    </section>

    <section class="surface-card overflow-hidden" aria-labelledby="village-stock-heading">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-5">
            <h3 id="village-stock-heading" class="text-base font-semibold text-slate-900">Village Stock Balances</h3>
            <p class="mt-1 text-xs text-slate-500">Available balance excludes expired batches. Low-stock warnings use each batch’s configured minimum level.</p>
        </div>
        @if ($balances->isNotEmpty())
            <div class="overflow-x-auto px-3 sm:px-4">
                <table class="w-full min-w-[720px] text-left">
                    <thead>
                        <tr class="table-heading text-[10px] uppercase tracking-wide">
                            <th scope="col" class="px-3 py-3 font-semibold">Village</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Vaccine</th>
                            <th scope="col" class="px-3 py-3 text-right font-semibold">Total Received</th>
                            <th scope="col" class="px-3 py-3 text-right font-semibold">Total Administered</th>
                            <th scope="col" class="px-3 py-3 text-right font-semibold">Available Balance</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Stock Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($balances as $balance)
                            <tr>
                                <td class="px-3 py-3 text-xs text-slate-700">{{ $balance->village_name }}</td>
                                <td class="px-3 py-3 text-xs font-medium text-slate-800">{{ $balance->vaccine_name }}</td>
                                <td class="px-3 py-3 text-right text-xs tabular-nums text-slate-700">{{ number_format($balance->received_quantity) }}</td>
                                <td class="px-3 py-3 text-right text-xs tabular-nums text-slate-700">{{ number_format($balance->administered_quantity) }}</td>
                                <td class="px-3 py-3 text-right text-xs font-semibold tabular-nums text-slate-900">{{ number_format($balance->available_quantity) }}</td>
                                <td class="px-3 py-3">
                                    @if ($balance->low_stock)
                                        <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-semibold text-amber-800">Low stock</span>
                                    @else
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold text-emerald-700">In stock</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="px-6 py-10 text-center">
                <h3 class="text-sm font-semibold text-slate-900">No village stock received yet</h3>
                <p class="mt-1 text-xs text-slate-500">Stock appears here after you confirm receipt of a dispatched vaccine request.</p>
            </div>
        @endif
    </section>

    <section class="surface-card overflow-hidden" aria-labelledby="stock-history-heading">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-5">
            <h3 id="stock-history-heading" class="text-base font-semibold text-slate-900">Stock Transaction History</h3>
            <p class="mt-1 text-xs text-slate-500">Receipts and administered doses recorded in your assigned villages.</p>
        </div>
        @if ($transactions->isNotEmpty())
            <div class="overflow-x-auto px-3 sm:px-4">
                <table class="w-full min-w-[760px] text-left">
                    <thead>
                        <tr class="table-heading text-[10px] uppercase tracking-wide">
                            <th scope="col" class="px-3 py-3 font-semibold">Date</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Village</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Vaccine / Batch</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Transaction</th>
                            <th scope="col" class="px-3 py-3 text-right font-semibold">Quantity</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Recorded By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($transactions as $transaction)
                            <tr>
                                <td class="whitespace-nowrap px-3 py-3 text-xs text-slate-600">{{ $transaction->transaction_date?->format('d M Y, H:i') }}</td>
                                <td class="px-3 py-3 text-xs text-slate-700">{{ $transaction->village?->name ?? '—' }}</td>
                                <td class="px-3 py-3 text-xs text-slate-700">
                                    <span class="font-medium">{{ $transaction->batch?->vaccine?->vaccine_name ?? 'Vaccine' }}</span>
                                    <span class="mt-0.5 block text-[10px] text-slate-400">{{ $transaction->batch?->batch_number ?? 'Batch unavailable' }}</span>
                                </td>
                                <td class="px-3 py-3 text-xs text-slate-700">{{ $transaction->transactionType?->label ?? $transaction->transactionType?->value ?? 'Stock movement' }}</td>
                                <td @class([
                                    'px-3 py-3 text-right text-xs font-semibold tabular-nums',
                                    'text-emerald-700' => $transaction->quantity_change > 0,
                                    'text-rose-700' => $transaction->quantity_change < 0,
                                ])>{{ $transaction->quantity_change > 0 ? '+' : '' }}{{ number_format($transaction->quantity_change) }}</td>
                                <td class="px-3 py-3 text-xs text-slate-600">{{ $transaction->performer?->name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-4 py-3 sm:px-5">
                {{ $transactions->links() }}
            </div>
        @else
            <p class="px-6 py-8 text-center text-xs text-slate-500">No stock transactions match these filters.</p>
        @endif
    </section>
</section>
@endsection
