@extends('layouts.app')

@section('title', 'Village Details')

@section('content')
<section class="mx-auto max-w-4xl" aria-labelledby="village-details-heading">
    <a href="{{ route('role.villages.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-sky-700 hover:text-sky-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> Back to Village Management
    </a>

    <div class="mb-5 mt-5 flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-sky-700">Village Directory</p>
            <h2 id="village-details-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ $village->name }}</h2>
            @if ($village->name_local)
                <p class="mt-1 text-sm text-slate-500">{{ $village->name_local }}</p>
            @endif
        </div>
        <span class="rounded-full bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-800">{{ $village->source_id }}</span>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <article class="surface-card p-5">
            <h3 class="text-sm font-semibold text-slate-900">Administrative location</h3>
            <dl class="mt-4 space-y-3">
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-sm text-slate-500">Parent ward / village tract</dt><dd class="text-right text-sm font-medium text-slate-800">{{ $village->parentArea?->name ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-sm text-slate-500">State / Region</dt><dd class="text-right text-sm font-medium text-slate-800">{{ $village->township?->district?->state?->name ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-sm text-slate-500">District</dt><dd class="text-right text-sm font-medium text-slate-800">{{ $village->township?->district?->name ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-sm text-slate-500">Township</dt><dd class="text-right text-sm font-medium text-slate-800">{{ $village->township?->name ?? '—' }}</dd></div>
            </dl>
        </article>
        <article class="surface-card p-5">
            <h3 class="text-sm font-semibold text-slate-900">Directory details</h3>
            <dl class="mt-4 space-y-3">
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-sm text-slate-500">Postal code</dt><dd class="text-right text-sm font-medium text-slate-800">{{ $village->postal_code ?: '—' }}</dd></div>
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-sm text-slate-500">Linked user addresses</dt><dd class="text-right text-sm font-medium text-slate-800">{{ number_format($village->user_addresses_count) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-sm text-slate-500">Added to directory</dt><dd class="text-right text-sm font-medium text-slate-800">{{ $village->created_at?->format('j M Y') ?? 'Imported location' }}</dd></div>
            </dl>
        </article>
    </div>

    <!-- <div class="surface-card mt-4 p-5">
        <h3 class="text-sm font-semibold text-slate-900">Map coordinates</h3>
        <p class="mt-1 text-sm text-slate-500">
            @if ($village->latitude !== null && $village->longitude !== null)
                {{ $village->latitude }}, {{ $village->longitude }}
            @else
                Coordinates are not available for this village.
            @endif
        </p>
    </div> -->
</section>
@endsection
