@extends('layouts.parent')

@section('title', $child->full_name)

@section('content')
<div class="space-y-6">
    <a href="{{ route('parent.children.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-sky-700 hover:text-sky-900"><x-icon name="arrow-left" class="h-4 w-4" /> Back to My Children</a>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex flex-wrap items-center gap-5">
            <span class="flex h-16 w-16 items-center justify-center rounded-full bg-sky-50 text-2xl font-bold text-sky-700">{{ strtoupper(substr($child->full_name, 0, 1)) }}</span>
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-sky-700">Child Profile</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $child->full_name }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $child->date_of_birth?->format('d M Y') ?? 'Date of birth unavailable' }} @if ($child->date_of_birth) · {{ $child->date_of_birth->age }} years old @endif</p>
            </div>
        </div>
        <dl class="mt-6 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-3">
            <div><dt class="text-xs text-slate-500">Village</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $child->guardian?->ward?->name ?? 'Not recorded' }}</dd></div>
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
                        'bg-amber-50 text-amber-700' => ! $isComplete && $schedule->due_date?->lt(today()),
                        'bg-sky-50 text-sky-700' => ! $isComplete && ! $schedule->due_date?->lt(today()),
                    ])>{{ $isComplete ? 'Completed' : ($schedule->due_date?->lt(today()) ? 'Overdue' : 'Upcoming') }}</span>
                </div>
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
                </div>
            @empty
                <p class="px-6 py-8 text-sm text-slate-500">No vaccination records are available.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
