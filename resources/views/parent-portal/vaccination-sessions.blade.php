@extends('layouts.public')

@section('title', 'Vaccination Sessions')

@section('content')
<div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
    <header>
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-sky-700">Parent Portal</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Upcoming Vaccination Sessions</h1>
        <p class="mt-1 text-sm text-slate-500">Sessions scheduled for your current verified residential ward.</p>
    </header>

    @if (! $residentialWard)
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 sm:p-6" role="status">
            <h2 class="text-base font-bold text-amber-900">Verify your residential ward</h2>
            <p class="mt-2 text-sm leading-6 text-amber-800">
                Upcoming sessions are shown after a Health Worker verifies your current residential ward.
                Saved profile addresses are not treated as verified.
            </p>
            <a href="{{ route('profile.edit') }}" class="mt-4 inline-flex text-sm font-semibold text-amber-900 underline underline-offset-2">
                Review your profile address
            </a>
        </section>
    @else
        <p class="text-sm text-slate-600">
            Current verified ward: <span class="font-semibold text-slate-800">{{ $residentialWard->name }}</span>
            @if ($residentialWard->township)
                · {{ $residentialWard->township->name }} Township
            @endif
        </p>

        @if ($sessions->isNotEmpty())
            <section class="space-y-4" aria-label="Upcoming vaccination sessions">
                @foreach ($sessions as $session)
                    @php
                        $dueChildren = $session->parentDueSchedules->groupBy('child_id');
                        $sessionTypeLabel = $session->session_type === 'routine'
                            ? 'Routine milestone'.($session->milestone_age_months !== null ? ' · '.$session->milestone_age_months.' months' : '')
                            : 'Catch-up / mixed-age';
                    @endphp
                    <article id="session-{{ $session->session_id }}" class="scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900">{{ $session->session_name ?: $sessionTypeLabel }}</h2>
                                <p class="mt-1 text-xs text-slate-500">{{ $sessionTypeLabel }}</p>
                            </div>
                            <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">Upcoming</span>
                        </div>

                        <div class="grid gap-4 px-5 py-5 sm:grid-cols-2 sm:px-6">
                            <dl class="space-y-3 text-sm">
                                <div>
                                    <dt class="text-xs font-medium text-slate-500">Vaccination date</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-800">{{ $session->session_date?->format('l, d M Y') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium text-slate-500">Time</dt>
                                    <dd class="mt-0.5 text-slate-700">
                                        @if ($session->start_time)
                                            {{ \Illuminate\Support\Carbon::parse($session->start_time)->format('g:i A') }}
                                            @if ($session->end_time)
                                                – {{ \Illuminate\Support\Carbon::parse($session->end_time)->format('g:i A') }}
                                            @endif
                                        @else
                                            To be confirmed
                                        @endif
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium text-slate-500">Village / Ward</dt>
                                    <dd class="mt-0.5 text-slate-700">
                                        {{ $session->village?->name ?? $residentialWard->name }}
                                        @if ($session->village?->township)
                                            · {{ $session->village->township->name }} Township
                                        @endif
                                    </dd>
                                </div>
                                @if ($session->location)
                                    <div>
                                        <dt class="text-xs font-medium text-slate-500">Session location</dt>
                                        <dd class="mt-0.5 text-slate-700">{{ $session->location }}</dd>
                                    </div>
                                @endif
                            </dl>

                            <div>
                                <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Vaccines available</h3>
                                @if ($session->vaccines->isNotEmpty())
                                    <ul class="mt-2 flex flex-wrap gap-2">
                                        @foreach ($session->vaccines as $sessionVaccine)
                                            @if ($sessionVaccine->vaccine)
                                                <li class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">
                                                    {{ $sessionVaccine->vaccine->vaccine_name }}
                                                </li>
                                            @endif
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="mt-2 text-sm text-slate-500">Vaccine details are not available yet.</p>
                                @endif
                            </div>
                        </div>

                        <div class="border-t border-slate-100 bg-slate-50/70 px-5 py-4 sm:px-6">
                            <h3 class="text-sm font-bold text-slate-800">Your children who may have doses due around this date</h3>
                            <p class="mt-1 text-xs text-slate-500">This is an informational schedule match, not an attendance booking. A Health Worker confirms eligibility and records vaccination.</p>
                            @if ($dueChildren->isNotEmpty())
                                <ul class="mt-3 space-y-2">
                                    @foreach ($dueChildren as $childSchedules)
                                        @php($dueChild = $childSchedules->first()->child)
                                        @if ($dueChild)
                                            <li class="text-sm text-slate-700">
                                                <span class="font-semibold">{{ $dueChild->full_name }}</span>
                                                <span class="text-slate-500">—</span>
                                                {{ $childSchedules->map(fn ($schedule) => ($schedule->vaccine?->vaccine_name ?? 'Vaccine').' · Dose '.$schedule->dose_number)->join(', ') }}
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            @else
                                <p class="mt-2 text-sm text-slate-500">No matching pending vaccine schedules were found for your children.</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </section>
        @else
            <section class="rounded-2xl border border-slate-200 bg-white px-6 py-12 text-center shadow-sm">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-sky-700">
                    <x-icon name="calendar-check" class="h-6 w-6" />
                </span>
                <h2 class="mt-4 text-base font-bold text-slate-900">No upcoming sessions in your ward</h2>
                <p class="mt-1 text-sm text-slate-500">Scheduled vaccination sessions for {{ $residentialWard->name }} will appear here.</p>
            </section>
        @endif
    @endif
</div>
@endsection
