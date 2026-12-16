@extends('layouts.public')

@section('title', $child->full_name)

@section('content')
@php
    $age = $child->date_of_birth?->diff(today());
    $ageParts = $age ? collect([
        $age->y ? $age->y.' '.\Illuminate\Support\Str::plural('year', $age->y) : null,
        $age->m ? $age->m.' '.\Illuminate\Support\Str::plural('month', $age->m) : null,
        $age->d ? $age->d.' '.\Illuminate\Support\Str::plural('day', $age->d) : null,
    ])->filter()->implode(', ') : null;
    $ageLabel = $age ? ($ageParts ?: '0 days') : '—';
@endphp
<div class="bg-slate-50 py-6 sm:py-8">
<div class="mx-auto w-full max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
    <a href="{{ route('parent.children.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-sky-700 hover:text-sky-900"><x-icon name="arrow-left" class="h-4 w-4" /> Back to My Children</a>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex flex-wrap items-center gap-5">
            <span class="flex h-16 w-16 items-center justify-center rounded-full bg-sky-50 text-2xl font-bold text-sky-700">{{ strtoupper(substr($child->full_name, 0, 1)) }}</span>
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-sky-700">Child Profile</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $child->full_name }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $child->date_of_birth?->format('d M Y') ?? 'Date of birth unavailable' }}
                    @if ($child->date_of_birth) · {{ $ageLabel }} old @endif
                </p>
            </div>
        </div>
        <dl class="mt-6 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2">
            <div><dt class="text-xs text-slate-500">Vaccinations recorded</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $child->vaccinationRecords->count() }}</dd></div>
            <div><dt class="text-xs text-slate-500">Scheduled doses</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $child->schedules->count() }}</dd></div>
        </dl>
    </section>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="text-base font-bold text-slate-900">Vaccination Schedule</h2>
            </div>
            @forelse ($child->schedules->sortBy('due_date') as $schedule)
                @php($isComplete = $schedule->completed_at || $schedule->latestRecord)
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 last:border-b-0 sm:px-6">
                    <div>
                        <p class="text-sm font-semibold text-slate-800">{{ $schedule->vaccine?->vaccine_name ?? 'Vaccination' }} · Dose {{ $schedule->dose_number }}</p>
                        <p class="mt-1 text-xs text-slate-500">Due {{ $schedule->due_date?->format('d M Y') ?? 'date unavailable' }}</p>
                    </div>
                    <span @class([
                        'shrink-0 rounded-full px-3 py-1 text-xs font-semibold',
                        'bg-emerald-50 text-emerald-700' => $isComplete,
                        'bg-violet-50 text-violet-700' => ! $isComplete && $schedule->requires_manual_review,
                        'bg-slate-100 text-slate-700' => ! $isComplete && $schedule->isSkippedAt(today()),
                        'bg-amber-50 text-amber-700' => ! $isComplete && ! $schedule->isSkippedAt(today()) && ! $schedule->requires_manual_review && $schedule->due_date?->lte(today()),
                        'bg-sky-50 text-sky-700' => ! $isComplete && ! $schedule->isSkippedAt(today()) && ! $schedule->requires_manual_review && $schedule->due_date?->gt(today()),
                    ])>{{ $isComplete ? 'Completed' : ($schedule->requires_manual_review ? 'Health Worker review' : ($schedule->isSkippedAt(today()) ? 'Skipped' : ($schedule->due_date?->lte(today()) ? 'Overdue' : 'Upcoming'))) }}</span>
                </div>
                @if (! $isComplete && $schedule->requires_manual_review)
                    <p class="border-b border-slate-100 px-5 pb-4 text-xs text-slate-500 last:border-b-0 sm:px-6">A Health Worker will confirm the appropriate timing using approved immunization guidance.</p>
                @endif
            @empty
                <p class="px-6 py-8 text-sm text-slate-500">No vaccination schedules are available.</p>
            @endforelse
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="text-base font-bold text-slate-900">Vaccination History</h2>
            </div>
            @forelse ($child->vaccinationRecords->sortByDesc('administered_at') as $record)
                <div class="border-b border-slate-100 px-5 py-4 last:border-b-0 sm:px-6">
                    <p class="text-sm font-semibold text-slate-800">{{ $record->vaccine?->vaccine_name ?? 'Vaccination' }} · Dose {{ $record->dose_number }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $record->administered_at?->format('d M Y') ?? 'Date unavailable' }}</p>
                    @if ($record->record_source === \App\Models\VaccinationRecord::SOURCE_PARENT_REPORTED_VERIFIED)
                        <p class="mt-1 text-xs text-slate-400">Parent reported · Health Worker verified</p>
                    @elseif ($record->record_source === \App\Models\VaccinationRecord::SOURCE_HEALTH_WORKER_REPORTED)
                        <p class="mt-1 text-xs text-slate-400">Historical dose recorded by Health Worker</p>
                    @endif
                </div>
            @empty
                <p class="px-6 py-8 text-sm text-slate-500">No vaccination records are available.</p>
            @endforelse
        </section>
    </div>
</div>
</div>
@endsection
