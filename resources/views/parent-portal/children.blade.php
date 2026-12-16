@extends('layouts.public')

@section('title', 'My Children')

@section('content')
<div class="bg-slate-50 py-6 sm:py-8">
<div class="mx-auto w-full max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">My Children</h1>
            <p class="mt-1 text-sm text-slate-500">View your verified child profiles and registration progress.</p>
        </div>
        <!-- <a href="{{ route('child-registrations.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Register New Child</a> -->
    </header>

    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($children as $child)
            @php
                $hasOverdue = $child->schedules->contains(fn ($schedule) => ! $schedule->isSkippedAt(today()) && $schedule->due_date?->lte(today()));
                $dueSoon = $child->schedules->contains(fn ($schedule) => ! $schedule->isSkippedAt(today()) && $schedule->due_date && $schedule->due_date->gt(today()) && $schedule->due_date->lte(today()->addDays(30)));
                $hasSkipped = $child->schedules->contains(fn ($schedule) => $schedule->isSkippedAt(today()));
                $hasManualReview = $child->schedules->contains(fn ($schedule) => $schedule->requires_manual_review);
                $childStatus = $hasOverdue ? 'Overdue' : ($dueSoon ? 'Due Soon' : ($hasSkipped ? 'Skipped' : ($hasManualReview ? 'Manual Review' : 'Up to Date')));
                $age = $child->date_of_birth?->diff(today());
                $ageParts = $age ? collect([
                    $age->y ? $age->y.' '.\Illuminate\Support\Str::plural('year', $age->y) : null,
                    $age->m ? $age->m.' '.\Illuminate\Support\Str::plural('month', $age->m) : null,
                    $age->d ? $age->d.' '.\Illuminate\Support\Str::plural('day', $age->d) : null,
                ])->filter()->implode(', ') : null;
                $ageLabel = $age ? ($ageParts ?: '0 days') : '—';
            @endphp
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start gap-4">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-sky-50 text-lg font-bold text-sky-700">{{ strtoupper(substr($child->full_name, 0, 1)) }}</span>
                    <div class="min-w-0 flex-1">
                        <h2 class="truncate text-base font-bold text-slate-900">{{ $child->full_name }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ $child->date_of_birth?->format('d M Y') ?? 'Date of birth unavailable' }}</p>
                    </div>
                    <span @class([
                        'rounded-full px-2.5 py-1 text-[11px] font-semibold',
                        'bg-rose-50 text-rose-700' => $childStatus === 'Overdue',
                        'bg-amber-50 text-amber-700' => $childStatus === 'Due Soon',
                        'bg-violet-50 text-violet-700' => $childStatus === 'Manual Review',
                        'bg-slate-100 text-slate-700' => $childStatus === 'Skipped',
                        'bg-emerald-50 text-emerald-700' => $childStatus === 'Up to Date',
                    ])>{{ $childStatus }}</span>
                </div>
                <dl class="mt-5 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4">
                    <div>
                        <dt class="text-xs text-slate-500">Age</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $ageLabel }}</dd>
                    </div>
                </dl>
                <a href="{{ route('parent.children.show', ['child' => $child]) }}" class="mt-5 inline-flex w-full items-center justify-center rounded-xl border border-sky-200 px-4 py-2.5 text-sm font-semibold text-sky-700 transition hover:bg-sky-50">View Child Profile</a>
            </article>
        @endforeach

        @foreach ($registrations as $registration)
            <article class="rounded-2xl border border-dashed border-amber-300 bg-amber-50/50 p-5">
                <div class="flex items-start gap-4">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700"><x-icon name="clipboard-list" class="h-5 w-5" /></span>
                    <div class="min-w-0 flex-1">
                        <h2 class="truncate text-base font-bold text-slate-900">{{ $registration->child_name }}</h2>
                        <p class="mt-1 text-sm text-slate-500">Registration under review</p>
                    </div>
                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-semibold text-amber-800">
                        {{ $registration->status === \App\Models\ChildRegistration::STATUS_CORRECTION_REQUESTED ? 'Correction needed' : 'Pending' }}
                    </span>
                </div>
                <dl class="mt-5 grid grid-cols-1 gap-3 border-t border-amber-200/70 pt-4">
                    <div>
                        <dt class="text-xs text-slate-500">Date of birth</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->date_of_birth?->format('d M Y') ?? '—' }}</dd>
                    </div>
                </dl>
                @foreach ($registration->priorVaccinations as $vaccination)
                    <p class="mt-3 text-xs text-slate-600">Previously administered (parent reported): {{ $vaccination->vaccine?->vaccine_name ?? 'Vaccine' }} · Dose {{ $vaccination->dose_number }}</p>
                @endforeach
                @if ($registration->status === \App\Models\ChildRegistration::STATUS_CORRECTION_REQUESTED)
                    <p class="mt-4 rounded-lg bg-white/80 p-3 text-xs leading-5 text-rose-800">{{ $registration->correction_note ?: 'Please review and update this registration.' }}</p>
                    <a href="{{ route('child-registrations.edit', ['childRegistration' => $registration]) }}" class="mt-4 inline-flex text-sm font-semibold text-sky-700 hover:text-sky-900">Update registration</a>
                @endif
            </article>
        @endforeach
    </section>

    @if ($children->isEmpty() && $registrations->isEmpty())
        <section class="rounded-2xl border border-slate-200 bg-white px-6 py-12 text-center shadow-sm">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-sky-700"><x-icon name="users-round" class="h-6 w-6" /></span>
            <h2 class="mt-4 text-base font-bold text-slate-900">No children registered</h2>
            <p class="mt-1 text-sm text-slate-500">Register your child to start tracking their vaccination schedule.</p>
            <a href="{{ route('child-registrations.create') }}" class="btn-primary mt-5">Register New Child</a>
        </section>
    @endif
</div>
</div>
@endsection
