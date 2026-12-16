@extends('layouts.app')

@php
    $statusKey = strtolower($session->status?->key ?? 'planned');
    $statusLabel = $session->status?->label ?: $session->status?->value ?: \Illuminate\Support\Str::headline($statusKey);
    $creatorName = collect([$session->creator?->first_name, $session->creator?->middle_name, $session->creator?->last_name])->filter()->join(' ');
    $canEdit = (int) $session->created_by_user_id === (int) auth()->id() && $statusKey !== 'completed';
    $canRecordAttendance = $canEdit && $session->session_date?->lte(today());
    $notificationPercent = $session->children_count > 0
        ? min(100, (int) round($session->parents_notified_count / $session->children_count * 100))
        : 0;
    $notificationsRemaining = max(0, $session->children_count - $session->parents_notified_count);
@endphp

@section('title', '')
@section('description', 'View vaccination session details and planned vaccines.')

@section('content')
<section class="mx-auto max-w-5xl space-y-5" aria-labelledby="vaccination-session-details-heading">
    

    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <!-- <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">SES-{{ str_pad((string) $session->session_id, 3, '0', STR_PAD_LEFT) }}</p> -->
            <h2 id="vaccination-session-details-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ $session->session_name }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ $session->village?->name }} · {{ $session->session_date?->format('d M Y') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <span @class([
                'inline-flex rounded-full px-3 py-1.5 text-xs font-semibold',
                'bg-blue-50 text-blue-700' => $statusKey === 'planned',
                'bg-emerald-50 text-emerald-700' => $statusKey === 'completed',
                'bg-slate-100 text-slate-600' => ! in_array($statusKey, ['planned', 'completed'], true),
            ])>{{ $statusLabel }}</span>
            @if ($canEdit)
                <a href="{{ route('role.my-vaccination-sessions.edit', ['session' => $session]) }}" class="btn-primary !py-2">
                    <x-icon name="pencil" class="h-4 w-4" /> Edit Session
                </a>
            @endif
        </div>
    </header>

    <div class="grid gap-3 sm:grid-cols-2">
        <article class="surface-card p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Eligible Children</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">{{ number_format($session->children_count) }}</p>
            <p class="mt-1 text-[10px] text-slate-500">Selected children eligible for the planned vaccines</p>
            <a href="#eligible-children" class="mt-3 inline-flex rounded-md bg-sky-50 px-3 py-1.5 text-[10px] font-semibold text-sky-800 hover:bg-sky-100">View Eligible List <span aria-hidden="true" class="ml-1">→</span></a>
        </article>
        <article class="surface-card p-4" aria-label="Parent notification progress">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold text-slate-800">Parent Notification</p>
                    <p class="mt-2 flex items-baseline gap-2">
                        <span class="text-2xl font-semibold tabular-nums text-emerald-700">{{ number_format($session->parents_notified_count) }} / {{ number_format($session->children_count) }}</span>
                        <span class="text-[10px] text-slate-500">Parents informed</span>
                    </p>
                </div>
                <a href="#eligible-children" class="shrink-0 text-[10px] font-semibold text-sky-800 hover:underline">View List <span aria-hidden="true">→</span></a>
            </div>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="Parents informed" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $notificationPercent }}">
                <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $notificationPercent }}%"></div>
            </div>
            <p class="mt-2 text-[10px] text-slate-500">
                @if ($session->parents_notified_count > 0)
                    {{ number_format($notificationsRemaining) }} {{ \Illuminate\Support\Str::plural('parent', $notificationsRemaining) }} not yet informed
                @else
                    No sent notification records for this session
                @endif
            </p>
        </article>
    </div>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1.15fr)_minmax(16rem,.85fr)]">
        <section class="surface-card overflow-hidden" aria-labelledby="planned-vaccines-heading">
            <div class="border-b border-slate-100 px-5 py-4">
                <h3 id="planned-vaccines-heading" class="text-sm font-semibold text-slate-900">Planned Vaccines</h3>
                <p class="mt-1 text-xs text-slate-500">Planned dose quantities for this session.</p>
            </div>
            @if ($session->vaccines->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($session->vaccines as $item)
                        <div class="flex items-center justify-between gap-4 px-5 py-4">
                            <div>
                                <p class="text-sm font-medium text-slate-800">{{ $item->vaccine?->vaccine_name ?? 'Vaccine unavailable' }}</p>
                                <p class="mt-1 text-xs text-slate-500">Vaccine ID: {{ $item->vaccine_id }}</p>
                            </div>
                            <span class="whitespace-nowrap rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-800">{{ number_format($item->planned_quantity) }} planned doses</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="px-5 py-8 text-center text-sm text-slate-500">No vaccines are linked to this session.</p>
            @endif
        </section>

        <section id="eligible-children" class="surface-card overflow-hidden lg:col-span-2" aria-labelledby="eligible-children-list-heading">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h3 id="eligible-children-list-heading" class="text-sm font-semibold text-slate-900">Eligible Children</h3>
                    <p class="mt-1 text-xs text-slate-500">Children selected for this session's planned vaccines.</p>
                </div>
                <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-800">{{ number_format($session->children_count) }} selected</span>
            </div>
            @if ($session->children->isNotEmpty())
                @if ($canRecordAttendance)
                    <form method="POST" action="{{ route('role.my-vaccination-sessions.attendance', ['session' => $session]) }}">
                        @csrf
                @endif
                <x-input-error :messages="$errors->get('attendance')" class="mx-5 mt-3" />
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[56rem] text-left">
                        <thead>
                            <tr class="table-heading text-[10px] uppercase tracking-wide">
                                <th scope="col" class="px-5 py-3 font-semibold">Child</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Age</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Parent / Guardian</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Attendance</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Due Doses / Records</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($session->children as $sessionChild)
                                @php($child = $sessionChild->child)
                                @php($attendanceKey = 'attendance.'.$sessionChild->getKey())
                                @php($recordedScheduleIds = ($child?->vaccinationRecords ?? collect())->pluck('schedule_id')->filter()->map(fn ($id) => (int) $id)->all())
                                <tr>
                                    <td class="px-5 py-3 text-xs font-medium text-slate-800">{{ $child?->full_name ?? 'Child unavailable' }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-600">{{ $child?->age_label ?? '—' }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-600">{{ $child?->guardian?->full_name ?: $child?->guardian?->user?->name ?: '—' }}</td>
                                    <td class="px-5 py-3">
                                        @if ($canRecordAttendance)
                                            <label class="sr-only" for="attendance-{{ $sessionChild->getKey() }}">Attendance for {{ $child?->full_name }}</label>
                                            <select id="attendance-{{ $sessionChild->getKey() }}" name="attendance[{{ $sessionChild->getKey() }}][status]" required class="input-control min-w-32 !py-2 text-xs">
                                                <option value="">Record attendance</option>
                                                <option value="present" @selected(old($attendanceKey.'.status', $sessionChild->attendanceStatus?->key) === 'present')>Present</option>
                                                <option value="absent" @selected(old($attendanceKey.'.status', $sessionChild->attendanceStatus?->key) === 'absent')>Absent</option>
                                            </select>
                                            <x-input-error :messages="$errors->get($attendanceKey.'.status')" class="mt-1" />
                                        @else
                                            <span @class([
                                                'rounded-full px-2.5 py-1 text-[10px] font-semibold',
                                                'bg-emerald-50 text-emerald-700' => $sessionChild->attendanceStatus?->key === 'present',
                                                'bg-amber-50 text-amber-700' => $sessionChild->attendanceStatus?->key === 'absent',
                                                'bg-slate-100 text-slate-600' => ! in_array($sessionChild->attendanceStatus?->key, ['present', 'absent'], true),
                                            ])>{{ $sessionChild->attendanceStatus?->label ?? 'Not recorded' }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3">
                                        @if (($child?->vaccinationRecords ?? collect())->isNotEmpty())
                                            <div class="mb-2 flex flex-wrap gap-1">
                                                @foreach ($child->vaccinationRecords as $record)
                                                    <span class="rounded-full bg-emerald-50 px-2 py-1 text-[10px] font-medium text-emerald-700">
                                                        {{ $record->vaccine?->vaccine_name ?? 'Vaccine' }}{{ $record->dose_number ? ' · Dose '.$record->dose_number : '' }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                        @if ($canRecordAttendance && $child)
                                            @php($dueSchedules = $child->schedules->filter(fn ($schedule) => ! $schedule->completed_at && ! in_array((int) $schedule->schedule_id, $recordedScheduleIds, true)))
                                            @if ($dueSchedules->isNotEmpty())
                                                <ul class="space-y-1 text-xs text-slate-700">
                                                    @foreach ($dueSchedules as $schedule)
                                                        <li>{{ $schedule->vaccine?->vaccine_name ?? 'Vaccine' }} · Dose {{ $schedule->dose_number }}</li>
                                                    @endforeach
                                                </ul>
                                               
                                            @else
                                               
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($canRecordAttendance)
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4">
                        <p class="text-xs text-slate-500">Mark each child present or absent. Due doses are recorded automatically if present. Absent children enter follow-up due on {{ $session->session_date->format('d M Y') }}.</p>
                        <button type="submit" class="btn-primary !py-2">
                            <x-icon name="save" class="h-4 w-4" /> Save Record
                        </button>
                    </div>
                    </form>
                @elseif ($session->session_date?->isFuture())
                    <p class="border-t border-slate-100 px-5 py-4 text-xs text-slate-500">Attendance can be recorded on or after the scheduled session date.</p>
                @endif
            @else
                <div class="px-5 py-9 text-center">
                    <p class="text-sm font-medium text-slate-700">No eligible children have been selected.</p>
                    <p class="mt-1 text-xs text-slate-500">Edit this session to check schedules and add eligible children.</p>
                </div>
            @endif
        </section>

        <section class="surface-card p-5" aria-labelledby="session-information-heading">
            <h3 id="session-information-heading" class="text-sm font-semibold text-slate-900">Session Information</h3>
            <dl class="mt-4 divide-y divide-slate-100">
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-xs text-slate-500">Village</dt>
                    <dd class="text-right text-xs font-medium text-slate-800">{{ $session->village?->name ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-xs text-slate-500">Location</dt>
                    <dd class="text-right text-xs font-medium text-slate-800">{{ $session->location ?: '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-xs text-slate-500">Date</dt>
                    <dd class="text-right text-xs font-medium text-slate-800">{{ $session->session_date?->format('d M Y') ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-xs text-slate-500">Time</dt>
                    <dd class="text-right text-xs font-medium text-slate-800">{{ $session->start_time ? substr($session->start_time, 0, 5) : '—' }}{{ $session->end_time ? ' – '.substr($session->end_time, 0, 5) : '' }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-xs text-slate-500">Created By</dt>
                    <dd class="text-right text-xs font-medium text-slate-800">{{ $creatorName ?: '—' }}</dd>
                </div>
            </dl>
            @if ($session->notes)
                <div class="mt-3 border-t border-slate-100 pt-4">
                    <h4 class="text-xs font-semibold text-slate-700">Notes</h4>
                    <p class="mt-1 whitespace-pre-line text-xs leading-5 text-slate-600">{{ $session->notes }}</p>
                </div>
            @endif
        </section>
    </div>

    <div class="flex justify-start">
        <a href="{{ route('role.my-vaccination-sessions.index') }}" class="btn-secondary">
            <x-icon name="arrow-left" class="h-4 w-4" /> Back to Sessions
        </a>
    </div>
</section>
@endsection
