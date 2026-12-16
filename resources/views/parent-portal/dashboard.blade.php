@extends('layouts.parent')

@section('title', 'Parent Dashboard')

@section('content')
<div class="space-y-6">
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-sky-800 via-sky-700 to-cyan-600 px-6 py-7 text-white shadow-lg shadow-sky-900/10 sm:px-8 sm:py-9">
        <div class="absolute -right-10 -top-20 h-64 w-64 rounded-full border-[32px] border-white/10"></div>
        <div class="relative flex flex-wrap items-center justify-between gap-5">
            <div>
                <p class="text-sm font-semibold text-sky-100">PARENT PORTAL</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Welcome, {{ auth()->user()->first_name ?: auth()->user()->name }}!</h1>
                <p class="mt-2 max-w-xl text-sm leading-6 text-sky-50">Keep track of your children's vaccinations, upcoming visits, and health records in one place.</p>
            </div>
            <a href="{{ route('child-registrations.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-3 text-sm font-bold text-sky-800 shadow-sm transition hover:bg-sky-50">
                <x-icon name="plus" class="h-4 w-4" /> Register New Child
            </a>
        </div>
    </section>

    <section aria-label="Vaccination overview" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'My Children', 'value' => $stats['children'], 'description' => 'Verified child profiles', 'icon' => 'users-round', 'tone' => 'sky'],
            ['label' => 'Upcoming Doses', 'value' => $stats['upcoming'], 'description' => 'Scheduled vaccinations', 'icon' => 'calendar-check', 'tone' => 'indigo'],
            ['label' => 'Overdue Doses', 'value' => $stats['overdue'], 'description' => 'Need your attention', 'icon' => 'clock-3', 'tone' => 'amber'],
            ['label' => 'Completed', 'value' => $stats['completed'], 'description' => 'Vaccinations recorded', 'icon' => 'shield', 'tone' => 'emerald'],
        ] as $stat)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ number_format($stat['value']) }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $stat['description'] }}</p>
                    </div>
                    <span @class([
                        'flex h-11 w-11 items-center justify-center rounded-xl',
                        'bg-sky-50 text-sky-700' => $stat['tone'] === 'sky',
                        'bg-indigo-50 text-indigo-700' => $stat['tone'] === 'indigo',
                        'bg-amber-50 text-amber-700' => $stat['tone'] === 'amber',
                        'bg-emerald-50 text-emerald-700' => $stat['tone'] === 'emerald',
                    ])>
                        <x-icon :name="$stat['icon']" class="h-5 w-5" />
                    </span>
                </div>
            </article>
        @endforeach
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.25fr_0.75fr]">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="children-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h2 id="children-heading" class="text-base font-bold text-slate-900">My Children</h2>
                    <p class="mt-1 text-xs text-slate-500">A quick view of your registered children.</p>
                </div>
                <a href="{{ route('parent.children.index') }}" class="text-sm font-semibold text-sky-700 hover:text-sky-900">View all children <span aria-hidden="true">→</span></a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($children as $child)
                    @php
                        $hasOverdue = $child->schedules->contains(fn ($schedule) => ! $schedule->isSkippedAt(today()) && $schedule->due_date?->lte(today()));
                        $dueSoon = $child->schedules->contains(fn ($schedule) => ! $schedule->isSkippedAt(today()) && $schedule->due_date && $schedule->due_date->gt(today()) && $schedule->due_date->lte(today()->addDays(30)));
                        $hasSkipped = $child->schedules->contains(fn ($schedule) => $schedule->isSkippedAt(today()));
                        $hasManualReview = $child->schedules->contains(fn ($schedule) => $schedule->requires_manual_review);
                        $childStatus = $hasOverdue ? 'Overdue' : ($dueSoon ? 'Due Soon' : ($hasSkipped ? 'Skipped' : ($hasManualReview ? 'Manual Review' : 'Up to Date')));
                    @endphp
                    <article class="flex flex-wrap items-center gap-4 px-5 py-4 sm:px-6">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-sky-50 text-base font-bold text-sky-700">{{ strtoupper(substr($child->full_name, 0, 1)) }}</span>
                        <div class="min-w-0 flex-1">
                            <h3 class="truncate text-sm font-bold text-slate-900">{{ $child->full_name }}</h3>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $child->date_of_birth?->format('d M Y') ?? 'Date of birth unavailable' }}
                                @if ($child->date_of_birth)
                                    <span class="px-1">·</span>{{ $child->date_of_birth->age }} years old
                                @endif
                            </p>
                        </div>
                        <span @class([
                            'rounded-full px-3 py-1 text-xs font-semibold',
                            'bg-rose-50 text-rose-700' => $childStatus === 'Overdue',
                            'bg-amber-50 text-amber-700' => $childStatus === 'Due Soon',
                            'bg-violet-50 text-violet-700' => $childStatus === 'Manual Review',
                            'bg-slate-100 text-slate-700' => $childStatus === 'Skipped',
                            'bg-emerald-50 text-emerald-700' => $childStatus === 'Up to Date',
                        ])>{{ $childStatus }}</span>
                        <a href="{{ route('parent.children.show', ['child' => $child]) }}" class="text-sm font-semibold text-sky-700 hover:text-sky-900">View profile</a>
                    </article>
                @empty
                    <div class="px-6 py-8 text-center">
                        <p class="text-sm font-semibold text-slate-800">No verified child profiles yet</p>
                        <p class="mt-1 text-sm text-slate-500">
                            @if ($pendingRegistrations > 0)
                                Your registration is being reviewed by a Health Worker.
                            @else
                                Register a child to get started with vaccination tracking.
                            @endif
                        </p>
                        <a href="{{ route('child-registrations.index') }}" class="mt-4 inline-flex text-sm font-semibold text-sky-700 hover:text-sky-900">Check registration status</a>
                    </div>
                @endforelse
            </div>
            @if ($pendingRegistrations > 0)
                <div class="border-t border-amber-100 bg-amber-50/70 px-5 py-3 text-sm text-amber-800 sm:px-6">
                    {{ $pendingRegistrations }} child {{ \Illuminate\Support\Str::plural('registration', $pendingRegistrations) }} {{ $pendingRegistrations === 1 ? 'is' : 'are' }} waiting for review.
                    <a href="{{ route('child-registrations.index') }}" class="ml-1 font-semibold underline underline-offset-2">View status</a>
                </div>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="upcoming-heading">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h2 id="upcoming-heading" class="text-base font-bold text-slate-900">Upcoming Vaccination</h2>
                    <p class="mt-1 text-xs text-slate-500">Your next scheduled dose or review.</p>
                </div>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700"><x-icon name="calendar-check" class="h-5 w-5" /></span>
            </div>
            @if ($nextSchedule)
                @php
                    $appointmentDate = $nextSession?->session_date ?? $nextSchedule->due_date;
                    $appointmentLocation = $nextSession?->location
                        ?: $nextSession?->village?->name
                        ?: $nextSchedule->child?->guardian?->ward?->name;
                @endphp
                <div class="p-5 sm:p-6">
                    <span class="inline-flex rounded-full bg-indigo-50 px-3 py-1 text-[10px] font-bold uppercase tracking-wide text-indigo-700">Scheduled dose</span>
                    <h3 class="mt-3 text-lg font-bold text-slate-900">{{ $nextSchedule->child?->full_name }} <span class="text-slate-400">·</span> {{ $nextSchedule->vaccine?->vaccine_name ?? 'Vaccination' }}</h3>
                    <p class="mt-1 text-sm text-slate-500">Dose {{ $nextSchedule->dose_number }}</p>
                    <div class="mt-5 space-y-3 border-t border-slate-100 pt-4 text-sm">
                        <p class="flex items-center gap-3 text-slate-700">
                            <x-icon name="calendar-check" class="h-4 w-4 text-sky-700" />
                            {{ $appointmentDate?->format('l, d M Y') ?? 'Date to be confirmed' }}
                        </p>
                        @if ($nextSession?->start_time)
                            <p class="flex items-center gap-3 text-slate-700">
                                <x-icon name="clock-3" class="h-4 w-4 text-sky-700" />
                                {{ \Illuminate\Support\Carbon::parse($nextSession->start_time)->format('g:i A') }}
                                @if ($nextSession->end_time)
                                    – {{ \Illuminate\Support\Carbon::parse($nextSession->end_time)->format('g:i A') }}
                                @endif
                            </p>
                        @endif
                        @if ($appointmentLocation)
                            <p class="flex items-center gap-3 text-slate-700">
                                <x-icon name="map-pin" class="h-4 w-4 text-sky-700" /> {{ $appointmentLocation }}
                            </p>
                        @endif
                    </div>
                    <a href="{{ route('parent.schedules.index') }}" class="mt-5 inline-flex w-full items-center justify-center rounded-xl border border-sky-200 px-4 py-2.5 text-sm font-semibold text-sky-700 transition hover:bg-sky-50">View vaccination schedule</a>
                </div>
            @else
                <div class="px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-slate-800">No upcoming doses</p>
                    <p class="mt-1 text-sm text-slate-500">Future vaccination dates will appear here when available.</p>
                    <a href="{{ route('parent.schedules.index') }}" class="mt-4 inline-flex text-sm font-semibold text-sky-700 hover:text-sky-900">View schedule</a>
                </div>
            @endif
        </section>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="notifications-heading">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
            <div>
                <h2 id="notifications-heading" class="text-base font-bold text-slate-900">Recent Notifications</h2>
                <p class="mt-1 text-xs text-slate-500">Updates sent about your children's vaccination care.</p>
            </div>
            <a href="{{ route('parent.notifications.index') }}" class="text-sm font-semibold text-sky-700 hover:text-sky-900">View all <span aria-hidden="true">→</span></a>
        </div>
        @forelse ($notifications as $notification)
            <article class="flex gap-3 border-b border-slate-100 px-5 py-4 last:border-b-0 sm:px-6">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-sky-50 text-sky-700"><x-icon name="mail" class="h-4 w-4" /></span>
                <div class="min-w-0 flex-1">
                    <h3 class="text-sm font-semibold text-slate-800">{{ $notification->title_snapshot ?: 'Vaccination update' }}</h3>
                    <p class="mt-1 text-sm leading-5 text-slate-600">{{ $notification->message_snapshot }}</p>
                    <p class="mt-2 text-xs text-slate-400">{{ $notification->sent_at?->diffForHumans() }}</p>
                </div>
            </article>
        @empty
            <p class="px-6 py-8 text-center text-sm text-slate-500">No sent notifications yet.</p>
        @endforelse
    </section>
</div>
@endsection
