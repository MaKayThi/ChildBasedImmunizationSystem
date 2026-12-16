<form method="POST" action="{{ $action }}" class="surface-card space-y-5 p-5 sm:p-7">
    @php
        $priorVaccinationRows = old('prior_vaccinations');
        if ($priorVaccinationRows === null) {
            $priorVaccinationRows = $registration?->priorVaccinations?->map(fn ($vaccination) => [
                'vaccine_id' => $vaccination->vaccine_id,
                'dose_number' => $vaccination->dose_number,
                'administered_at' => $vaccination->reported_administered_at?->format('Y-m-d'),
            ])->all() ?? [];
        }
        if (! is_array($priorVaccinationRows)) {
            $priorVaccinationRows = [];
        }
    @endphp
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <label class="sm:col-span-2">
            <span class="mb-1.5 block text-sm font-medium text-slate-700">Child’s full name <span class="text-rose-600">*</span></span>
            <input type="text" name="child_name" value="{{ old('child_name', $registration?->child_name) }}" maxlength="150" required class="input-control" autocomplete="name">
            @error('child_name')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
        </label>

        <label>
            <span class="mb-1.5 block text-sm font-medium text-slate-700">Date of birth <span class="text-rose-600">*</span></span>
            <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $registration?->date_of_birth?->format('Y-m-d')) }}" max="{{ today()->toDateString() }}" min="{{ today()->subYears(18)->addDay()->toDateString() }}" required class="input-control">
            @error('date_of_birth')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
        </label>

        <label>
            <span class="mb-1.5 block text-sm font-medium text-slate-700">Township <span class="text-rose-600">*</span></span>
            <select id="township_id" name="township_id" required class="input-control">
                <option value="">Select township</option>
                @foreach ($townships as $township)
                    <option value="{{ $township->id }}" @selected((string) old('township_id', $registration?->ward?->township_id) === (string) $township->id)>
                        {{ $township->name }}{{ $township->district?->name ? ' · '.$township->district->name : '' }}
                    </option>
                @endforeach
            </select>
            @error('township_id')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
        </label>

        <label>
            <span class="mb-1.5 block text-sm font-medium text-slate-700">Village <span class="text-rose-600">*</span></span>
            <select id="ward_id" name="ward_id" required class="input-control" @disabled($villages->isEmpty() || ! old('township_id', $registration?->ward?->township_id))>
                <option value="">Select village</option>
                @foreach ($villages as $village)
                    <option value="{{ $village->id }}" data-township="{{ $village->township_id }}" @selected((string) old('ward_id', $registration?->ward_id) === (string) $village->id)>
                        {{ $village->name }}
                    </option>
                @endforeach
            </select>
            @error('ward_id')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
        </label>

        <label>
            <span class="mb-1.5 block text-sm font-medium text-slate-700">Gender</span>
            <select name="sex_value_id" class="input-control">
                <option value="">Select Gender</option>
                @foreach ($sexOptions as $option)
                    <option value="{{ $option->id }}" @selected((string) old('sex_value_id', $registration?->sex_value_id) === (string) $option->id)>{{ $option->label }}</option>
                @endforeach
            </select>
            @error('sex_value_id')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
        </label>

        <label>
            <span class="mb-1.5 block text-sm font-medium text-slate-700">Birth weight (lb)</span>
            <input type="number" name="birth_weight" value="{{ old('birth_weight', $registration?->birth_weight) }}" min="1" max="15" step="0.1" class="input-control" inputmode="decimal">
            @error('birth_weight')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
        </label>

         <label>
                    <span class="field-label">Phone Number <span class="text-rose-600">*</span></span>
                    <input type="tel" name="guardian_phone" value="{{ old('guardian_phone') }}" maxlength="30" required class="input-control" autocomplete="tel" placeholder="09XXXXXXXXX">
                    @error('guardian_phone')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                </label>

        <label class="sm:col-span-2">
            <span class="mb-1.5 block text-sm font-medium text-slate-700">Place of birth</span>
            <input type="text" name="place_of_birth" value="{{ old('place_of_birth', $registration?->place_of_birth) }}" maxlength="200" class="input-control">
            @error('place_of_birth')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
        </label>

        <div class="sm:col-span-2 rounded-xl border border-sky-100 bg-sky-50/60 p-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold text-slate-800">Previous vaccinations (optional)</p>
                    <p class="mt-1 text-xs leading-5 text-slate-600">Add each dose the child has already received. The date may be left blank if unknown. A Health Worker must verify each dose and date before it is used for scheduling.</p>
                </div>
                <button id="add-prior-vaccination" type="button" class="btn-secondary !px-3 !py-2 text-xs">Add previous dose</button>
            </div>
        </div>

        <div id="prior-vaccination-list" class="sm:col-span-2 space-y-3">
            @foreach ($priorVaccinationRows as $index => $vaccination)
                <div data-prior-vaccination class="grid gap-3 rounded-xl border border-slate-200 p-3 sm:grid-cols-[minmax(0,1.4fr)_minmax(7rem,.6fr)_minmax(9rem,.8fr)_auto] sm:items-end">
                    <label>
                        <span class="mb-1.5 block text-sm font-medium text-slate-700">Vaccine</span>
                        <select name="prior_vaccinations[{{ $index }}][vaccine_id]" required class="input-control">
                            <option value="">Select vaccine</option>
                            @foreach ($vaccines as $vaccine)
                                <option value="{{ $vaccine->vaccine_id }}" @selected((string) data_get($vaccination, 'vaccine_id') === (string) $vaccine->vaccine_id)>{{ $vaccine->vaccine_name }}</option>
                            @endforeach
                        </select>
                        @error("prior_vaccinations.$index.vaccine_id")<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label>
                    <label>
                        <span class="mb-1.5 block text-sm font-medium text-slate-700">Dose number</span>
                        <input type="number" name="prior_vaccinations[{{ $index }}][dose_number]" value="{{ data_get($vaccination, 'dose_number') }}" min="1" max="100" step="1" required class="input-control" inputmode="numeric">
                        @error("prior_vaccinations.$index.dose_number")<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label>
                    <label>
                        <span class="mb-1.5 block text-sm font-medium text-slate-700">Date received (if known)</span>
                        <input type="date" name="prior_vaccinations[{{ $index }}][administered_at]" value="{{ data_get($vaccination, 'administered_at') }}" max="{{ today()->toDateString() }}" class="input-control">
                        @error("prior_vaccinations.$index.administered_at")<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label>
                    <button type="button" data-remove-prior-vaccination class="btn-secondary !px-3 !py-2 text-xs">Remove</button>
                </div>
            @endforeach
        </div>
        @error('prior_vaccinations')<span class="sm:col-span-2 block text-xs text-rose-600">{{ $message }}</span>@enderror
    </div>

    @if ($villages->isEmpty() || $townships->isEmpty())
        <p role="alert" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Village locations are not available right now. Please contact CBIMS support before submitting.</p>
    @endif

    <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4">
        <a href="{{ route('child-registrations.index') }}" class="btn-secondary">Cancel</a>
        <button type="submit" class="btn-primary" @disabled($villages->isEmpty() || $townships->isEmpty())>
            <x-icon name="check" class="h-4 w-4" />
            {{ $method === 'POST' ? 'Submit for Verification' : 'Save and Resubmit' }}
        </button>
    </div>
</form>

<template id="prior-vaccination-template">
    <div data-prior-vaccination class="grid gap-3 rounded-xl border border-slate-200 p-3 sm:grid-cols-[minmax(0,1.4fr)_minmax(7rem,.6fr)_minmax(9rem,.8fr)_auto] sm:items-end">
        <label>
            <span class="mb-1.5 block text-sm font-medium text-slate-700">Vaccine</span>
            <select name="prior_vaccinations[__INDEX__][vaccine_id]" required class="input-control">
                <option value="">Select vaccine</option>
                @foreach ($vaccines as $vaccine)
                    <option value="{{ $vaccine->vaccine_id }}">{{ $vaccine->vaccine_name }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="mb-1.5 block text-sm font-medium text-slate-700">Dose number</span>
            <input type="number" name="prior_vaccinations[__INDEX__][dose_number]" min="1" max="100" step="1" required class="input-control" inputmode="numeric">
        </label>
        <label>
            <span class="mb-1.5 block text-sm font-medium text-slate-700">Date received (if known)</span>
            <input type="date" name="prior_vaccinations[__INDEX__][administered_at]" max="{{ today()->toDateString() }}" class="input-control">
        </label>
        <button type="button" data-remove-prior-vaccination class="btn-secondary !px-3 !py-2 text-xs">Remove</button>
    </div>
</template>

<script>
    (() => {
        const vaccinationList = document.getElementById('prior-vaccination-list');
        const vaccinationTemplate = document.getElementById('prior-vaccination-template');
        const addVaccinationButton = document.getElementById('add-prior-vaccination');

        if (vaccinationList && vaccinationTemplate && addVaccinationButton) {
            addVaccinationButton.addEventListener('click', () => {
                if (vaccinationList.children.length >= 100) return;

                const row = vaccinationTemplate.content.cloneNode(true);
                const index = Date.now().toString() + Math.random().toString(36).slice(2);
                row.querySelectorAll('[name]').forEach((input) => {
                    input.name = input.name.replace(/__INDEX__/g, index);
                });
                vaccinationList.appendChild(row);
            });

            vaccinationList.addEventListener('click', (event) => {
                if (event.target.closest('[data-remove-prior-vaccination]')) {
                    event.target.closest('[data-prior-vaccination]').remove();
                }
            });
        }

        const townshipSelect = document.getElementById('township_id');
        const villageSelect = document.getElementById('ward_id');
        if (!townshipSelect || !villageSelect) return;

        const filterVillages = () => {
            const townshipId = townshipSelect.value;
            const selectedVillageId = villageSelect.value;

            Array.from(villageSelect.options).forEach((option) => {
                if (!option.value) return;
                option.hidden = option.dataset.township !== townshipId;
                option.disabled = option.hidden;
            });

            if (selectedVillageId && villageSelect.selectedOptions[0]?.disabled) {
                villageSelect.value = '';
            }

            villageSelect.disabled = !townshipId || {{ $villages->isEmpty() ? 'true' : 'false' }};
        };

        townshipSelect.addEventListener('change', filterVillages);
        filterVillages();
    })();
</script>
