@extends('layouts.app')

@section('title', 'Edit Vaccination Schedule')
@section('description', 'Update an assigned child’s vaccination schedule dates.')

@section('content')
<section class="mx-auto max-w-3xl space-y-5" aria-labelledby="edit-schedule-heading">
    <nav aria-label="Breadcrumb" class="text-xs font-medium text-slate-500">
        <a href="{{ route('role.my-immunization-monitoring.index') }}" class="hover:text-sky-700">Immunization Monitoring</a>
        <span class="mx-1.5 text-slate-300">/</span>
        <span class="text-sky-800">Edit Schedule</span>
    </nav>

    <header>
        <h2 id="edit-schedule-heading" class="text-2xl font-semibold tracking-tight text-slate-900">Edit Vaccination Schedule</h2>
        <p class="mt-1 text-sm text-slate-500">Update due and reminder dates for this child’s schedule.</p>
    </header>

    <form method="POST" action="{{ route('role.my-immunization-monitoring.update', ['schedule' => $schedule]) }}" class="surface-card space-y-5 p-5 sm:p-7">
        @csrf
        @method('PUT')

        <div class="rounded-xl bg-sky-50 px-4 py-3">
            <p class="text-xs font-semibold text-sky-900">SCH-{{ str_pad((string) $schedule->schedule_id, 3, '0', STR_PAD_LEFT) }} · {{ $schedule->vaccine?->vaccine_name ?? 'Vaccine' }} · Dose {{ $schedule->dose_number }}</p>
            <p class="mt-1 text-xs text-slate-600">{{ $schedule->child?->full_name ?? 'Child unavailable' }} · CH-{{ str_pad((string) $schedule->child?->child_id, 3, '0', STR_PAD_LEFT) }}</p>
        </div>

        @if ($schedule->requires_manual_review)
            <aside class="rounded-xl border border-violet-200 bg-violet-50 px-4 py-3 text-sm text-violet-900">
                <p class="font-semibold">Manual review required</p>
                <p class="mt-1">{{ $schedule->review_reason ?: 'No approved timing rule is available for this catch-up dose.' }}</p>
                <p class="mt-1 text-xs">Enter a date only after reviewing the child’s verified vaccination history and approved guidance. Saving the date records you as the reviewer.</p>
            </aside>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="due_date" class="field-label">Due Date</label>
                <input id="due_date" name="due_date" type="date" value="{{ old('due_date', $schedule->due_date?->toDateString()) }}" class="input-control">
                <p class="mt-1 text-[10px] text-slate-500">@if ($schedule->requires_manual_review) A date is required to complete the manual review. @else Leave blank if the schedule does not have a planned date. @endif</p>
                <x-input-error :messages="$errors->get('due_date')" class="mt-1.5" />
            </div>
            <div>
                <label for="reminder_date" class="field-label">Reminder Date</label>
                <input id="reminder_date" name="reminder_date" type="date" value="{{ old('reminder_date', $schedule->reminder_date?->toDateString()) }}" class="input-control">
                <p class="mt-1 text-[10px] text-slate-500">The reminder date must be on or before the due date.</p>
                <x-input-error :messages="$errors->get('reminder_date')" class="mt-1.5" />
            </div>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
            <a href="{{ route('role.my-immunization-monitoring.index') }}" class="btn-secondary justify-center">Cancel</a>
            <button type="submit" class="btn-primary justify-center">
                <x-icon name="save" class="h-4 w-4" /> Save Schedule
            </button>
        </div>
    </form>
</section>
@endsection
