@extends('layouts.app')

@section('title', 'Vaccine Request Details')
@section('description', 'Review the requested vaccines and delivery details.')

@section('content')
@php
    $statusKey = strtolower($vaccineRequest->status?->key ?? 'unassigned');
    $statusLabel = $vaccineRequest->status?->label ?: $vaccineRequest->status?->value ?: \Illuminate\Support\Str::headline($statusKey);
@endphp
<section class="mx-auto max-w-4xl" aria-labelledby="request-detail-heading">
    <a href="{{ route('role.vaccine-requests.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-sky-700 hover:text-sky-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> Back to Vaccine Requests
    </a>

    <div class="mb-5 mt-4 flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Request REQ-{{ str_pad((string) $vaccineRequest->request_id, 5, '0', STR_PAD_LEFT) }}</p>
            <h2 id="request-detail-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Vaccine Request Details</h2>
        </div>
        <span @class([
            'inline-flex rounded-full px-3 py-1.5 text-xs font-semibold',
            'bg-amber-50 text-amber-700' => $statusKey === 'pending',
            'bg-blue-50 text-blue-700' => $statusKey === 'approved',
            'bg-rose-50 text-rose-700' => $statusKey === 'rejected',
            'bg-sky-50 text-sky-700' => $statusKey === 'shipped',
            'bg-emerald-50 text-emerald-700' => $statusKey === 'received',
            'bg-slate-100 text-slate-600' => ! in_array($statusKey, ['pending', 'approved', 'rejected', 'shipped', 'received'], true),
        ])>{{ $statusLabel }}</span>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <section class="surface-card p-5 sm:p-6" aria-labelledby="request-information-heading">
            <h3 id="request-information-heading" class="text-base font-semibold text-slate-900">Request Information</h3>
            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                <div><dt class="text-xs text-slate-500">Health Worker</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $vaccineRequest->requester?->name ?: '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Email</dt><dd class="mt-1 break-all text-sm font-medium text-slate-800">{{ $vaccineRequest->requester?->email ?: '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Village</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $vaccineRequest->village?->name ?: '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Required Date</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $vaccineRequest->needed_by_date?->format('d M Y') ?? '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Submitted</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $vaccineRequest->created_at?->format('d M Y, H:i') ?? '—' }}</dd></div>
            </dl>
            @if ($vaccineRequest->notes)
                <div class="mt-5 border-t border-slate-100 pt-4">
                    <h4 class="text-xs font-semibold text-slate-700">Notes</h4>
                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $vaccineRequest->notes }}</p>
                </div>
            @endif
        </section>

        <section class="surface-card overflow-hidden" aria-labelledby="requested-vaccines-heading">
            <div class="border-b border-slate-100 px-5 py-4">
                <h3 id="requested-vaccines-heading" class="text-base font-semibold text-slate-900">Requested Vaccines</h3>
            </div>
            @if ($vaccineRequest->items->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($vaccineRequest->items as $item)
                        <div class="flex items-start justify-between gap-4 px-5 py-4">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">{{ $item->vaccine?->vaccine_name ?? 'Vaccine unavailable' }}</p>
                                @if ($item->notes)
                                    <p class="mt-1 text-xs text-slate-500">{{ $item->notes }}</p>
                                @endif
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-sm font-semibold text-slate-800">{{ number_format($item->requested_quantity) }} doses</p>
                                @if ($item->approved_quantity !== null)
                                    <p class="mt-1 text-xs text-slate-500">{{ number_format($item->approved_quantity) }} approved</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="px-5 py-8 text-sm text-slate-500">No vaccine line items were included in this request.</p>
            @endif
        </section>
    </div>
</section>
@endsection
