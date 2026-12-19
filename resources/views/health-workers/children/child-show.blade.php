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
    $fullAddress = collect([
        $addressDetail,
        $ward?->name ?: $child->village_name,
    ])->map(fn ($detail) => trim((string) $detail))->filter()->unique()->implode(', ');
@endphp
<section class="mx-auto max-w-5xl space-y-5" aria-labelledby="child-details-heading">
    <a href="{{ route('role.children.index', ['tab' => 'children']) }}" class="inline-flex items-center gap-2 text-sm font-medium text-sky-700 hover:text-sky-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> Back to Children List
    </a>

    <header class="surface-card flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-sky-700">CH-{{ str_pad((string) $child->child_id, 3, '0', STR_PAD_LEFT) }}</p>
            <h2 id="child-details-heading" class="mt-1 text-xl font-semibold text-slate-900">{{ $child->full_name }}</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ $fullAddress ?: ($child->village_name ?: 'Address unavailable') }}
            </p>
        </div>
        @if ($child->schedules->contains(fn ($schedule) => ! $schedule->completed_at && ! $schedule->isSkippedAt(today()) && $schedule->due_date && $schedule->due_date->lte(today())))
            <span class="rounded-full bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700">Overdue</span>
        @elseif ($child->schedules->contains(fn ($schedule) => ! $schedule->completed_at && $schedule->isSkippedAt(today())))
            <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700">Skipped</span>
        @elseif ($child->schedules->contains(fn ($schedule) => ! $schedule->completed_at && $schedule->due_date && $schedule->due_date->between(today(), today()->addDays(30))))
            <span class="rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700">Due</span>
        @elseif ($child->schedules->contains(fn ($schedule) => ! $schedule->completed_at && $schedule->requires_manual_review))
            <span class="rounded-full bg-violet-50 px-3 py-1.5 text-xs font-semibold text-violet-700">Manual Review</span>
        @else
            <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">Up to Date</span>
        @endif
    </header>

    <div class="grid gap-4 sm:grid-cols-2">
        <section class="surface-card p-5 sm:p-6" aria-labelledby="child-information-heading">
            <h3 id="child-information-heading" class="text-base font-semibold text-slate-900">Child Information</h3>
            <dl class="mt-4 space-y-3">
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-sm text-slate-500">Date of birth</dt><dd class="text-right text-sm font-medium text-slate-800">{{ $child->date_of_birth?->format('d M Y') ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-sm text-slate-500">Age</dt><dd class="text-right text-sm font-medium text-slate-800">{{ $child->age_label ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-sm text-slate-500">Gender</dt><dd class="text-right text-sm font-medium text-slate-800">{{ $child->sexValue?->label ?? 'Not recorded' }}</dd></div>
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-sm text-slate-500">Birth weight</dt><dd class="text-right text-sm font-medium text-slate-800">{{ $child->birth_weight ? $child->birth_weight.' kg' : 'Not recorded' }}</dd></div>
                <!-- <div class="flex justify-between gap-4"><dt class="text-sm text-slate-500">Birth registration number</dt><dd class="text-right text-sm font-medium text-slate-800">{{ $child->birth_registration_number ?: 'Not recorded' }}</dd></div> -->
            </dl>
        </section>

        <section class="surface-card p-5 sm:p-6" aria-labelledby="guardian-information-heading">
            <h3 id="guardian-information-heading" class="text-base font-semibold text-slate-900">Parent / Guardian</h3>
            <dl class="mt-4 space-y-3">
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-sm text-slate-500">Name</dt><dd class="text-right text-sm font-medium text-slate-800">{{ $child->guardian?->full_name ?: $child->guardian?->user?->name ?: 'Not recorded' }}</dd></div>
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-sm text-slate-500">Email</dt><dd class="text-right text-sm font-medium text-slate-800">{{ $child->guardian?->email ?? $child->guardian?->user?->email ?? 'Not recorded' }}</dd></div>
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-sm text-slate-500">Phone</dt><dd class="text-right text-sm font-medium text-slate-800">{{ $child->guardian?->phone ?? $child->guardian?->user?->phone ?? 'Not recorded' }}</dd></div>
               
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3">
                    <dt class="text-sm text-slate-500">Address</dt>
                    <dd class="max-w-[70%] text-right text-sm font-medium text-slate-800">
                        {{ $fullAddress ?: ($child->village_name ?: 'Not recorded') }}
                    </dd>
                </div>
                
            </dl>
        </section>
    </div>

    <section class="surface-card overflow-hidden" aria-labelledby="vaccination-schedule-heading">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h3 id="vaccination-schedule-heading" class="text-base font-semibold text-slate-900">Vaccination Schedule</h3>
            <p class="mt-1 text-xs text-slate-500">Recorded dose schedule and completion status.</p>
        </div>
        @if ($child->schedules->isNotEmpty())
            <div class="divide-y divide-slate-100">
                @foreach ($child->schedules->sortBy('due_date') as $schedule)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 sm:px-6">
                        <div>
                            <p class="text-sm font-semibold text-slate-800">{{ $schedule->vaccine?->vaccine_name ?? 'Vaccine' }} · Dose {{ $schedule->dose_number }}</p>
                            <p class="mt-1 text-xs text-slate-500">Due {{ $schedule->due_date?->format('d M Y') ?? 'date not set' }}</p>
                        </div>
                        @if ($schedule->completed_at)
                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">Completed</span>
                        @elseif ($schedule->requires_manual_review)
                            <span class="rounded-full bg-violet-50 px-2.5 py-1 text-xs font-medium text-violet-700">Manual Review</span>
                        @elseif ($schedule->isSkippedAt(today()))
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">Skipped</span>
                        @elseif ($schedule->due_date?->lte(today()))
                            <span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700">Overdue</span>
                        @else
                            <span class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-medium text-sky-700">Upcoming</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="px-6 py-10 text-center text-sm text-slate-500">No vaccination schedule has been added for this child.</div>
        @endif
    </section>

    <section class="surface-card overflow-hidden" aria-labelledby="vaccination-records-heading">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h3 id="vaccination-records-heading" class="text-base font-semibold text-slate-900">Vaccination Records</h3>
        </div>
        @if ($child->vaccinationRecords->isNotEmpty())
            <div class="divide-y divide-slate-100">
                @foreach ($child->vaccinationRecords->sortByDesc('administered_at') as $record)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 sm:px-6">
                        <div>
                            <p class="text-sm font-semibold text-slate-800">{{ $record->vaccine?->vaccine_name ?? 'Vaccine' }}{{ $record->dose_number ? ' · Dose '.$record->dose_number : '' }}</p>
                            <p class="mt-1 text-xs text-slate-500">Administered {{ $record->administered_at?->format('d M Y') ?? 'date not recorded' }}</p>
                            @if ($record->record_source === \App\Models\VaccinationRecord::SOURCE_PARENT_REPORTED_VERIFIED)
                                <p class="mt-1 text-xs text-slate-400">Parent reported · verified by {{ $record->verifiedBy?->name ?? 'Health Worker' }}</p>
                            @elseif ($record->record_source === \App\Models\VaccinationRecord::SOURCE_HEALTH_WORKER_REPORTED)
                                <p class="mt-1 text-xs text-slate-400">Historical dose recorded by Health Worker during registration</p>
                            @endif
                        </div>
                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">Recorded</span>
                    </div>
                @endforeach
            </div>
        @else
            <div class="px-6 py-10 text-center text-sm text-slate-500">No vaccination records have been added for this child.</div>
        @endif
    </section>
</section>
@endsection
