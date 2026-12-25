@extends('layouts.app')

@section('title', 'Vaccine Request Details')
@section('description', 'Review the vaccines and quantities in your request.')

@section('content')
@php
    $statusKey = strtolower($vaccineRequest->status?->key ?? 'pending');
    $statusLabel = $vaccineRequest->status?->label ?: $vaccineRequest->status?->value ?: \Illuminate\Support\Str::headline($statusKey);
@endphp
<section class="mx-auto max-w-4xl space-y-5" aria-labelledby="request-detail-heading">
    <a href="{{ route('role.my-vaccine-requests.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-sky-700 hover:text-sky-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> Back to Vaccine Requests
    </a>

    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Request REQ-{{ str_pad((string) $vaccineRequest->request_id, 3, '0', STR_PAD_LEFT) }}</p>
            <h2 id="request-detail-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Vaccine Request Details</h2>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <span @class([
                'inline-flex rounded-full px-3 py-1.5 text-xs font-semibold',
                'bg-amber-50 text-amber-700' => $statusKey === 'pending',
                'bg-blue-50 text-blue-700' => $statusKey === 'approved',
                'bg-sky-50 text-sky-700' => $statusKey === 'shipped',
                'bg-emerald-50 text-emerald-700' => $statusKey === 'received',
                'bg-rose-50 text-rose-700' => $statusKey === 'rejected',
                'bg-slate-100 text-slate-600' => ! in_array($statusKey, ['pending', 'approved', 'shipped', 'received', 'rejected'], true),
            ])>{{ $statusLabel }}</span>
        </div>
    </header>

    <div class="grid gap-4 md:grid-cols-2">
        <section class="surface-card p-5 sm:p-6" aria-labelledby="request-info-heading">
            <h3 id="request-info-heading" class="text-base font-semibold text-slate-900">Request Information</h3>
            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                <div><dt class="text-xs text-slate-500">Village</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $vaccineRequest->village?->name ?? '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Vaccination Session</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $vaccineRequest->session?->session_name ?? '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Session Date</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $vaccineRequest->session?->session_date?->format('d M Y') ?? $vaccineRequest->needed_by_date?->format('d M Y') ?? '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Target Children Count</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $vaccineRequest->target_children_count === null ? '—' : number_format($vaccineRequest->target_children_count) }}</dd></div>
                <div><dt class="text-xs text-slate-500">Submitted</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $vaccineRequest->created_at?->format('d M Y, H:i') ?? '—' }}</dd></div>
            </dl>
            @if ($vaccineRequest->notes)
                <div class="mt-5 border-t border-slate-100 pt-4">
                    <h4 class="text-xs font-semibold text-slate-700">Notes</h4>
                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $vaccineRequest->notes }}</p>
                </div>
            @endif
            @if ($statusKey === 'rejected')
                <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-4">
                    <h4 class="text-xs font-semibold text-rose-800">Rejection Reason</h4>
                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-rose-700">
                        {{ $vaccineRequest->rejection_reason ?? 'No rejection reason was recorded.' }}
                    </p>
                </div>
            @endif
        </section>

        <section class="surface-card overflow-hidden" aria-labelledby="request-vaccines-heading">
            <div class="border-b border-slate-100 px-5 py-4">
                <h3 id="request-vaccines-heading" class="text-base font-semibold text-slate-900">Requested Vaccines</h3>
                @if ($statusKey === 'shipped')
                    <p class="mt-1 text-xs text-slate-500">Enter the actual quantities received. Approved quantities are not added to village stock until you confirm receipt.</p>
                @endif
            </div>
            @if ($statusKey === 'shipped')
                <form method="POST" action="{{ route('role.my-vaccine-requests.receive', ['vaccineRequest' => $vaccineRequest->request_id]) }}">
                    @csrf
                    <div class="divide-y divide-slate-100">
                        @foreach ($vaccineRequest->items as $item)
                            <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                                <div>
                                    <p class="text-sm font-semibold text-slate-800">{{ $item->vaccine?->vaccine_name ?? 'Vaccine unavailable' }}</p>
                                    @if ($item->required_doses !== null)
                                        <p class="mt-1 text-xs text-slate-500">{{ number_format($item->children_requiring_count) }} children · {{ number_format($item->required_doses) }} required · {{ number_format($item->available_stock) }} available at request</p>
                                    @endif
                                    <p class="mt-1 text-xs text-slate-500">{{ number_format($item->requested_quantity) }} requested · {{ number_format((int) $item->approved_quantity) }} approved · {{ number_format((int) $item->approved_quantity) }} dispatched</p>
                                </div>
                                <label class="w-40 text-right">
                                    <span class="field-label">Actually received</span>
                                    <input
                                        type="number"
                                        name="received_quantities[{{ $item->request_item_id }}]"
                                        value="{{ old('received_quantities.'.$item->request_item_id, '') }}"
                                        min="0"
                                        max="{{ (int) $item->approved_quantity }}"
                                        step="1"
                                        required
                                        class="input-control text-right"
                                    >
                                    <x-input-error :messages="$errors->get('received_quantities.'.$item->request_item_id)" class="mt-1" />
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('received_quantities')" class="mx-5 mt-3" />
                    <div class="flex justify-end border-t border-slate-100 px-5 py-4">
                        <button type="submit" class="btn-primary">Confirm Actual Receipt</button>
                    </div>
                </form>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($vaccineRequest->items as $item)
                        <div class="flex items-start justify-between gap-4 px-5 py-4">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">{{ $item->vaccine?->vaccine_name ?? 'Vaccine unavailable' }}</p>
                                @if ($item->required_doses !== null)
                                    <p class="mt-1 text-xs text-slate-500">{{ number_format($item->children_requiring_count) }} children requiring · {{ number_format($item->required_doses) }} required · {{ number_format($item->available_stock) }} available at request</p>
                                @endif
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-sm font-semibold text-slate-800">{{ number_format($item->requested_quantity) }} doses requested</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $item->approved_quantity === null ? 'Awaiting approval' : number_format($item->approved_quantity).' approved' }}</p>
                                @if ($item->received_quantity !== null)
                                    <p class="mt-1 text-xs text-emerald-700">{{ number_format($item->received_quantity) }} actually received</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</section>

@endsection
