<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">
                {{ $campaign->campaign_code }} · {{ $assignment->campaignWard->ward->name }}
            </p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">
                @if ($mode === 'create')
                    Create Campaign Assessment
                @elseif ($mode === 'revision')
                    Correct Returned Assessment
                @else
                    Edit Draft Assessment
                @endif
            </h1>
            <p class="mt-1 text-sm text-slate-600">{{ $campaign->name }}</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl space-y-5 px-4 py-6 sm:px-6 lg:px-8">
        <a href="{{ route('role.my-campaigns.show', ['assignment' => $assignment->campaign_assignment_id]) }}"
           class="text-sm font-medium text-sky-700 hover:text-sky-900">
            Back to Campaign Details
        </a>

        @if ($assessment?->review_notes)
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                <span class="font-semibold">Admin return reason:</span>
                {{ $assessment->review_notes }}
            </div>
        @endif

        <section class="rounded-xl border border-sky-100 bg-white p-5 shadow-sm sm:p-6">
            <p class="mb-5 text-sm text-slate-600">
                Enter an estimate for each active Intervention requiring assessment. You may save a Draft before all estimates are complete; every required estimate must be provided before submission.
            </p>

            <form
                method="POST"
                action="{{ $mode === 'create'
                    ? route('role.my-campaigns.assessments.store', ['assignment' => $assignment->campaign_assignment_id])
                    : route('role.my-campaigns.assessments.update', [
                        'assignment' => $assignment->campaign_assignment_id,
                        'assessment' => $assessment->campaign_assessment_id,
                    ]) }}"
                class="space-y-6"
            >
                @csrf
                @if ($mode !== 'create')
                    @method('PUT')
                @endif

                <x-input-error :messages="$errors->get('assessment')" />
                <x-input-error :messages="$errors->get('estimates')" />

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="assessment_date" class="mb-1 block text-sm font-medium text-slate-700">
                            Assessment Date <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="assessment_date"
                            name="assessment_date"
                            type="date"
                            value="{{ old('assessment_date', $assessment?->assessment_date?->format('Y-m-d') ?? today()->toDateString()) }}"
                            required
                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        >
                        @error('assessment_date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="assessment_method" class="mb-1 block text-sm font-medium text-slate-700">
                            Assessment Method
                        </label>
                        <input
                            id="assessment_method"
                            name="assessment_method"
                            maxlength="100"
                            value="{{ old('assessment_method', $assessment?->assessment_method) }}"
                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        >
                        @error('assessment_method')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="assessment_notes" class="mb-1 block text-sm font-medium text-slate-700">
                            Assessment Notes
                        </label>
                        <textarea
                            id="assessment_notes"
                            name="assessment_notes"
                            rows="3"
                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        >{{ old('assessment_notes', $assessment?->assessment_notes) }}</textarea>
                        @error('assessment_notes')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                @php($savedEstimates = $assessment ? $assessment->interventionEstimates->keyBy('campaign_intervention_id') : collect())
                <div class="space-y-4">
                    <div>
                        <h2 class="font-semibold text-slate-900">Required Intervention Estimates</h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Leave an estimate blank to save this Intervention for later. Findings and risk details require an estimate count.
                        </p>
                    </div>

                    @foreach ($assessmentInterventions as $index => $configuration)
                        @php($savedEstimate = $savedEstimates->get($configuration->campaign_intervention_id))
                        <article class="rounded-lg border border-slate-200 p-4">
                            <h3 class="font-medium text-slate-900">
                                {{ $configuration->intervention?->name ?? 'Unknown Intervention' }}
                            </h3>

                            <input
                                type="hidden"
                                name="estimates[{{ $index }}][campaign_intervention_id]"
                                value="{{ $configuration->campaign_intervention_id }}"
                            >

                            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="estimate_count_{{ $index }}" class="mb-1 block text-sm font-medium text-slate-700">
                                        Estimated Target Population
                                        <span class="font-normal text-slate-500">(required to submit)</span>
                                    </label>
                                    <input
                                        id="estimate_count_{{ $index }}"
                                        name="estimates[{{ $index }}][estimated_target_count]"
                                        type="number"
                                        min="0"
                                        max="4294967295"
                                        value="{{ old('estimates.'.$index.'.estimated_target_count', $savedEstimate?->estimated_target_count) }}"
                                        class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                    >
                                    @error('estimates.'.$index.'.campaign_intervention_id')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                    @error('estimates.'.$index.'.estimated_target_count')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="estimate_findings_{{ $index }}" class="mb-1 block text-sm font-medium text-slate-700">
                                        Findings (optional)
                                    </label>
                                    <textarea
                                        id="estimate_findings_{{ $index }}"
                                        name="estimates[{{ $index }}][findings]"
                                        rows="2"
                                        class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                    >{{ old('estimates.'.$index.'.findings', $savedEstimate?->findings) }}</textarea>
                                    @error('estimates.'.$index.'.findings')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="estimate_risk_{{ $index }}" class="mb-1 block text-sm font-medium text-slate-700">
                                        Risk Details (optional)
                                    </label>
                                    <textarea
                                        id="estimate_risk_{{ $index }}"
                                        name="estimates[{{ $index }}][risk_details]"
                                        rows="2"
                                        class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                    >{{ old('estimates.'.$index.'.risk_details', $savedEstimate?->risk_details) }}</textarea>
                                    @error('estimates.'.$index.'.risk_details')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
                    <a href="{{ route('role.my-campaigns.show', ['assignment' => $assignment->campaign_assignment_id]) }}"
                       class="inline-flex items-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Cancel
                    </a>
                    <button type="submit" name="action" value="draft"
                            class="inline-flex items-center rounded-lg border border-sky-300 px-4 py-2 text-sm font-semibold text-sky-800 hover:bg-sky-50">
                        @if ($mode === 'revision')
                            Save Revision Draft
                        @else
                            Save as Draft
                        @endif
                    </button>
                    <button type="submit" name="action" value="submit"
                            class="inline-flex items-center rounded-lg bg-sky-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-sky-800">
                        @if ($mode === 'revision')
                            Submit Revision
                        @elseif ($mode === 'edit')
                            Submit Assessment
                        @else
                            Submit Assessment
                        @endif
                    </button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
