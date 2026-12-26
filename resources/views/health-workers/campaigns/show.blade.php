<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">
                    {{ $campaign->campaign_code }} · {{ $assignment->campaignWard->ward->name }}
                </p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $campaign->name }}</h1>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $campaign->disease?->name ?? 'Disease not specified' }}
                    · {{ $campaign->starts_on?->format('M j, Y') }} – {{ $campaign->ends_on?->format('M j, Y') }}
                </p>
            </div>
            <a href="{{ route('role.my-campaigns.index') }}" class="text-sm font-medium text-sky-700 hover:text-sky-900">
                Back to My Campaigns
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @if (session('success'))
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <section class="overflow-hidden rounded-xl border border-sky-100 bg-white shadow-sm" aria-labelledby="assessment-heading">
            <div class="flex flex-col justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-start">
                <div>
                    <h2 id="assessment-heading" class="font-semibold text-slate-900">Campaign Assessment</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Assess the target population for active Campaign Interventions that require an assessment.
                    </p>
                    @if ($assessmentInterventions->isNotEmpty())
                        <p class="mt-2 text-xs text-slate-600">
                            Required:
                            {{ $assessmentInterventions->map(fn ($configuration) => $configuration->intervention?->name ?? 'Unknown Intervention')->join(', ') }}
                        </p>
                    @endif
                </div>

                @if ($canCreateAssessment)
                    <a href="{{ route('role.my-campaigns.assessments.create', ['assignment' => $assignment->campaign_assignment_id]) }}"
                       class="inline-flex w-fit items-center rounded-lg bg-sky-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-sky-800">
                        Create Assessment
                    </a>
                @elseif ($canEditAssessment)
                    <a href="{{ route('role.my-campaigns.assessments.edit', [
                        'assignment' => $assignment->campaign_assignment_id,
                        'assessment' => $latestAssessment->campaign_assessment_id,
                    ]) }}"
                       class="inline-flex w-fit items-center rounded-lg bg-sky-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-sky-800">
                        Edit Draft Assessment
                    </a>
                @elseif ($canReviseAssessment)
                    <a href="{{ route('role.my-campaigns.assessments.edit', [
                        'assignment' => $assignment->campaign_assignment_id,
                        'assessment' => $latestAssessment->campaign_assessment_id,
                    ]) }}"
                       class="inline-flex w-fit items-center rounded-lg bg-sky-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-sky-800">
                        Correct Returned Assessment
                    </a>
                @endif
            </div>

            @if ($assessmentHistory->isEmpty())
                <p class="px-5 py-6 text-sm text-slate-600">
                    {{ $assessmentInterventions->isEmpty()
                        ? 'No active Campaign Interventions currently require an assessment.'
                        : 'No assessment has been started for this Campaign Assignment.' }}
                </p>
            @else
                <ol class="divide-y divide-slate-100">
                    @foreach ($assessmentHistory as $assessment)
                        <li class="px-5 py-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-medium text-slate-900">Revision {{ $assessment->revision }}</h3>
                                <span class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-800">
                                    {{ $assessment->status?->label ?? \Illuminate\Support\Str::headline($assessment->status?->key ?? 'unknown') }}
                                </span>
                            </div>
                            <p class="mt-1 text-sm text-slate-600">
                                {{ $assessment->assessment_date?->format('M j, Y') ?? 'Date not recorded' }}
                                · {{ $assessment->assessment_method ?: 'Method not specified' }}
                                @if ($assessment->submitted_at)
                                    · Submitted {{ $assessment->submitted_at->format('M j, Y g:i A') }}
                                @endif
                            </p>
                            @if ($assessment->assessment_notes)
                                <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $assessment->assessment_notes }}</p>
                            @endif

                            @if ($assessment->interventionEstimates->isNotEmpty())
                                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                    @foreach ($assessment->interventionEstimates as $estimate)
                                        <div class="rounded-lg bg-slate-50 p-3">
                                            <h4 class="text-sm font-semibold text-slate-800">
                                                {{ $estimate->campaignIntervention?->intervention?->name ?? 'Unknown Intervention' }}
                                            </h4>
                                            <p class="mt-1 text-sm text-slate-700">
                                                Estimated target population:
                                                <span class="font-semibold">{{ number_format($estimate->estimated_target_count) }}</span>
                                            </p>
                                            @if ($estimate->findings)
                                                <p class="mt-2 whitespace-pre-line text-xs text-slate-600">
                                                    <span class="font-medium">Findings:</span> {{ $estimate->findings }}
                                                </p>
                                            @endif
                                            @if ($estimate->risk_details)
                                                <p class="mt-2 whitespace-pre-line text-xs text-slate-600">
                                                    <span class="font-medium">Risk details:</span> {{ $estimate->risk_details }}
                                                </p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="mt-3 text-sm text-slate-500">No Intervention estimates saved in this revision.</p>
                            @endif

                            @if ($assessment->review_notes)
                                <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">
                                    <span class="font-medium">Admin review:</span> {{ $assessment->review_notes }}
                                </p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        @if (! $canRecord)
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Activity recording is available after the Campaign has an active approved plan.
            </div>
        @elseif ($recordingOptions->isEmpty())
            <div class="rounded-lg border border-slate-200 bg-white px-5 py-6">
                <h2 class="font-semibold text-slate-900">No recording targets for this Ward</h2>
                <p class="mt-1 text-sm text-slate-600">There are no active Campaign Interventions with approved targets assigned to this Ward.</p>
            </div>
        @else
            <section class="space-y-4" aria-labelledby="activity-entry-heading">
                <div>
                    <h2 id="activity-entry-heading" class="text-lg font-semibold text-slate-900">Record campaign activity</h2>
                    <p class="mt-1 text-sm text-slate-600">Choose the configured recording method for each approved intervention target.</p>
                </div>

                @foreach ($recordingOptions as $option)
                    @php
                        $configuration = $option['configuration'];
                        $target = $option['target'];
                        $intervention = $configuration->intervention;
                    @endphp
                    <article class="rounded-xl border border-sky-100 bg-white p-5 shadow-sm">
                        <div class="flex flex-col justify-between gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center">
                            <div>
                                <h3 class="font-semibold text-slate-900">{{ $intervention->name }}</h3>
                                <p class="text-sm text-slate-600">
                                    {{ ucfirst($configuration->recording_mode) }} recording
                                    · Approved target: {{ number_format($target->target_count) }}
                                </p>
                            </div>
                            <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-800">
                                {{ ucfirst($configuration->recording_mode) }}
                            </span>
                        </div>

                        <form
                            method="POST"
                            action="{{ route('role.my-campaigns.activities.store', ['assignment' => $assignment->campaign_assignment_id]) }}"
                            class="mt-4 space-y-4"
                        >
                            @csrf
                            <input type="hidden" name="recording_type" value="{{ $configuration->recording_mode }}">
                            <input type="hidden" name="campaign_intervention_id" value="{{ $configuration->campaign_intervention_id }}">

                            @if ($configuration->recording_mode === 'individual')
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label for="participant_ref_{{ $configuration->campaign_intervention_id }}" class="mb-1 block text-sm font-medium text-slate-700">
                                            Existing Participant Reference
                                        </label>
                                        <select
                                            id="participant_ref_{{ $configuration->campaign_intervention_id }}"
                                            name="participant_ref"
                                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                        >
                                            <option value="">New participant — generate reference</option>
                                            @foreach ($participantReferences as $participantReference)
                                                <option value="{{ $participantReference }}" @selected(old('participant_ref') === $participantReference)>
                                                    {{ $participantReference }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('participant_ref')
                                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label for="outcome_key_{{ $configuration->campaign_intervention_id }}" class="mb-1 block text-sm font-medium text-slate-700">
                                            Outcome
                                        </label>
                                        <input
                                            id="outcome_key_{{ $configuration->campaign_intervention_id }}"
                                            name="outcome_key"
                                            value="{{ old('outcome_key') }}"
                                            required
                                            maxlength="100"
                                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                            placeholder="e.g. vaccinated, referred"
                                        >
                                        @error('outcome_key')
                                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            @else
                                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                    <div>
                                        <label for="metric_key_{{ $configuration->campaign_intervention_id }}" class="mb-1 block text-sm font-medium text-slate-700">Metric</label>
                                        <input
                                            id="metric_key_{{ $configuration->campaign_intervention_id }}"
                                            name="metric_key"
                                            value="{{ old('metric_key') }}"
                                            required
                                            maxlength="100"
                                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                            placeholder="e.g. people reached"
                                        >
                                        @error('metric_key')
                                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label for="category_{{ $configuration->campaign_intervention_id }}" class="mb-1 block text-sm font-medium text-slate-700">Category (optional)</label>
                                        <input
                                            id="category_{{ $configuration->campaign_intervention_id }}"
                                            name="category"
                                            value="{{ old('category') }}"
                                            maxlength="100"
                                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                        >
                                    </div>
                                    <div>
                                        <label for="unit_{{ $configuration->campaign_intervention_id }}" class="mb-1 block text-sm font-medium text-slate-700">Unit (optional)</label>
                                        <input
                                            id="unit_{{ $configuration->campaign_intervention_id }}"
                                            name="unit"
                                            value="{{ old('unit') }}"
                                            maxlength="50"
                                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                        >
                                    </div>
                                    <div>
                                        <label for="quantity_{{ $configuration->campaign_intervention_id }}" class="mb-1 block text-sm font-medium text-slate-700">Total quantity</label>
                                        <input
                                            id="quantity_{{ $configuration->campaign_intervention_id }}"
                                            name="quantity"
                                            type="number"
                                            min="0"
                                            max="4294967295"
                                            value="{{ old('quantity') }}"
                                            required
                                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                        >
                                        @error('quantity')
                                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            @endif

                            <div>
                                <label for="activity_notes_{{ $configuration->campaign_intervention_id }}" class="mb-1 block text-sm font-medium text-slate-700">Notes (optional)</label>
                                <textarea
                                    id="activity_notes_{{ $configuration->campaign_intervention_id }}"
                                    name="activity_notes"
                                    rows="2"
                                    class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                >{{ old('activity_notes') }}</textarea>
                            </div>

                            @error('recording_type')
                                <p class="text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            @error('campaign_intervention_id')
                                <p class="text-sm text-red-600">{{ $message }}</p>
                            @enderror

                            <button type="submit" class="inline-flex items-center rounded-lg bg-sky-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-sky-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                                Save activity
                            </button>
                        </form>
                    </article>
                @endforeach
            </section>
        @endif

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" aria-labelledby="activity-history-heading">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 id="activity-history-heading" class="font-semibold text-slate-900">Activity history</h2>
            </div>
            @if ($activities->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-slate-600">No campaign activities have been recorded for this assignment.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">
                            <tr>
                                <th class="px-5 py-3">Date</th>
                                <th class="px-5 py-3">Intervention</th>
                                <th class="px-5 py-3">Recorded result</th>
                                <th class="px-5 py-3">Notes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($activities as $activity)
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-3 text-slate-700">{{ $activity->activity_at?->format('M j, Y g:i A') }}</td>
                                    <td class="px-5 py-3 font-medium text-slate-900">{{ $activity->campaignIntervention->intervention->name }}</td>
                                    <td class="px-5 py-3 text-slate-700">
                                        @foreach ($activity->individualRecords as $record)
                                            <div>{{ $record->participant_ref }} · {{ \Illuminate\Support\Str::headline($record->outcome_key) }}</div>
                                        @endforeach
                                        @foreach ($activity->aggregateTallies as $tally)
                                            <div>{{ number_format($tally->quantity) }} {{ $tally->unit }} {{ \Illuminate\Support\Str::headline($tally->metric_key) }}</div>
                                        @endforeach
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">{{ $activity->activity_notes ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
