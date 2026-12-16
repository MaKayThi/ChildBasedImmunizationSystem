@extends('layouts.app')

@php
    $statusKey = strtolower($session->status?->key ?? 'planned');
    $statusLabel = $session->status?->label ?: $session->status?->value ?: \Illuminate\Support\Str::headline($statusKey);
    $creatorName = collect([$session->creator?->first_name, $session->creator?->middle_name, $session->creator?->last_name])->filter()->join(' ');
    $canEdit = (int) $session->created_by_user_id === (int) auth()->id() && $statusKey !== 'completed';
    $canRecordAttendance = $canEdit && $session->session_date?->lte(today());
    $sessionTypeLabel = $session->session_type === 'routine'
        ? 'Routine milestone'.($session->milestone_age_months !== null ? ' · '.$session->milestone_age_months.' months' : '')
        : 'Catch-up / Mixed-age';
    $vaccineTypeCount = $session->vaccines->count();
    $plannedDoseCount = (int) $session->vaccines->sum('planned_quantity');
@endphp

@section('title', 'Vaccination Session Details')
@section('description', 'Review session details, planned vaccines, and eligible children.')

@section('content')
<section id="session-report" class="mx-auto max-w-6xl space-y-5" aria-labelledby="vaccination-session-details-heading">
    <header class="surface-card flex flex-wrap items-center justify-between gap-4 p-4 sm:p-5">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h2 id="vaccination-session-details-heading" class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">
                    {{ $session->session_name }}
                </h2>
                <span @class([
                    'inline-flex rounded-full px-2.5 py-1 text-[10px] font-semibold',
                    'bg-blue-50 text-blue-700' => $statusKey === 'planned',
                    'bg-emerald-50 text-emerald-700' => $statusKey === 'completed',
                    'bg-slate-100 text-slate-600' => ! in_array($statusKey, ['planned', 'completed'], true),
                ])>{{ $statusLabel }}</span>
            </div>
            <p class="mt-1 text-sm text-slate-500">
                {{ $session->village?->name ?? 'Village unavailable' }} · {{ $session->session_date?->format('d M Y') ?? 'Date not set' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 print:hidden">
            <button type="button" onclick="window.print()" class="btn-secondary !py-2">
                <x-icon name="printer" class="h-4 w-4" /> Print Session Report
            </button>
            @if ($canEdit)
                <a href="{{ route('role.my-vaccination-sessions.edit', ['session' => $session]) }}" class="btn-primary !py-2">
                    <x-icon name="pencil" class="h-4 w-4" /> Edit Session
                </a>
            @endif
        </div>
    </header>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <article class="surface-card flex items-center justify-between gap-3 p-4">
            <div>
                <p class="text-xs font-medium text-slate-500">Eligible Children</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-slate-900">{{ number_format($session->children_count) }}</p>
                <p class="mt-1 text-[10px] text-slate-500">Selected for this session</p>
                <a href="#eligible-children" class="mt-2 inline-flex text-[10px] font-semibold text-sky-700 hover:text-sky-900">View Eligible List <span aria-hidden="true" class="ml-1">→</span></a>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                <x-icon name="users-round" class="h-5 w-5" />
            </span>
        </article>

        <article class="surface-card flex items-center justify-between gap-3 p-4">
            <div>
                <p class="text-xs font-medium text-slate-500">Planned Vaccines</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">
                    {{ $vaccineTypeCount }} {{ \Illuminate\Support\Str::plural('Type', $vaccineTypeCount) }}
                </p>
                <p class="mt-1 text-[10px] text-slate-500">{{ number_format($plannedDoseCount) }} planned doses</p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                <x-icon name="syringe" class="h-5 w-5" />
            </span>
        </article>

        <article class="surface-card flex items-center justify-between gap-3 p-4">
            <div class="min-w-0">
                <p class="text-xs font-medium text-slate-500">Session Type</p>
                <p class="mt-1 truncate text-sm font-semibold text-slate-900">{{ $sessionTypeLabel }}</p>
                <p class="mt-1 truncate text-[10px] text-slate-500">{{ $session->location ?: 'Location not set' }}</p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700">
                <x-icon name="clipboard-list" class="h-5 w-5" />
            </span>
        </article>

        <article class="surface-card flex items-center justify-between gap-3 p-4">
            <div>
                <p class="text-xs font-medium text-slate-500">Schedule</p>
                <p class="mt-1 text-sm font-semibold text-slate-900">{{ $session->session_date?->format('d M Y') ?? 'Date not set' }}</p>
                <p class="mt-1 text-[10px] text-slate-500">
                    {{ $session->start_time ? substr($session->start_time, 0, 5) : 'Time not set' }}{{ $session->end_time ? ' – '.substr($session->end_time, 0, 5) : '' }}
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                <x-icon name="clock" class="h-5 w-5" />
            </span>
        </article>
    </div>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1.75fr)_minmax(17rem,.75fr)]">
        <div class="min-w-0 space-y-5">
            <section class="surface-card overflow-hidden" aria-labelledby="planned-vaccines-heading">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h3 id="planned-vaccines-heading" class="text-sm font-semibold text-slate-900">Planned Vaccines</h3>
                        <p class="mt-1 text-xs text-slate-500">Planned and administered doses for this session.</p>
                    </div>
                    <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-800">
                        {{ $vaccineTypeCount }} {{ \Illuminate\Support\Str::plural('type', $vaccineTypeCount) }}
                    </span>
                </div>

                @if ($session->vaccines->isNotEmpty())
                    <div class="divide-y divide-slate-100">
                        @foreach ($session->vaccines as $item)
                            @php
                                $administeredDoses = $session->children
                                    ->flatMap(fn ($sessionChild) => $sessionChild->child?->vaccinationRecords ?? collect())
                                    ->where('vaccine_id', (int) $item->vaccine_id)
                                    ->count();
                                $plannedDoses = (int) $item->planned_quantity;
                                $progress = $plannedDoses > 0
                                    ? min(100, (int) round($administeredDoses / $plannedDoses * 100))
                                    : 0;
                                $vaccineStatus = $plannedDoses > 0 && $administeredDoses >= $plannedDoses
                                    ? 'Complete'
                                    : ($administeredDoses > 0 ? 'In progress' : 'Ready');
                            @endphp
                            <div class="grid gap-3 px-5 py-4 sm:grid-cols-[minmax(0,1fr)_auto_minmax(5rem,7rem)_auto] sm:items-center">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-50 text-slate-500">
                                        <x-icon name="syringe" class="h-4 w-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-slate-800">{{ $item->vaccine?->vaccine_name ?? 'Vaccine unavailable' }}</p>
                                        <p class="text-[10px] text-slate-500">Vaccine ID: {{ $item->vaccine_id }}</p>
                                    </div>
                                </div>
                                <span class="whitespace-nowrap text-xs font-medium text-slate-700">{{ $plannedDoses }} planned {{ \Illuminate\Support\Str::plural('dose', $plannedDoses) }}</span>
                                <div>
                                    <div class="mb-1 flex justify-between text-[10px] text-slate-500">
                                        <span>Administered</span>
                                        <span>{{ $administeredDoses }} / {{ $plannedDoses }}</span>
                                    </div>
                                    <div class="h-1.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="{{ $item->vaccine?->vaccine_name ?? 'Vaccine' }} administered" aria-valuemin="0" aria-valuemax="{{ $plannedDoses }}" aria-valuenow="{{ min($administeredDoses, $plannedDoses) }}">
                                        <div class="h-full rounded-full bg-teal-600 transition-all" style="width: {{ $progress }}%"></div>
                                    </div>
                                </div>
                                <span @class([
                                    'w-fit rounded-full px-2.5 py-1 text-[10px] font-semibold',
                                    'bg-emerald-50 text-emerald-700' => $vaccineStatus === 'Complete',
                                    'bg-amber-50 text-amber-700' => $vaccineStatus === 'In progress',
                                    'bg-teal-50 text-teal-700' => $vaccineStatus === 'Ready',
                                ])>{{ $vaccineStatus }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="px-5 py-8 text-center text-sm text-slate-500">No vaccines are linked to this session.</p>
                @endif
            </section>

            <section id="eligible-children" x-data="{ childSearch: '' }" class="surface-card overflow-hidden" aria-labelledby="eligible-children-list-heading">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-5">
                    <div>
                        <h3 id="eligible-children-list-heading" class="text-sm font-semibold text-slate-900">
                            Eligible Children <span class="text-slate-500">({{ number_format($session->children_count) }} selected)</span>
                        </h3>
                        <p class="mt-1 text-xs text-slate-500">Record attendance and only the doses actually administered.</p>
                    </div>
                    @if ($session->children->isNotEmpty())
                        <label class="relative w-full sm:max-w-xs print:hidden">
                            <span class="sr-only">Search eligible children</span>
                            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input type="search" x-model.debounce.150ms="childSearch" placeholder="Search children..." class="input-control !pl-9 !py-2 text-xs">
                        </label>
                    @endif
                </div>

                @if ($session->children->isNotEmpty())
                    @if ($canRecordAttendance)
                        <form method="POST" action="{{ route('role.my-vaccination-sessions.attendance', ['session' => $session]) }}">
                            @csrf
                    @endif
                    <x-input-error :messages="$errors->get('attendance')" class="mx-5 mt-3" />
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[48rem] text-left">
                            <thead>
                                <tr class="table-heading text-[10px] uppercase tracking-wide">
                                    <th scope="col" class="px-4 py-3 font-semibold sm:px-5">Child</th>
                                    <th scope="col" class="px-4 py-3 font-semibold sm:px-5">Parent / Guardian</th>
                                    <th scope="col" class="px-4 py-3 font-semibold sm:px-5">Attendance</th>
                                    <th scope="col" class="px-4 py-3 font-semibold sm:px-5">Due Doses &amp; Administration</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($session->children as $sessionChild)
                                    @php
                                        $child = $sessionChild->child;
                                        $attendanceKey = 'attendance.'.$sessionChild->getKey();
                                        $guardianName = $child?->guardian?->full_name ?: $child?->guardian?->user?->name ?: '—';
                                        $childSearchText = \Illuminate\Support\Str::lower(trim(($child?->full_name ?? '').' '.$guardianName));
                                        $recordedScheduleIds = ($child?->vaccinationRecords ?? collect())
                                            ->pluck('schedule_id')
                                            ->filter()
                                            ->map(fn ($id) => (int) $id)
                                            ->all();
                                    @endphp
                                    <tr
                                        x-data="{ attendanceStatus: @js(old($attendanceKey.'.status', $sessionChild->attendanceStatus?->key ?? '')), searchText: @js($childSearchText) }"
                                        x-show="!childSearch.trim() || searchText.includes(childSearch.trim().toLowerCase())"
                                    >
                                        <td class="px-4 py-3 sm:px-5">
                                            <div class="flex items-center gap-3">
                                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-sky-100 text-xs font-semibold text-sky-800">
                                                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($child?->full_name ?? '?', 0, 1)) }}
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="truncate text-xs font-semibold text-slate-800">{{ $child?->full_name ?? 'Child unavailable' }}</p>
                                                    <p class="mt-0.5 text-[10px] text-slate-500">{{ $child?->age_label ?? 'Age unavailable' }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-600 sm:px-5">{{ $guardianName }}</td>
                                        <td class="px-4 py-3 sm:px-5">
                                            @if ($canRecordAttendance)
                                                <span @class([
                                                    'mb-2 inline-flex rounded-full px-2.5 py-1 text-[10px] font-semibold',
                                                    'bg-emerald-50 text-emerald-700' => $sessionChild->attendanceStatus?->key === 'present',
                                                    'bg-amber-50 text-amber-700' => $sessionChild->attendanceStatus?->key === 'absent',
                                                    'bg-slate-100 text-slate-600' => ! in_array($sessionChild->attendanceStatus?->key, ['present', 'absent'], true),
                                                ])>{{ $sessionChild->attendanceStatus?->label ?? 'Pending / Not recorded' }}</span>
                                                <label class="sr-only" for="attendance-{{ $sessionChild->getKey() }}">Attendance for {{ $child?->full_name }}</label>
                                                <select id="attendance-{{ $sessionChild->getKey() }}" name="attendance[{{ $sessionChild->getKey() }}][status]" x-model="attendanceStatus" class="input-control min-w-40 !py-2 text-xs print:hidden">
                                                    <option value="">No change</option>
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
                                                ])>{{ $sessionChild->attendanceStatus?->label ?? 'Pending / Not recorded' }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 sm:px-5">
                                            @if (($child?->vaccinationRecords ?? collect())->isNotEmpty())
                                                <div class="mb-2 flex flex-wrap gap-1">
                                                    @foreach ($child->vaccinationRecords as $record)
                                                        <span class="rounded-full bg-emerald-50 px-2 py-1 text-[10px] font-medium text-emerald-700">
                                                            {{ $record->vaccine?->vaccine_name ?? 'Vaccine' }}{{ $record->dose_number ? ' · Dose '.$record->dose_number : '' }} — Administered and saved
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif

                                            @if ($canRecordAttendance && $child)
                                                @php($dueSchedules = $child->schedules->filter(fn ($schedule) => ! $schedule->completed_at && ! in_array((int) $schedule->schedule_id, $recordedScheduleIds, true)))
                                                @if ($dueSchedules->isNotEmpty())
                                                    <ul class="space-y-1.5">
                                                        @foreach ($dueSchedules as $schedule)
                                                            <li class="flex flex-wrap items-center gap-x-2 gap-y-1 rounded-lg border border-slate-100 px-2.5 py-2">
                                                                <label class="inline-flex min-w-0 flex-1 items-center gap-2 text-xs text-slate-700">
                                                                    <input
                                                                        type="checkbox"
                                                                        name="attendance[{{ $sessionChild->getKey() }}][schedule_ids][]"
                                                                        value="{{ $schedule->schedule_id }}"
                                                                        @checked(in_array((string) $schedule->schedule_id, (array) old($attendanceKey.'.schedule_ids', []), true))
                                                                        :disabled="attendanceStatus !== 'present'"
                                                                        class="rounded border-slate-300 text-sky-700 focus:ring-sky-600 print:hidden"
                                                                    >
                                                                    <span>{{ $schedule->vaccine?->vaccine_name ?? 'Vaccine' }} · Dose {{ $schedule->dose_number }}</span>
                                                                </label>
                                                                <span class="rounded-full bg-teal-50 px-2 py-0.5 text-[10px] font-semibold text-teal-700">Ready</span>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                    <x-input-error :messages="$errors->get($attendanceKey.'.schedule_ids')" class="mt-1" />
                                                @else
                                                    <p class="text-xs text-slate-500">No due doses are available for this child in the session.</p>
                                                @endif
                                            @elseif (! $child)
                                                <p class="text-xs text-slate-500">Child details are unavailable.</p>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($canRecordAttendance)
                        <div class="flex flex-col gap-3 border-t border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                            <p class="max-w-2xl text-xs leading-5 text-slate-500">
                                Unchanged children remain pending. Only explicitly marked Absent children enter follow-up, and stock is deducted only for doses selected as administered.
                            </p>
                            <div class="flex shrink-0 items-center gap-2 print:hidden">
                                <a href="{{ route('role.my-vaccination-sessions.index') }}" class="btn-secondary !py-2">Cancel</a>
                                <button type="submit" class="btn-primary !py-2">
                                    <x-icon name="save" class="h-4 w-4" /> Save Record
                                </button>
                            </div>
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
        </div>

        <aside class="surface-card h-fit p-5" aria-labelledby="session-information-heading">
            <h3 id="session-information-heading" class="text-sm font-semibold text-slate-900">Session Information</h3>
            <dl class="mt-3 divide-y divide-slate-100">
                <div class="flex gap-3 py-3">
                    <x-icon name="clipboard-list" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                    <div class="min-w-0">
                        <dt class="text-[10px] text-slate-500">Session Type</dt>
                        <dd class="mt-0.5 text-xs font-medium text-slate-800">{{ $sessionTypeLabel }}</dd>
                    </div>
                </div>
                <div class="flex gap-3 py-3">
                    <x-icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                    <div class="min-w-0">
                        <dt class="text-[10px] text-slate-500">Village</dt>
                        <dd class="mt-0.5 text-xs font-medium text-slate-800">{{ $session->village?->name ?? '—' }}</dd>
                    </div>
                </div>
                <div class="flex gap-3 py-3">
                    <x-icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                    <div class="min-w-0">
                        <dt class="text-[10px] text-slate-500">Location</dt>
                        <dd class="mt-0.5 text-xs font-medium text-slate-800">{{ $session->location ?: '—' }}</dd>
                    </div>
                </div>
                <div class="flex gap-3 py-3">
                    <x-icon name="calendar-check" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                    <div class="min-w-0">
                        <dt class="text-[10px] text-slate-500">Date</dt>
                        <dd class="mt-0.5 text-xs font-medium text-slate-800">{{ $session->session_date?->format('d M Y') ?? '—' }}</dd>
                    </div>
                </div>
                <div class="flex gap-3 py-3">
                    <x-icon name="clock" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                    <div class="min-w-0">
                        <dt class="text-[10px] text-slate-500">Time</dt>
                        <dd class="mt-0.5 text-xs font-medium text-slate-800">
                            {{ $session->start_time ? substr($session->start_time, 0, 5) : '—' }}{{ $session->end_time ? ' – '.substr($session->end_time, 0, 5) : '' }}
                        </dd>
                    </div>
                </div>
                <div class="flex gap-3 py-3">
                    <x-icon name="user-round" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                    <div class="min-w-0">
                        <dt class="text-[10px] text-slate-500">Created By</dt>
                        <dd class="mt-0.5 text-xs font-medium text-slate-800">{{ $creatorName ?: '—' }}</dd>
                    </div>
                </div>
            </dl>
            @if ($session->notes)
                <div class="mt-2 border-t border-slate-100 pt-4">
                    <h4 class="text-xs font-semibold text-slate-700">Notes</h4>
                    <p class="mt-1 whitespace-pre-line text-xs leading-5 text-slate-600">{{ $session->notes }}</p>
                </div>
            @endif
        </aside>
    </div>

    <div class="print:hidden">
        <a href="{{ route('role.my-vaccination-sessions.index') }}" class="btn-secondary">
            <x-icon name="arrow-left" class="h-4 w-4" /> Back to Sessions
        </a>
    </div>
</section>

<style>
    @media print {
        body * {
            visibility: hidden !important;
        }

        #session-report,
        #session-report * {
            visibility: visible !important;
        }

        #session-report {
            position: absolute;
            inset: 0;
            width: 100%;
            max-width: none;
            margin: 0;
            padding: 0;
        }
    }
</style>
@endsection
