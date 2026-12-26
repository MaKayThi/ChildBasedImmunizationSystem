@extends('layouts.app')

@section('title', 'Campaign Details')
@section('description', 'Campaign information, interventions, and target areas.')

@section('content')
<section class="space-y-5" aria-labelledby="campaign-details-heading">
    <x-crud.page-heading
        :title="$campaign->name"
        :description="$campaign->campaign_code.' · '.\Illuminate\Support\Str::headline($campaign->campaign_type)"
        :back-url="route('role.campaigns.index')"
        back-label="Campaign List"
    >
        @can('update', $campaign)
            @if ($canEdit)
                <a href="{{ route('role.campaigns.edit', $campaign->getKey()) }}" class="btn-primary">
                    <x-icon name="pencil" class="h-4 w-4" /> Edit Campaign
                </a>
            @endif
        @endcan
    </x-crud.page-heading>

    <x-crud.panel>
        <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-sky-700">Campaign overview</p>
                <h2 id="campaign-details-heading" class="mt-1 text-xl font-semibold tracking-tight text-slate-900">
                    {{ $campaign->campaign_code }}
                </h2>
            </div>
            @php($statusKey = $campaign->status?->key)
            <span @class([
                'inline-flex items-center rounded-full px-3 py-1.5 text-xs font-semibold',
                'bg-sky-50 text-sky-700' => in_array($statusKey, ['planning', 'submitted'], true),
                'bg-emerald-50 text-emerald-700' => in_array($statusKey, ['active', 'approved', 'completed'], true),
                'bg-amber-50 text-amber-700' => $statusKey === 'on_hold',
                'bg-rose-50 text-rose-700' => in_array($statusKey, ['cancelled', 'closed'], true),
                'bg-slate-100 text-slate-700' => ! in_array($statusKey, ['planning', 'submitted', 'active', 'approved', 'completed', 'on_hold', 'cancelled', 'closed'], true),
            ])>
                {{ $campaign->status?->label ?? $campaign->status?->value ?? \Illuminate\Support\Str::headline($statusKey ?? 'unknown') }}
            </span>
        </div>

        <dl class="grid gap-x-8 gap-y-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Campaign Name</dt>
                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $campaign->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Campaign Type</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ \Illuminate\Support\Str::headline($campaign->campaign_type) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Disease</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $campaign->disease?->name ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Campaign Period</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    {{ $campaign->starts_on?->format('d M Y') }} – {{ $campaign->ends_on?->format('d M Y') }}
                </dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Description</dt>
                <dd class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $campaign->description ?: 'No description provided.' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Created</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    {{ $campaign->created_at?->format('d M Y, H:i') ?? '—' }}
                    @if ($campaign->creator?->name)
                        <span class="text-slate-500">by {{ $campaign->creator->name }}</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Last Updated</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $campaign->updated_at?->format('d M Y, H:i') ?? '—' }}</dd>
            </div>
        </dl>
    </x-crud.panel>

    <x-crud.panel>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h3 class="text-base font-semibold text-slate-900">Intervention Configuration</h3>
                <p class="mt-1 text-sm text-slate-500">
                    Select existing active interventions and configure their recording and resource requirements.
                </p>
            </div>
        </div>

        <x-input-error :messages="$errors->get('campaign_intervention')" class="mt-3" />
        <x-input-error :messages="$errors->get('campaign')" class="mt-3" />

        @if ($canAddIntervention)
            @if ($interventionCatalog->isNotEmpty())
                @php($configuredInterventionIds = $interventions->pluck('intervention_id')->map(fn ($id): int => (int) $id)->all())
                <form method="POST"
                      action="{{ route('role.campaigns.interventions.store', ['campaign' => $campaign->getKey()]) }}"
                      class="mt-5 rounded-xl border border-sky-100 bg-sky-50/50 p-4 sm:p-5">
                    @csrf
                    <h4 class="text-sm font-semibold text-slate-900">Add Intervention</h4>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        <div class="space-y-1.5">
                            <label for="new_intervention_id" class="field-label">
                                Intervention <span class="text-rose-600" aria-hidden="true">*</span>
                            </label>
                            <select id="new_intervention_id" name="intervention_id" required class="input-control">
                                <option value="">Select an intervention</option>
                                @foreach ($interventionCatalog as $intervention)
                                    @php($alreadyConfigured = in_array((int) $intervention->intervention_id, $configuredInterventionIds, true))
                                    <option value="{{ $intervention->intervention_id }}"
                                        @selected((string) old('intervention_id') === (string) $intervention->intervention_id)
                                        @disabled($alreadyConfigured)>
                                        {{ $intervention->name }}{{ $alreadyConfigured ? ' (Already configured)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('intervention_id')" />
                        </div>

                        <div class="space-y-1.5">
                            <label for="new_recording_mode" class="field-label">
                                Recording Mode <span class="text-rose-600" aria-hidden="true">*</span>
                            </label>
                            <select id="new_recording_mode" name="recording_mode" required class="input-control">
                                <option value="">Select a recording mode</option>
                                @foreach (['individual', 'aggregate'] as $recordingMode)
                                    <option value="{{ $recordingMode }}" @selected(old('recording_mode') === $recordingMode)>
                                        {{ \Illuminate\Support\Str::headline($recordingMode) }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('recording_mode')" />
                        </div>

                        <div class="space-y-1.5">
                            <label for="new_protocol_reference" class="field-label">Protocol Reference</label>
                            <input id="new_protocol_reference" name="protocol_reference" type="text"
                                   value="{{ old('protocol_reference') }}" maxlength="255" class="input-control">
                            <x-input-error :messages="$errors->get('protocol_reference')" />
                        </div>

                        <div class="space-y-1.5">
                            <label for="new_protocol_version" class="field-label">Protocol Version</label>
                            <input id="new_protocol_version" name="protocol_version" type="text"
                                   value="{{ old('protocol_version') }}" maxlength="100" class="input-control">
                            <x-input-error :messages="$errors->get('protocol_version')" />
                        </div>

                        <div class="space-y-2 sm:col-span-2 xl:col-span-1">
                            <span class="field-label">Requirements</span>
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="hidden" name="assessment_required" value="0">
                                <input type="checkbox" name="assessment_required" value="1"
                                       @checked(old('assessment_required')) class="rounded border-slate-300 text-sky-700 focus:ring-sky-600">
                                Assessment required
                            </label>
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="hidden" name="resource_required" value="0">
                                <input type="checkbox" name="resource_required" value="1"
                                       @checked(old('resource_required')) class="rounded border-slate-300 text-sky-700 focus:ring-sky-600">
                                Resources required
                            </label>
                            <input type="hidden" name="is_active" value="0">
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="is_active" value="1"
                                       @checked(old('is_active', true)) class="rounded border-slate-300 text-sky-700 focus:ring-sky-600">
                                Active
                            </label>
                        </div>
                    </div>

                    <div class="mt-4 flex justify-end">
                        <button type="submit" class="btn-primary">
                            <x-icon name="plus" class="h-4 w-4" /> Add Intervention
                        </button>
                    </div>
                </form>
            @else
                <x-crud.empty-state
                    class="mt-4 !px-3 !py-7"
                    icon="clipboard-list"
                    title="No active interventions available"
                    description="There are no active records in the existing Intervention catalog to configure."
                />
            @endif
        @else
            <p class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                @if ($canConfigure)
                    Intervention configuration is locked after a Plan has been approved.
                @else
                    Intervention configuration is available only while the Campaign is Draft or Planning.
                @endif
            </p>
        @endif

        @if ($interventions->isNotEmpty())
            <div class="mt-5 space-y-4">
                @foreach ($interventions as $configuration)
                    <article class="rounded-xl border border-slate-200 p-4 sm:p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h4 class="font-semibold text-slate-900">
                                    {{ $configuration->intervention?->name ?? 'Unknown intervention' }}
                                </h4>
                                <p class="mt-1 text-sm text-slate-500">
                                    {{ \Illuminate\Support\Str::headline($configuration->recording_mode) }}
                                    · {{ $configuration->is_active ? 'Active' : 'Inactive' }}
                                </p>
                            </div>
                        </div>

                        @if (in_array((int) $configuration->campaign_intervention_id, $editableCampaignInterventionIds, true))
                            <form method="POST"
                                  action="{{ route('role.campaigns.interventions.update', [
                                      'campaign' => $campaign->getKey(),
                                      'campaignIntervention' => $configuration->campaign_intervention_id,
                                  ]) }}"
                                  class="mt-4 grid gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2 xl:grid-cols-3">
                                @csrf
                                @method('PATCH')
                                <div class="space-y-1.5">
                                    <label for="recording_mode_{{ $configuration->campaign_intervention_id }}" class="field-label">Recording Mode</label>
                                    <select id="recording_mode_{{ $configuration->campaign_intervention_id }}" name="recording_mode" required class="input-control">
                                        @foreach (['individual', 'aggregate'] as $recordingMode)
                                            <option value="{{ $recordingMode }}" @selected($configuration->recording_mode === $recordingMode)>
                                                {{ \Illuminate\Support\Str::headline($recordingMode) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('recording_mode')" />
                                </div>

                                <div class="space-y-1.5">
                                    <label for="protocol_reference_{{ $configuration->campaign_intervention_id }}" class="field-label">Protocol Reference</label>
                                    <input id="protocol_reference_{{ $configuration->campaign_intervention_id }}" name="protocol_reference" type="text"
                                           value="{{ $configuration->protocol_reference }}" maxlength="255" class="input-control">
                                    <x-input-error :messages="$errors->get('protocol_reference')" />
                                </div>

                                <div class="space-y-1.5">
                                    <label for="protocol_version_{{ $configuration->campaign_intervention_id }}" class="field-label">Protocol Version</label>
                                    <input id="protocol_version_{{ $configuration->campaign_intervention_id }}" name="protocol_version" type="text"
                                           value="{{ $configuration->protocol_version }}" maxlength="100" class="input-control">
                                    <x-input-error :messages="$errors->get('protocol_version')" />
                                </div>

                                <div class="space-y-2 sm:col-span-2 xl:col-span-3">
                                    <span class="field-label">Requirements and Status</span>
                                    <div class="flex flex-wrap gap-x-6 gap-y-2">
                                        <label class="flex items-center gap-2 text-sm text-slate-700">
                                            <input type="hidden" name="assessment_required" value="0">
                                            <input type="checkbox" name="assessment_required" value="1"
                                                   @checked($configuration->assessment_required) class="rounded border-slate-300 text-sky-700 focus:ring-sky-600">
                                            Assessment required
                                        </label>
                                        <label class="flex items-center gap-2 text-sm text-slate-700">
                                            <input type="hidden" name="resource_required" value="0">
                                            <input type="checkbox" name="resource_required" value="1"
                                                   @checked($configuration->resource_required) class="rounded border-slate-300 text-sky-700 focus:ring-sky-600">
                                            Resources required
                                        </label>
                                        <input type="hidden" name="is_active" value="0">
                                        <label class="flex items-center gap-2 text-sm text-slate-700">
                                            <input type="checkbox" name="is_active" value="1"
                                                   @checked($configuration->is_active) class="rounded border-slate-300 text-sky-700 focus:ring-sky-600">
                                            Active
                                        </label>
                                    </div>
                                </div>

                                <div class="flex flex-wrap justify-end gap-2 sm:col-span-2 xl:col-span-3">
                                    <button type="submit" class="btn-secondary">
                                        <x-icon name="check" class="h-4 w-4" /> Save Configuration
                                    </button>
                                </div>
                            </form>
                            <div class="flex justify-end">
                                    <form method="POST"
                                          action="{{ route('role.campaigns.interventions.destroy', [
                                              'campaign' => $campaign->getKey(),
                                              'campaignIntervention' => $configuration->campaign_intervention_id,
                                          ]) }}"
                                          onsubmit="return confirm('Remove this intervention configuration?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-secondary border-rose-200 text-rose-700 hover:bg-rose-50">
                                            Remove
                                        </button>
                                    </form>
                            </div>
                        @else
                            <dl class="mt-4 grid gap-3 border-t border-slate-100 pt-4 text-sm sm:grid-cols-3">
                                <div>
                                    <dt class="text-xs uppercase tracking-wide text-slate-500">Assessment Required</dt>
                                    <dd class="mt-1 text-slate-800">{{ $configuration->assessment_required ? 'Yes' : 'No' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs uppercase tracking-wide text-slate-500">Resources Required</dt>
                                    <dd class="mt-1 text-slate-800">{{ $configuration->resource_required ? 'Yes' : 'No' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs uppercase tracking-wide text-slate-500">Protocol</dt>
                                    <dd class="mt-1 text-slate-800">
                                        {{ $configuration->protocol_reference ?: '—' }}
                                        @if ($configuration->protocol_version)
                                            <span class="text-slate-500">· {{ $configuration->protocol_version }}</span>
                                        @endif
                                    </dd>
                                </div>
                            </dl>
                            @if ($canConfigure)
                                <p class="mt-3 text-xs text-amber-700">
                                    @if (! $canAddIntervention)
                                        Changes are locked after a Plan has been approved.
                                    @else
                                        Changes are locked because this Intervention has historical Campaign records.
                                    @endif
                                </p>
                            @endif
                        @endif
                    </article>
                @endforeach
            </div>
        @else
            <x-crud.empty-state
                class="mt-5 !px-3 !py-7"
                icon="clipboard-list"
                title="No interventions configured"
                description="Add one or more interventions from the existing catalog to define this Campaign's activities."
            />
        @endif
    </x-crud.panel>

    <x-crud.panel>
        <div>
            <h3 class="text-base font-semibold text-slate-900">Campaign Ward Configuration</h3>
            <p class="mt-1 text-sm text-slate-500">
                Add target areas from the existing Ward catalog. Select a Township to load its Wards.
            </p>
        </div>

        <x-input-error :messages="$errors->get('campaign_ward')" class="mt-3" />

        @if ($canConfigure)
            <form method="POST"
                  action="{{ route('role.campaigns.wards.store', ['campaign' => $campaign->getKey()]) }}"
                  class="mt-5 grid gap-4 rounded-xl border border-sky-100 bg-sky-50/50 p-4 sm:grid-cols-2 sm:p-5">
                @csrf
                <div class="space-y-1.5">
                    <label for="campaign_ward_township_id" class="field-label">
                        Township <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <select id="campaign_ward_township_id" name="township_id" required class="input-control">
                        <option value="">Select a Township</option>
                        @foreach ($townships as $township)
                            <option value="{{ $township->id }}"
                                @selected((string) old('township_id') === (string) $township->id)>
                                {{ $township->name }}
                                @if ($township->district?->name)
                                    — {{ $township->district->name }}
                                @endif
                                @if ($township->district?->state?->name)
                                    , {{ $township->district->state->name }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('township_id')" />
                </div>

                <div class="space-y-1.5">
                    <label for="campaign_ward_id" class="field-label">
                        Ward <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <select id="campaign_ward_id" name="ward_id" required class="input-control" disabled>
                        <option value="">Select a Township first</option>
                    </select>
                    <p id="campaign-ward-help" class="text-xs text-slate-500">
                        Wards and villages in the selected Township will appear here.
                    </p>
                    <x-input-error :messages="$errors->get('ward_id')" />
                </div>

                <div class="flex justify-end sm:col-span-2">
                    <button type="submit" class="btn-primary">
                        <x-icon name="plus" class="h-4 w-4" /> Add Ward
                    </button>
                </div>
            </form>
        @else
            <p class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Ward configuration is available only while the Campaign is Draft or Planning.
            </p>
        @endif

        @if ($wards->isNotEmpty())
            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[620px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100 uppercase tracking-wide">
                            <th scope="col" class="px-3 py-3 font-semibold">Ward</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Township</th>
                            <th scope="col" class="px-3 py-3 font-semibold">District / State</th>
                            @if ($canConfigure)
                                <th scope="col" class="px-3 py-3 text-right font-semibold">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($wards as $campaignWard)
                            <tr>
                                <td class="px-3 py-3 text-sm font-medium text-slate-800">
                                    {{ $campaignWard->ward?->name ?? 'Unknown Ward' }}
                                    @if ($campaignWard->ward?->name_local)
                                        <span class="text-slate-500">({{ $campaignWard->ward->name_local }})</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-sm text-slate-600">
                                    {{ $campaignWard->ward?->township?->name ?? '—' }}
                                </td>
                                <td class="px-3 py-3 text-sm text-slate-600">
                                    {{ $campaignWard->ward?->township?->district?->name ?? '—' }}
                                    @if ($campaignWard->ward?->township?->district?->state?->name)
                                        / {{ $campaignWard->ward->township->district->state->name }}
                                    @endif
                                </td>
                                @if ($canConfigure)
                                    <td class="px-3 py-3 text-right">
                                        @if (in_array((int) $campaignWard->campaign_ward_id, $removableCampaignWardIds, true))
                                            <form method="POST"
                                                  action="{{ route('role.campaigns.wards.destroy', [
                                                      'campaign' => $campaign->getKey(),
                                                      'campaignWard' => $campaignWard->campaign_ward_id,
                                                  ]) }}"
                                                  onsubmit="return confirm('Remove this Ward from the Campaign?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-secondary border-rose-200 text-rose-700 hover:bg-rose-50">
                                                    Remove
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-amber-700">Locked by Campaign history</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-crud.empty-state
                class="mt-5 !px-3 !py-7"
                icon="map"
                title="No campaign wards assigned"
                description="Add target areas from the existing Ward catalog to define the Campaign scope."
            />
        @endif
    </x-crud.panel>

    <x-crud.panel>
        <h3 class="text-base font-semibold text-slate-900">Campaign Assignments</h3>
        <p class="mt-1 text-sm text-slate-500">
            Assignments are Campaign-specific. Routine Ward assignments only suggest a Health Worker and never grant Campaign access.
        </p>

        @if ($canAssignHealthWorkers && $wards->isNotEmpty())
            <form
                method="POST"
                action="{{ route('role.campaigns.assignments.store', ['campaign' => $campaign->campaign_id]) }}"
                class="mt-4 space-y-4 rounded-xl border border-sky-100 bg-sky-50/60 p-4"
            >
                @csrf
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="campaign_assignment_ward_id" class="field-label">Campaign Ward</label>
                        <select
                            id="campaign_assignment_ward_id"
                            name="campaign_ward_id"
                            required
                            class="input-control"
                        >
                            <option value="">Select a Campaign Ward</option>
                            @foreach ($wards as $campaignWard)
                                <option
                                    value="{{ $campaignWard->campaign_ward_id }}"
                                    data-ward-id="{{ $campaignWard->ward_id }}"
                                    @selected((string) old('campaign_ward_id') === (string) $campaignWard->campaign_ward_id)
                                >
                                    {{ $campaignWard->ward?->name ?? 'Unknown Ward' }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('campaign_ward_id')" />
                    </div>

                    <div>
                        <label for="campaign_assignment_health_worker_id" class="field-label">Active Health Worker</label>
                        <select
                            id="campaign_assignment_health_worker_id"
                            name="health_worker_id"
                            required
                            class="input-control"
                        >
                            <option value="">Select an active Health Worker</option>
                            @foreach ($activeHealthWorkers as $healthWorker)
                                <option
                                    value="{{ $healthWorker->id }}"
                                    @selected((string) old('health_worker_id') === (string) $healthWorker->id)
                                >
                                    {{ $healthWorker->name }}
                                </option>
                            @endforeach
                        </select>
                        <p id="routine-assignment-suggestion" class="mt-1 text-xs text-slate-600" aria-live="polite">
                            Select a Campaign Ward to see its current routine assignment suggestion.
                        </p>
                        <x-input-error :messages="$errors->get('health_worker_id')" />
                    </div>

                    <div>
                        <label for="campaign_assignment_at" class="field-label">Assignment Start (optional)</label>
                        <input
                            id="campaign_assignment_at"
                            name="assigned_at"
                            type="datetime-local"
                            value="{{ old('assigned_at') }}"
                            class="input-control"
                        >
                        <x-input-error :messages="$errors->get('assigned_at')" />
                    </div>

                    <div>
                        <label for="campaign_assignment_ending_reason" class="field-label">Reassignment Reason (optional)</label>
                        <input
                            id="campaign_assignment_ending_reason"
                            name="ending_reason"
                            value="{{ old('ending_reason') }}"
                            maxlength="5000"
                            class="input-control"
                        >
                        <p class="mt-1 text-xs text-slate-500">Used only when this replaces an existing Campaign Assignment.</p>
                        <x-input-error :messages="$errors->get('ending_reason')" />
                    </div>
                </div>

                <div id="campaign-reassignment-warning" class="hidden rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900" role="status"></div>
                <label for="confirm_campaign_assignment" class="flex items-start gap-2 text-sm text-slate-700">
                    <input
                        id="confirm_campaign_assignment"
                        name="confirm_assignment"
                        type="checkbox"
                        value="1"
                        required
                        @checked(old('confirm_assignment'))
                        class="mt-0.5 rounded border-slate-300 text-sky-700 focus:ring-sky-600"
                    >
                    <span>I confirm that the selected Health Worker should be assigned to this Campaign Ward.</span>
                </label>
                <x-input-error :messages="$errors->get('confirm_assignment')" />
                <button type="submit" class="btn-primary">
                    <x-icon name="users-round" class="h-4 w-4" /> Assign Health Worker
                </button>
            </form>
        @elseif ($canAssignHealthWorkers)
            <p class="mt-4 rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-600">
                Add a Campaign Ward before assigning a Health Worker.
            </p>
        @else
            <p class="mt-4 rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-600">
                New or replacement Campaign Assignments are available only while the Campaign is Draft, Planning, or Active.
            </p>
        @endif

        @if ($assignments->isNotEmpty())
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[900px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100 uppercase tracking-wide">
                            <th scope="col" class="px-3 py-3 font-semibold">Health Worker</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Ward</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Assignment Version</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Assigned</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Ended / Reason</th>
                            <th scope="col" class="px-3 py-3 font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($assignments as $assignment)
                            <tr>
                                <td class="px-3 py-3 text-sm font-medium text-slate-800">
                                    {{ $assignment->healthWorker?->name ?? 'Unknown Health Worker' }}
                                </td>
                                <td class="px-3 py-3 text-sm text-slate-600">
                                    {{ $assignment->campaignWard?->ward?->name ?? 'Unknown Ward' }}
                                </td>
                                <td class="px-3 py-3 text-sm text-slate-600">{{ $assignment->assignment_version }}</td>
                                <td class="px-3 py-3 text-sm text-slate-600">
                                    {{ $assignment->status?->label ?? $assignment->status?->value ?? 'Unknown' }}
                                </td>
                                <td class="px-3 py-3 text-sm text-slate-600">{{ $assignment->assigned_at?->format('d M Y H:i') ?? '—' }}</td>
                                <td class="px-3 py-3 text-sm text-slate-600">
                                    {{ $assignment->ended_at?->format('d M Y H:i') ?? '—' }}
                                    @if ($assignment->ending_reason)
                                        <span class="block text-xs text-slate-500">{{ $assignment->ending_reason }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-sm text-slate-600">
                                    @if ($assignment->ended_at === null && $assignment->status?->key === 'active')
                                        <form
                                            method="POST"
                                            action="{{ route('role.campaigns.assignments.end', ['campaign' => $campaign->campaign_id, 'assignment' => $assignment->campaign_assignment_id]) }}"
                                            class="space-y-2"
                                        >
                                            @csrf
                                            <input type="text" name="ending_reason" maxlength="5000" placeholder="Reason (optional)" class="input-control">
                                            <label class="flex items-start gap-2 text-xs text-slate-600">
                                                <input type="checkbox" name="confirm_ending" value="1" required class="mt-0.5 rounded border-slate-300 text-sky-700 focus:ring-sky-600">
                                                <span>Confirm ending this Campaign Assignment.</span>
                                            </label>
                                            <x-input-error :messages="$errors->get('confirm_ending')" />
                                            <x-input-error :messages="$errors->get('assignment')" />
                                            <button type="submit" class="text-xs font-semibold text-rose-700 hover:text-rose-900">
                                                End Assignment
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-500">History retained</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-crud.empty-state
                class="mt-3 !px-3 !py-8"
                icon="users-round"
                title="No Health Workers assigned"
                description="Campaign assignments can be created in a later Campaign step."
            />
        @endif
    </x-crud.panel>

    <x-crud.panel>
        <div>
            <h3 class="text-base font-semibold text-slate-900">Campaign Assessments</h3>
            <p class="mt-1 text-sm text-slate-500">
                Review Health Worker submissions and retain revision history by Campaign Ward and Intervention.
                Approved estimates are available for Campaign Planning.
            </p>
        </div>

        @if ($assessmentGroups->isNotEmpty())
            <div class="mt-5 space-y-5">
                @foreach ($assessmentGroups as $wardGroup)
                    <section class="rounded-xl border border-slate-200 p-4 sm:p-5">
                        <h4 class="font-semibold text-slate-900">
                            {{ $wardGroup['ward']->ward?->name ?? 'Unknown Ward' }}
                        </h4>

                        <div class="mt-4 space-y-4">
                            @foreach ($wardGroup['interventions'] as $assessmentEntries)
                                @php($firstEntry = $assessmentEntries->first())
                                <div class="rounded-lg border border-slate-100 bg-slate-50/70 p-3 sm:p-4">
                                    <h5 class="text-sm font-semibold text-slate-800">
                                        {{ $firstEntry['interventionName'] ?? 'Assessment without intervention estimates' }}
                                    </h5>

                                    <div class="mt-3 space-y-3">
                                        @foreach ($assessmentEntries as $entry)
                                            @php($assessment = $entry['assessment'])
                                            @php($assessmentId = (int) $assessment->campaign_assessment_id)
                                            @php($assessmentStatus = $assessment->status?->key)
                                            @php($canReviewAssessment = $assessmentStatus === 'submitted'
                                                && in_array($assessmentId, $latestAssessmentIds, true))

                                            <details class="rounded-lg border border-slate-200 bg-white p-3">
                                                <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2 text-sm">
                                                    <span class="font-medium text-slate-800">
                                                        Revision {{ $assessment->revision }}
                                                        · {{ $assessment->assessment_date?->format('d M Y') ?? 'Date not recorded' }}
                                                    </span>
                                                    <span class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-medium text-sky-700">
                                                        {{ $assessment->status?->label ?? \Illuminate\Support\Str::headline($assessmentStatus ?? 'unknown') }}
                                                    </span>
                                                </summary>

                                                <dl class="mt-4 grid gap-3 border-t border-slate-100 pt-3 sm:grid-cols-2">
                                                    <div>
                                                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Health Worker</dt>
                                                        <dd class="mt-1 text-sm text-slate-800">
                                                            {{ $assessment->campaignAssignment?->healthWorker?->name ?? 'Unknown Health Worker' }}
                                                            · Assignment {{ $assessment->campaignAssignment?->assignment_version ?? '—' }}
                                                        </dd>
                                                    </div>
                                                    <div>
                                                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Assessment Method</dt>
                                                        <dd class="mt-1 text-sm text-slate-800">{{ $assessment->assessment_method ?: '—' }}</dd>
                                                    </div>
                                                    <div>
                                                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Submitted</dt>
                                                        <dd class="mt-1 text-sm text-slate-800">
                                                            {{ $assessment->submitted_at?->format('d M Y, H:i') ?? '—' }}
                                                            @if ($assessment->submittedBy?->name)
                                                                by {{ $assessment->submittedBy->name }}
                                                            @endif
                                                        </dd>
                                                    </div>
                                                    <div>
                                                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Reviewed</dt>
                                                        <dd class="mt-1 text-sm text-slate-800">
                                                            {{ $assessment->reviewed_at?->format('d M Y, H:i') ?? '—' }}
                                                            @if ($assessment->reviewedBy?->name)
                                                                by {{ $assessment->reviewedBy->name }}
                                                            @endif
                                                        </dd>
                                                    </div>
                                                    <div class="sm:col-span-2">
                                                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Assessment Notes</dt>
                                                        <dd class="mt-1 whitespace-pre-line text-sm text-slate-700">
                                                            {{ $assessment->assessment_notes ?: 'No notes provided.' }}
                                                        </dd>
                                                    </div>
                                                </dl>

                                                @if ($entry['estimate'])
                                                    <div class="mt-4 rounded-lg bg-sky-50/70 p-3">
                                                        <p class="text-xs font-semibold uppercase tracking-wide text-sky-800">
                                                            {{ $assessmentStatus === 'approved' ? 'Approved Target Estimate' : 'Estimated Target Population' }}
                                                        </p>
                                                        <p class="mt-1 text-lg font-semibold text-slate-900">
                                                            {{ number_format($entry['estimate']->estimated_target_count) }}
                                                        </p>
                                                        @if ($entry['estimate']->findings)
                                                            <p class="mt-2 whitespace-pre-line text-sm text-slate-700">
                                                                <span class="font-medium">Findings:</span> {{ $entry['estimate']->findings }}
                                                            </p>
                                                        @endif
                                                        @if ($entry['estimate']->risk_details)
                                                            <p class="mt-2 whitespace-pre-line text-sm text-slate-700">
                                                                <span class="font-medium">Risk details:</span> {{ $entry['estimate']->risk_details }}
                                                            </p>
                                                        @endif
                                                    </div>
                                                @endif

                                                @if ($assessment->review_notes)
                                                    <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">
                                                        <span class="font-medium">Review notes:</span>
                                                        {{ $assessment->review_notes }}
                                                    </p>
                                                @endif

                                                @if ($canReviewAssessment && $entry['showReviewActions'])
                                                    <div class="mt-4 flex flex-wrap items-start gap-3 border-t border-slate-100 pt-4">
                                                        <form method="POST"
                                                              action="{{ route('role.campaigns.assessments.review', [
                                                                  'campaign' => $campaign->getKey(),
                                                                  'assessment' => $assessmentId,
                                                              ]) }}">
                                                            @csrf
                                                            <input type="hidden" name="decision" value="approved">
                                                            <button type="submit" class="btn-primary">
                                                                Approve Assessment
                                                            </button>
                                                        </form>

                                                        <form method="POST"
                                                              action="{{ route('role.campaigns.assessments.review', [
                                                                  'campaign' => $campaign->getKey(),
                                                                  'assessment' => $assessmentId,
                                                              ]) }}"
                                                              class="min-w-0 flex-1 space-y-2 sm:min-w-72">
                                                            @csrf
                                                            <input type="hidden" name="decision" value="returned">
                                                            <input type="hidden" name="assessment_id" value="{{ $assessmentId }}">
                                                            <label for="review_notes_{{ $assessmentId }}" class="field-label">
                                                                Reason for return <span class="text-rose-600" aria-hidden="true">*</span>
                                                            </label>
                                                            <textarea id="review_notes_{{ $assessmentId }}"
                                                                      name="review_notes"
                                                                      rows="2"
                                                                      required
                                                                      class="input-control">{{ (string) old('assessment_id') === (string) $assessmentId ? old('review_notes') : '' }}</textarea>
                                                            @if ((string) old('assessment_id') === (string) $assessmentId)
                                                                <x-input-error :messages="$errors->get('review_notes')" />
                                                            @endif
                                                            <button type="submit" class="btn-secondary border-amber-300 text-amber-800 hover:bg-amber-50">
                                                                Return for Correction
                                                            </button>
                                                        </form>
                                                    </div>
                                                @endif
                                            </details>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @else
            <x-crud.empty-state
                class="mt-5 !px-3 !py-7"
                icon="clipboard-check"
                title="No Campaign Assessments submitted"
                description="Assessment submissions from assigned Health Workers will appear here for review."
            />
        @endif
    </x-crud.panel>
</section>

@if ($canConfigure)
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const townshipSelect = document.getElementById('campaign_ward_township_id');
            const wardSelect = document.getElementById('campaign_ward_id');
            const help = document.getElementById('campaign-ward-help');
            const routeTemplate = @json(route('address-locations.wards', ['township' => '__TOWNSHIP__']));
            const existingWardIds = new Set(@json($wards->pluck('ward_id')->map(fn ($id): string => (string) $id)->values()));
            const selectedWardId = @json((string) old('ward_id', ''));
            let selectedTownship = townshipSelect.value;

            async function loadWards(townshipId, preferredWardId = '') {
                wardSelect.replaceChildren(new Option('Loading Wards...', ''));
                wardSelect.disabled = true;
                help.textContent = 'Loading Wards for the selected Township...';

                try {
                    const url = routeTemplate.replace('__TOWNSHIP__', encodeURIComponent(townshipId));
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });

                    if (!response.ok) {
                        throw new Error(`Could not load Wards (HTTP ${response.status}). Please try again.`);
                    }

                    const wards = await response.json();
                    if (townshipId !== townshipSelect.value) {
                        return;
                    }

                    wardSelect.replaceChildren(new Option('Select a Ward', ''));
                    const counts = new Map();
                    const options = wards.map((ward) => {
                        const baseLabel = ward.name_local
                            ? `${ward.name} (${ward.name_local})`
                            : ward.name;
                        const occurrence = (counts.get(baseLabel) || 0) + 1;
                        counts.set(baseLabel, occurrence);

                        return {
                            id: String(ward.id),
                            label: occurrence === 1 ? baseLabel : `${baseLabel} (${occurrence})`,
                        };
                    });

                    options.forEach((ward) => {
                        const option = new Option(ward.label, ward.id);
                        if (existingWardIds.has(ward.id)) {
                            option.disabled = true;
                            option.textContent = `${ward.label} (Already in Campaign)`;
                        }
                        wardSelect.add(option);
                    });

                    const preferredOption = options.find((ward) => ward.id === String(preferredWardId));
                    if (preferredOption && !existingWardIds.has(preferredOption.id)) {
                        wardSelect.value = preferredOption.id;
                    }

                    wardSelect.disabled = options.length === 0;
                    help.textContent = options.length
                        ? 'Choose a Ward or village from this Township.'
                        : 'No Wards were found in the selected Township.';
                } catch (error) {
                    if (townshipId !== townshipSelect.value) {
                        return;
                    }

                    wardSelect.replaceChildren(new Option('Ward list unavailable', ''));
                    help.textContent = error instanceof Error
                        ? error.message
                        : 'Could not load Wards. Please try again.';
                    console.error('Failed to load Campaign Ward options:', error);
                }
            }

            townshipSelect.addEventListener('change', () => {
                selectedTownship = townshipSelect.value;
                if (!selectedTownship) {
                    wardSelect.replaceChildren(new Option('Select a Township first', ''));
                    wardSelect.disabled = true;
                    help.textContent = 'Wards and villages in the selected Township will appear here.';
                    return;
                }

                loadWards(selectedTownship);
            });

            if (selectedTownship) {
                loadWards(selectedTownship, selectedWardId);
            }
        });
    </script>
@endif

@if ($canAssignHealthWorkers && $wards->isNotEmpty())
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const wardSelect = document.getElementById('campaign_assignment_ward_id');
            const healthWorkerSelect = document.getElementById('campaign_assignment_health_worker_id');
            const suggestion = document.getElementById('routine-assignment-suggestion');
            const reassignmentWarning = document.getElementById('campaign-reassignment-warning');
            const routineWorkerSuggestions = @json($routineWorkerSuggestions);
            const activeCampaignAssignmentWardIds = new Set(
                @json(array_map('strval', $activeCampaignAssignmentWardIds))
            );
            const oldHealthWorkerId = @json((string) old('health_worker_id', ''));
            let preserveOldSelection = oldHealthWorkerId !== '' && wardSelect.value !== '';

            function updateCampaignAssignmentSuggestion() {
                const wardOption = wardSelect.selectedOptions[0];
                const wardId = wardOption?.dataset.wardId;

                if (!wardId) {
                    suggestion.textContent = 'Select a Campaign Ward to see its current routine assignment suggestion.';
                    reassignmentWarning.classList.add('hidden');
                    return;
                }

                const candidates = routineWorkerSuggestions[wardId] || [];
                const eligibleCandidate = candidates.find((candidate) =>
                    Array.from(healthWorkerSelect.options).some(
                        (option) => option.value === String(candidate.health_worker_id)
                    )
                );
                suggestion.textContent = candidates.length
                    ? `Routine assignment suggestion${candidates.length > 1 ? 's' : ''}: ${candidates.map((candidate) => candidate.name).join(', ')}. The most recently assigned active worker is selected by default.`
                    : 'No eligible active routine Health Worker suggestion is available for this Ward. Choose an active Health Worker.';

                if (!preserveOldSelection) {
                    healthWorkerSelect.value = eligibleCandidate
                        ? String(eligibleCandidate.health_worker_id)
                        : '';
                }
                preserveOldSelection = false;

                if (activeCampaignAssignmentWardIds.has(String(wardOption.value))) {
                    reassignmentWarning.textContent = 'This Ward already has an active Campaign Assignment. Assigning will explicitly reassign the Ward and preserve the previous assignment history.';
                    reassignmentWarning.classList.remove('hidden');
                } else {
                    reassignmentWarning.classList.add('hidden');
                }
            }

            wardSelect.addEventListener('change', updateCampaignAssignmentSuggestion);
            if (wardSelect.value) {
                updateCampaignAssignmentSuggestion();
            }
        });
    </script>
@endif
@endsection
