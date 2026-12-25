@extends('layouts.app')

@section('title', 'Child Details')
@section('description', '')

@section('content')
@php
    $user = $child->guardian?->user;
    $profileAddress = $user?->addresses?->firstWhere('is_default', true)
        ?? $user?->addresses?->first();
    $activeUserAddress = $user?->userAddresses?->firstWhere('ward_id', $profileAddress?->ward_id)
        ?? $user?->userAddresses?->firstWhere('is_primary', true)
        ?? $user?->userAddresses?->first();
    $ward = $profileAddress?->ward
        ?? $activeUserAddress?->ward
        ?? $child->guardian?->ward;
    $addressDetail = $activeUserAddress?->address_detail;
    if (! filled($addressDetail)) {
        $addressDetail = collect([
            $profileAddress?->building_name,
            $profileAddress?->unit_number,
            $profileAddress?->landmark,
        ])->map(fn ($detail) => trim((string) $detail))->filter()->unique()->implode(', ');
    }
    $hasAddressDetail = filled($addressDetail);
    $fullAddress = collect([
        $hasAddressDetail ? $addressDetail : $child->village_name,
        $ward?->name,
    ])->map(fn ($detail) => trim((string) $detail))
        ->filter()
        ->unique()
        ->implode($hasAddressDetail ? ', ' : ' · ');
@endphp
<section class="mx-auto max-w-6xl space-y-5" aria-label="Child details and vaccination card">
    <div class="print:hidden">
        <a href="{{ route('role.children.index', ['tab' => 'children']) }}" class="inline-flex items-center gap-2 text-sm font-medium text-sky-700 hover:text-sky-900">
            <x-icon name="arrow-left" class="h-4 w-4" /> Back to Children List
        </a>
    </div>

    <x-vaccination-card :child="$child" />

    <section class="surface-card p-5 sm:p-6 print:hidden" aria-labelledby="guardian-information-heading">
        <h3 id="guardian-information-heading" class="text-base font-semibold text-slate-900">Parent / Guardian</h3>
        <dl class="mt-4 grid gap-3 sm:grid-cols-2">
            <div class="border-b border-slate-100 pb-3"><dt class="text-sm text-slate-500">Name</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $child->guardian?->full_name ?: $child->guardian?->user?->name ?: 'Not recorded' }}</dd></div>
            <div class="border-b border-slate-100 pb-3"><dt class="text-sm text-slate-500">Email</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $child->guardian?->email ?? $child->guardian?->user?->email ?? 'Not recorded' }}</dd></div>
            <div class="border-b border-slate-100 pb-3"><dt class="text-sm text-slate-500">Phone</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $child->guardian?->phone ?? $child->guardian?->user?->phone ?? 'Not recorded' }}</dd></div>
            <div class="border-b border-slate-100 pb-3"><dt class="text-sm text-slate-500">Address</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $fullAddress ?: ($child->village_name ?: 'Not recorded') }}</dd></div>
        </dl>
    </section>
</section>
@endsection
