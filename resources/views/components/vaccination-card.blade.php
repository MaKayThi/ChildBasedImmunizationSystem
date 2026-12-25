@props(['child'])

@php
    $age = $child->date_of_birth?->diff(today());
    $ageParts = $age ? collect([
        $age->y ? $age->y.' '.\Illuminate\Support\Str::plural('year', $age->y) : null,
        $age->m ? $age->m.' '.\Illuminate\Support\Str::plural('month', $age->m) : null,
        $age->d ? $age->d.' '.\Illuminate\Support\Str::plural('day', $age->d) : null,
    ])->filter()->implode(', ') : null;
    $ageLabel = $age ? ($ageParts ?: '0 days') : null;

    $ageDetails = static function ($guideline): array {
        if (! $guideline) {
            return ['key' => 'unspecified', 'label' => 'Age not specified', 'sort' => PHP_INT_MAX];
        }

        if ($guideline->recommended_age_days !== null) {
            $days = (int) $guideline->recommended_age_days;

            return [
                'key' => 'days:'.$days,
                'label' => $days === 0 ? 'At birth' : $days.' '.($days === 1 ? 'day' : 'days'),
                'sort' => $days,
            ];
        }

        if ($guideline->recommended_age_months !== null) {
            $months = (int) $guideline->recommended_age_months;
            $years = intdiv($months, 12);
            $remainingMonths = $months % 12;
            $label = $months === 0
                ? 'At birth'
                : ($years === 0
                    ? $months.' '.($months === 1 ? 'month' : 'months')
                    : $years.' '.($years === 1 ? 'year' : 'years').($remainingMonths
                        ? ' '.$remainingMonths.' '.($remainingMonths === 1 ? 'month' : 'months')
                        : ''));

            return [
                'key' => 'months:'.$months,
                'label' => $label,
                'sort' => $months * 30.4375,
            ];
        }

        return ['key' => 'unspecified', 'label' => 'Age not specified', 'sort' => PHP_INT_MAX];
    };

    $makeCardRow = static function ($schedule, $record, $guideline) use ($ageDetails): array {
        $age = $ageDetails($guideline);
        $doseNumber = $schedule?->dose_number ?? $record?->dose_number;

        return [
            'age_key' => $age['key'],
            'age_label' => $age['label'],
            'age_sort' => $age['sort'],
            'vaccine_name' => $schedule?->vaccine?->vaccine_name ?? $record?->vaccine?->vaccine_name ?? 'Vaccine',
            'dose_number' => $doseNumber,
            'dose_sort' => $doseNumber === null ? PHP_INT_MAX : (int) $doseNumber,
            'schedule' => $schedule,
            'record' => $record,
        ];
    };

    $cardRows = $child->schedules->map(
        fn ($schedule) => $makeCardRow($schedule, $schedule->latestRecord, $schedule->guideline)
    );
    $schedulesById = $child->schedules->keyBy('schedule_id');

    foreach ($child->vaccinationRecords as $record) {
        if ($record->schedule_id && $schedulesById->has($record->schedule_id)) {
            continue;
        }

        $matchingRowKey = $record->dose_number === null
            ? false
            : $cardRows->search(fn ($row) => $row['schedule']
                && $row['record'] === null
                && (int) $row['schedule']->vaccine_id === (int) $record->vaccine_id
                && (int) $row['dose_number'] === (int) $record->dose_number);

        if ($matchingRowKey !== false) {
            $matchingRow = $cardRows->get($matchingRowKey);
            $matchingRow['record'] = $record;
            $cardRows->put($matchingRowKey, $matchingRow);

            continue;
        }

        $recordGuidelines = $record->vaccine?->guidelines?->where('dose_number', $record->dose_number) ?? collect();
        $guideline = $recordGuidelines->where('is_active', true)
            ->sortByDesc(fn ($item) => $item->effective_from?->timestamp ?? 0)
            ->first()
            ?? $recordGuidelines->sortByDesc(fn ($item) => $item->effective_from?->timestamp ?? 0)->first();

        $cardRows->push($makeCardRow(null, $record, $guideline));
    }

    $cardRowsByAge = $cardRows
        ->sortBy('age_sort')
        ->groupBy('age_key')
        ->map(fn ($rows) => $rows
            ->sortBy(fn ($row) => mb_strtolower($row['vaccine_name']).'|'.sprintf('%010d', $row['dose_sort']))
            ->values());
@endphp

<article id="vaccination-card" class="overflow-hidden rounded-lg border border-slate-300 bg-white shadow-sm">
    <header class="border-b border-slate-400 bg-sky-50 px-4 py-4 sm:px-6">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-300 pb-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Child Health Record</p>
                <h2 class="mt-1 text-xl font-bold text-slate-900">Vaccination Card</h2>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <p class="text-sm font-semibold text-slate-700">Child ID: CH-{{ str_pad((string) $child->child_id, 3, '0', STR_PAD_LEFT) }}</p>
                <button type="button" onclick="window.print()" class="btn-primary print:hidden">
                    <x-icon name="printer" class="h-4 w-4" /> Print Vaccination Card
                </button>
            </div>
        </div>

        <dl class="mt-3 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <dt class="text-xs font-medium uppercase text-slate-500">Child name</dt>
                <dd class="mt-0.5 font-semibold text-slate-900">{{ $child->full_name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-slate-500">Date of birth</dt>
                <dd class="mt-0.5 font-semibold text-slate-900">
                    {{ $child->date_of_birth?->format('d M Y') ?? 'Not recorded' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-slate-500">Age</dt>
                <dd class="mt-0.5 font-semibold text-slate-900">{{ $ageLabel ? $ageLabel.' old' : 'Not recorded' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-slate-500">Gender</dt>
                <dd class="mt-0.5 font-semibold text-slate-900">{{ $child->sexValue?->label ?? 'Not recorded' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase text-slate-500">Birth weight (lbs)</dt>
                <dd class="mt-0.5 font-semibold text-slate-900">{{ $child->birth_weight !== null ? number_format((float) $child->birth_weight, 2).' lbs' : 'Not recorded' }}</dd>
            </div>
        </dl>
    </header>

    <div class="p-3 sm:p-5">
        <div class="mb-2 flex flex-wrap items-end justify-between gap-2">
            <h3 class="text-sm font-semibold text-slate-900">Vaccination Schedule</h3>
            <p class="text-xs text-slate-500">Dose dates and administration notes</p>
        </div>

        <div class="overflow-x-auto">
            <table class="vaccination-card-table w-full min-w-[900px] table-fixed border-collapse text-left text-xs text-slate-800">
                <colgroup>
                    <col style="width: 12%">
                    <col style="width: 18%">
                    <col style="width: 24%">
                    <col style="width: 14%">
                    <col style="width: 14%">
                    <col style="width: 18%">
                </colgroup>
                <thead>
                    <tr class="bg-sky-100 text-slate-800">
                        <th scope="col" class="border border-slate-400 px-2 py-2 font-semibold">Age group</th>
                        <th scope="col" class="border border-slate-400 px-2 py-2 font-semibold">Vaccine name</th>
                        <th scope="col" class="border border-slate-400 px-2 py-2 font-semibold">Dose / administration information</th>
                        <th scope="col" class="border border-slate-400 px-2 py-2 font-semibold">Scheduled vaccination date</th>
                        <th scope="col" class="border border-slate-400 px-2 py-2 font-semibold">Actual vaccination date</th>
                        <th scope="col" class="border border-slate-400 px-2 py-2 font-semibold">Remarks</th>
                    </tr>
                </thead>
                @forelse ($cardRowsByAge as $ageRows)
                    <tbody class="vaccination-age-group">
                        @foreach ($ageRows as $row)
                            @php($schedule = $row['schedule'])
                            @php($record = $row['record'])
                            <tr>
                                @if ($loop->first)
                                    <td rowspan="{{ $ageRows->count() }}" class="border border-slate-400 bg-sky-50 px-2 py-2 align-top font-semibold">{{ $row['age_label'] }}</td>
                                @endif
                                <td class="border border-slate-400 px-2 py-2 align-top font-medium">{{ $row['vaccine_name'] }}</td>
                                <td class="border border-slate-400 px-2 py-2 align-top">
                                    <p class="font-medium">Dose {{ $row['dose_number'] ?? 'not recorded' }}</p>
                                    @if ($record?->record_source === \App\Models\VaccinationRecord::SOURCE_PARENT_REPORTED_VERIFIED)
                                        <p class="mt-0.5 text-[11px]">Parent-reported; verified by {{ $record->verifiedBy?->name ?? 'Health Worker' }}</p>
                                    @elseif ($record?->record_source === \App\Models\VaccinationRecord::SOURCE_HEALTH_WORKER_REPORTED)
                                        <p class="mt-0.5 text-[11px]">Historical dose recorded by Health Worker during registration</p>
                                    @elseif ($record?->record_source === \App\Models\VaccinationRecord::SOURCE_ADMINISTERED)
                                        <p class="mt-0.5 text-[11px]">Health-worker administered{{ $record->administeredBy?->name ? ': '.$record->administeredBy->name : '' }}</p>
                                    @elseif ($record?->verifiedBy)
                                        <p class="mt-0.5 text-[11px]">Verified by {{ $record->verifiedBy->name }}</p>
                                    @endif
                                </td>
                                <td class="border border-slate-400 px-2 py-2 align-top">{{ $schedule?->due_date?->format('d M Y') ?? '—' }}</td>
                                <td class="border border-slate-400 px-2 py-2 align-top">{{ $record?->administered_at?->format('d M Y') }}</td>
                                <td class="border border-slate-400 px-2 py-2 align-top">
                                    @php($remark = match (true) {
                                        $record || $schedule?->completed_at => 'Completed',
                                        $schedule?->requires_manual_review => 'Manual review required',
                                        ! $schedule || ! $schedule->due_date => 'Schedule date unavailable',
                                        $schedule->due_date->isSameDay(today()) => 'Due',
                                        $schedule->due_date->isPast() => $schedule->isSkippedAt(today()) ? 'Overdue (missed window)' : 'Overdue',
                                        default => 'Upcoming',
                                    })
                                    <span @class([
                                        'inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset',
                                        'bg-emerald-50 text-emerald-700 ring-emerald-200' => $remark === 'Completed',
                                        'bg-violet-50 text-violet-700 ring-violet-200' => $remark === 'Manual review required',
                                        'bg-slate-100 text-slate-700 ring-slate-200' => $remark === 'Schedule date unavailable',
                                        'bg-amber-50 text-amber-800 ring-amber-200' => $remark === 'Due',
                                        'bg-rose-50 text-rose-700 ring-rose-200' => str_starts_with($remark, 'Overdue'),
                                        'bg-sky-50 text-sky-700 ring-sky-200' => $remark === 'Upcoming',
                                    ])>
                                        {{ $remark }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                @empty
                    <tbody>
                        <tr>
                            <td colspan="6" class="border border-slate-400 px-3 py-5 text-center text-slate-600">No vaccination schedules or records are available for this child.</td>
                        </tr>
                    </tbody>
                @endforelse
            </table>
        </div>
    </div>
</article>

<style>
    @page {
        size: A4 landscape;
        margin: 8mm;
    }

    @media print {
        html,
        body {
            background: #fff !important;
            color: #111 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body * {
            visibility: hidden !important;
        }

        #vaccination-card,
        #vaccination-card * {
            visibility: visible !important;
        }

        #vaccination-card {
            position: absolute !important;
            inset: 0 auto auto 0 !important;
            width: 100% !important;
            max-width: none !important;
            margin: 0 !important;
            overflow: visible !important;
            border: 0 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            font-size: 8pt !important;
        }

        #vaccination-card header {
            padding: 3mm 4mm !important;
        }

        #vaccination-card > div {
            padding: 3mm 0 !important;
        }

        #vaccination-card h2 {
            font-size: 14pt !important;
        }

        #vaccination-card h3 {
            margin: 0 0 1mm !important;
        }

        .vaccination-card-table {
            width: 100% !important;
            min-width: 0 !important;
            table-layout: fixed !important;
            font-size: 7.5pt !important;
        }

        .vaccination-card-table th,
        .vaccination-card-table td {
            padding: 1.5mm 1.8mm !important;
            border: 0.25mm solid #555 !important;
            vertical-align: top !important;
        }

        .vaccination-card-table thead {
            display: table-header-group;
        }

        .vaccination-age-group,
        .vaccination-age-group tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .vaccination-card-table thead th {
            background: #dbeafe !important;
            color: #111 !important;
        }
    }
</style>
