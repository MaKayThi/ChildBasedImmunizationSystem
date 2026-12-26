@php
    $campaign = $campaign ?? null;
    $protectedFieldsLocked = $protectedFieldsLocked ?? false;
    $isEdit = isset($campaign);
    $code = $campaign->campaign_code ?? null;
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    @if (! $isEdit)
        <x-crud.field
            name="campaign_code"
            label="Campaign Code"
            :value="old('campaign_code')"
            placeholder="LF-2026-NORTH"
            maxlength="100"
            :is-required="true"
            hint="The code is trimmed and converted to uppercase when saved."
            class="sm:col-span-2"
        />
    @else
        <div class="space-y-1.5 sm:col-span-2">
            <span class="field-label">Campaign Code</span>
            <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-semibold tracking-wide text-slate-700">
                {{ $code }}
            </p>
            <p class="text-xs text-slate-500">Campaign Code cannot be changed through ordinary edits.</p>
        </div>
    @endif

    <x-crud.field
        name="name"
        label="Campaign Name"
        :value="$campaign->name ?? null"
        maxlength="200"
        :is-required="true"
        placeholder="Campaign name"
    />

    @if ($isEdit && $protectedFieldsLocked)
        <div class="space-y-1.5">
            <span class="field-label">Campaign Type</span>
            <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700">
                {{ \Illuminate\Support\Str::headline($campaign->campaign_type) }}
            </p>
            <input type="hidden" name="campaign_type" value="{{ $campaign->campaign_type }}">
        </div>
    @else
        <div class="space-y-1.5">
            <label for="campaign_type" class="field-label">
                Campaign Type <span class="ml-1 text-rose-600" aria-hidden="true">*</span>
            </label>
            <select id="campaign_type" name="campaign_type" required class="input-control">
                <option value="">Select a campaign type</option>
                <option value="preventive" @selected(old('campaign_type', $campaign->campaign_type ?? '') === 'preventive')>
                    Preventive
                </option>
                <option value="outbreak_response" @selected(old('campaign_type', $campaign->campaign_type ?? '') === 'outbreak_response')>
                    Outbreak Response
                </option>
            </select>
            <x-input-error :messages="$errors->get('campaign_type')" />
        </div>
    @endif

    @if ($isEdit && $protectedFieldsLocked)
        <div class="space-y-1.5">
            <span class="field-label">Disease</span>
            <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700">
                {{ $campaign->disease?->name ?? 'Unknown disease' }}
            </p>
            <input type="hidden" name="disease_id" value="{{ $campaign->disease_id }}">
        </div>
    @else
        <div class="space-y-1.5">
            <label for="disease_id" class="field-label">
                Disease <span class="ml-1 text-rose-600" aria-hidden="true">*</span>
            </label>
            <select id="disease_id" name="disease_id" required class="input-control">
                <option value="">Select a disease</option>
                @foreach ($diseases as $disease)
                    <option value="{{ $disease->disease_id }}"
                        @selected((string) old('disease_id', $campaign->disease_id ?? '') === (string) $disease->disease_id)>
                        {{ $disease->name }}{{ $disease->is_active ? '' : ' (Inactive)' }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('disease_id')" />
        </div>
    @endif

    @if ($isEdit && $protectedFieldsLocked)
        <div class="space-y-1.5">
            <span class="field-label">Start Date</span>
            <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700">
                {{ $campaign->starts_on?->format('d M Y') }}
            </p>
            <input type="hidden" name="starts_on" value="{{ $campaign->starts_on?->toDateString() }}">
        </div>
        <div class="space-y-1.5">
            <span class="field-label">End Date</span>
            <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700">
                {{ $campaign->ends_on?->format('d M Y') }}
            </p>
            <input type="hidden" name="ends_on" value="{{ $campaign->ends_on?->toDateString() }}">
        </div>
    @else
        <x-crud.field
            name="starts_on"
            label="Start Date"
            type="date"
            :value="$campaign?->starts_on?->toDateString()"
            :is-required="true"
        />
        <x-crud.field
            name="ends_on"
            label="End Date"
            type="date"
            :value="$campaign?->ends_on?->toDateString()"
            :is-required="true"
        />
    @endif

    @if ($isEdit && $protectedFieldsLocked)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 sm:col-span-2">
            Planning or field records exist. Disease, campaign type, and period are locked by Campaign rules; the service will reject attempted changes.
        </div>
    @endif

    <x-crud.field
        name="description"
        label="Description"
        type="textarea"
        :value="$campaign->description ?? null"
        rows="5"
        class="sm:col-span-2"
        hint="Optional background or planning notes for administrators."
    />
</div>
