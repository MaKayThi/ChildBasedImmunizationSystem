@extends('layouts.app')

@section('title', '')
@section('description', '')

@section('content')
<section class="mx-auto max-w-5xl space-y-6" aria-labelledby="register-child-heading">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-sky-100 text-sky-700 ring-1 ring-sky-200/70">
                <x-icon name="clipboard-list" class="h-6 w-6" />
            </span>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-sky-700">Child Health Record</p>
                <h2 id="register-child-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Register New Child</h2>
                <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-500">Enter the child’s details, guardian contact, assigned village, and vaccination history in one form.</p>
            </div>
        </div>
        <a href="{{ route('role.children.index', ['tab' => 'children']) }}" class="btn-secondary shrink-0">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to Children
        </a>
    </header>

    <form method="POST" action="{{ route('role.children.store') }}" class="space-y-5">
        @csrf

        <section class="surface-card overflow-hidden" aria-labelledby="child-information-heading">
            <header class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4 sm:px-6">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-700 text-sm font-semibold text-white shadow-sm shadow-sky-900/10">1</span>
                <div>
                    <h3 id="child-information-heading" class="text-base font-semibold text-slate-900">Child Information</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Enter the child, guardian, address, and vaccination details.</p>
                </div>
            </header>

            <div class="p-5 sm:p-6">
                <div class="grid gap-x-5 gap-y-4 md:grid-cols-2">
                    <label>
                        <span class="field-label">Child Full Name <span class="text-rose-600">*</span></span>
                        <input type="text" name="child_name" value="{{ old('child_name') }}" maxlength="150" required class="input-control" autocomplete="off" placeholder="Enter child’s full name">
                        @error('child_name')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label>

                    <label>
                        <span class="field-label">Place of Birth</span>
                        <input type="text" name="place_of_birth" value="{{ old('place_of_birth') }}" maxlength="200" class="input-control" placeholder="Enter place of birth (optional)">
                        @error('place_of_birth')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label>

                    <label>
                        <span class="field-label">Birth weight (lb)</span>
                        <div class="flex gap-2">
                            <input id="birth_weight" type="number" name="birth_weight" value="{{ old('birth_weight') }}" min="1" max="15" step="0.1" class="input-control min-w-0 flex-1 appearance-none" inputmode="decimal">
                            <button type="button" data-birth-weight-step="-1" aria-label="Decrease birth weight" class="btn-secondary !h-10 !min-h-0 !w-10 !px-0 !py-0">
                                <x-icon name="chevron-down" class="h-4 w-4" />
                            </button>
                            <button type="button" data-birth-weight-step="1" aria-label="Increase birth weight" class="btn-secondary !h-10 !min-h-0 !w-10 !px-0 !py-0">
                                <x-icon name="plus" class="h-4 w-4" />
                            </button>
                        </div>
                        @error('birth_weight')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label>

                    <label>
                        <span class="field-label">Gender <span class="text-rose-600">*</span></span>
                        <select name="sex_value_id" required class="input-control">
                            <option value="">Select gender</option>
                            @foreach ($genderOptions as $gender)
                                <option value="{{ $gender->id }}" @selected((string) old('sex_value_id') === (string) $gender->id)>{{ $gender->label }}</option>
                            @endforeach
                        </select>
                        @error('sex_value_id')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label>

                    <label>
                        <span class="field-label">Date of Birth <span class="text-rose-600">*</span></span>
                        <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" min="{{ today()->subYears(18)->addDay()->toDateString() }}" max="{{ today()->toDateString() }}" required class="input-control">
                        @error('date_of_birth')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label>

                    <label>
                        <span class="field-label">Parent / Guardian Name <span class="text-rose-600">*</span></span>
                        <input type="text" name="guardian_name" value="{{ old('guardian_name') }}" maxlength="150" required class="input-control" placeholder="Enter parent or guardian name">
                        @error('guardian_name')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label>

                    <!-- <label>
                        <span class="field-label">Relationship to Child <span class="text-rose-600">*</span></span>
                        <select name="relationship" required class="input-control">
                            <option value="">Select relationship</option>
                            @foreach ($guardianRelationships as $relationship)
                                <option value="{{ $relationship }}" @selected(old('relationship') === $relationship)>{{ $relationship }}</option>
                            @endforeach
                        </select>
                        @error('relationship')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label> -->

                    <label>
                        <span class="field-label">Phone Number <span class="text-rose-600">*</span></span>
                        <input type="tel" name="guardian_phone" value="{{ old('guardian_phone') }}" maxlength="30" required class="input-control" autocomplete="tel" placeholder="09XXXXXXXXX">
                        @error('guardian_phone')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label>

                    <label>
                        <span class="field-label">Email Address</span>
                        <input type="email" name="guardian_email" value="{{ old('guardian_email') }}" maxlength="150" class="input-control" autocomplete="email" placeholder="Enter email address (optional)">
                        @error('guardian_email')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label>

                    <label>
                        <span class="field-label">Township <span class="text-rose-600">*</span></span>
                        <select id="township_id" name="township_id" required class="input-control">
                            <option value="">Select township</option>
                            @foreach ($townships as $township)
                                <option value="{{ $township->id }}" @selected((string) old('township_id') === (string) $township->id)>{{ $township->name }}</option>
                            @endforeach
                        </select>
                        @error('township_id')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label>

                    <label>
                        <span class="field-label">Village <span class="text-rose-600">*</span></span>
                        <select id="ward_id" name="ward_id" required class="input-control" @disabled($villages->isEmpty())>
                            <option value="">Select assigned village</option>
                            @foreach ($villages as $village)
                                <option value="{{ $village->id }}" data-township="{{ $village->township_id }}" @selected((string) old('ward_id') === (string) $village->id)>
                                    {{ $village->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('ward_id')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label>

                    <!-- <label>
                        <span class="field-label">Household / Address</span>
                        <input type="text" name="address_detail" value="{{ old('address_detail') }}" maxlength="255" class="input-control" placeholder="Enter detailed address">
                        @error('address_detail')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label> -->
                </div>

                @if ($villages->isEmpty())
                    <p role="alert" class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-5 text-amber-800">You have no active village assignments. Contact an administrator before registering a child.</p>
                @endif

                @php
                    $priorVaccinationRows = old('prior_vaccinations', []);
                    if (! is_array($priorVaccinationRows)) {
                        $priorVaccinationRows = [];
                    }
                @endphp
                <div class="mt-7 border-t border-slate-100 pt-6" aria-labelledby="prior-vaccinations-heading">
                    <div class="mb-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100">
                                <x-icon name="syringe" class="h-5 w-5" />
                            </span>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 id="prior-vaccinations-heading" class="text-sm font-semibold text-slate-900">Previous Vaccinations</h4>
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-500">Optional</span>
                                </div>
                                <p class="mt-1 max-w-2xl text-xs leading-5 text-slate-500">Add doses from the child’s vaccination card or history. Enter the vaccine, dose number, and administration date for each record.</p>
                            </div>
                        </div>
                        <button type="button" id="add-prior-vaccination" class="btn-secondary shrink-0">
                            <x-icon name="plus" class="h-4 w-4" />
                            Add previous dose
                        </button>
                    </div>

                    <div id="prior-vaccination-list" class="space-y-3">
                        @foreach ($priorVaccinationRows as $index => $vaccination)
                            <div data-prior-vaccination class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-4 md:grid-cols-2 md:items-end">
                                <label>
                                    <span class="field-label">Vaccine <span class="text-rose-600">*</span></span>
                                    <select name="prior_vaccinations[{{ $index }}][vaccine_id]" required class="input-control">
                                        <option value="">Select vaccine</option>
                                        @foreach ($vaccines as $vaccine)
                                            <option value="{{ $vaccine->vaccine_id }}" @selected((string) data_get($vaccination, 'vaccine_id') === (string) $vaccine->vaccine_id)>{{ $vaccine->vaccine_name }}</option>
                                        @endforeach
                                    </select>
                                    @error("prior_vaccinations.$index.vaccine_id")<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                                </label>
                                <label>
                                    <span class="field-label">Dose number <span class="text-rose-600">*</span></span>
                                    <input type="number" name="prior_vaccinations[{{ $index }}][dose_number]" value="{{ data_get($vaccination, 'dose_number') }}" min="1" max="100" step="1" required class="input-control" inputmode="numeric">
                                    @error("prior_vaccinations.$index.dose_number")<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                                </label>
                                <label>
                                    <span class="field-label">Date administered <span class="text-rose-600">*</span></span>
                                    <input type="date" name="prior_vaccinations[{{ $index }}][administered_at]" value="{{ data_get($vaccination, 'administered_at') }}" max="{{ today()->toDateString() }}" required class="input-control">
                                    @error("prior_vaccinations.$index.administered_at")<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                                </label>
                                <button type="button" data-remove-prior-vaccination aria-label="Remove previous dose {{ $loop->iteration }}" class="btn-danger !px-3 !py-2 text-xs">
                                    <x-icon name="trash-2" class="h-4 w-4" />
                                    <span class="sm:sr-only">Remove</span>
                                </button>
                            </div>
                        @endforeach
                    </div>
                    <div id="prior-vaccination-empty" @if (count($priorVaccinationRows) > 0) hidden @endif class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-5 text-center">
                        <p class="text-sm font-medium text-slate-600">No previous doses added</p>
                        <p class="mt-1 text-xs text-slate-500">If the child has already received vaccines, add each dose here.</p>
                    </div>
                    @error('prior_vaccinations')<span class="mt-2 block text-xs text-rose-600">{{ $message }}</span>@enderror
                </div>
            </div>
        </section>

        <div class="surface-card flex flex-col-reverse gap-3 p-4 sm:flex-row sm:justify-end sm:p-5">
            <a href="{{ route('role.children.index', ['tab' => 'children']) }}" class="btn-secondary w-full sm:w-auto">Cancel</a>
            <button type="submit" class="btn-primary w-full sm:w-auto" @disabled($villages->isEmpty())>
                <x-icon name="check" class="h-4 w-4" />
                Register Child
            </button>
        </div>
        <template id="prior-vaccination-template">
            <div data-prior-vaccination class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-4 md:grid-cols-2 md:items-end">
                <label>
                    <span class="field-label">Vaccine <span class="text-rose-600">*</span></span>
                    <select name="prior_vaccinations[__INDEX__][vaccine_id]" required class="input-control">
                        <option value="">Select vaccine</option>
                        @foreach ($vaccines as $vaccine)
                            <option value="{{ $vaccine->vaccine_id }}">{{ $vaccine->vaccine_name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span class="field-label">Dose number <span class="text-rose-600">*</span></span>
                    <input type="number" name="prior_vaccinations[__INDEX__][dose_number]" min="1" max="100" step="1" required class="input-control" inputmode="numeric">
                </label>
                <label>
                    <span class="field-label">Date administered <span class="text-rose-600">*</span></span>
                    <input type="date" name="prior_vaccinations[__INDEX__][administered_at]" max="{{ today()->toDateString() }}" required class="input-control">
                </label>
                <button type="button" data-remove-prior-vaccination aria-label="Remove previous dose" class="btn-danger !px-3 !py-2 text-xs">
                    <x-icon name="trash-2" class="h-4 w-4" />
                    <span class="sm:sr-only">Remove</span>
                </button>
            </div>
        </template>
    </form>
</section>
@endsection

@section('scripts')
<script>
    (() => {
        const townshipSelect = document.getElementById('township_id');
        const villageSelect = document.getElementById('ward_id');
        if (!townshipSelect || !villageSelect) return;

        const birthWeightInput = document.getElementById('birth_weight');
        if (birthWeightInput) {
            document.querySelectorAll('[data-birth-weight-step]').forEach((button) => {
                button.addEventListener('click', () => {
                    const direction = Number(button.dataset.birthWeightStep);
                    const step = Number(birthWeightInput.step);
                    const min = Number(birthWeightInput.min);
                    const max = Number(birthWeightInput.max);
                    const current = birthWeightInput.value === '' ? min - step : Number(birthWeightInput.value);
                    const next = Math.min(max, Math.max(min, current + direction * step));

                    birthWeightInput.value = String(Number(next.toFixed(1)));
                    birthWeightInput.dispatchEvent(new Event('input', { bubbles: true }));
                    birthWeightInput.dispatchEvent(new Event('change', { bubbles: true }));
                });
            });
        }

        const filterVillages = () => {
            const townshipId = townshipSelect.value;
            const selectedOption = villageSelect.value;
            Array.from(villageSelect.options).forEach((option) => {
                if (!option.value) return;
                option.hidden = option.dataset.township !== townshipId;
                option.disabled = option.hidden;
            });
            if (selectedOption && villageSelect.selectedOptions[0]?.disabled) {
                villageSelect.value = '';
            }
        };

        townshipSelect.addEventListener('change', filterVillages);
        filterVillages();

        const vaccinationList = document.getElementById('prior-vaccination-list');
        const vaccinationTemplate = document.getElementById('prior-vaccination-template');
        const addVaccinationButton = document.getElementById('add-prior-vaccination');
        const emptyVaccinationState = document.getElementById('prior-vaccination-empty');

        if (vaccinationList && vaccinationTemplate && addVaccinationButton) {
            const updateEmptyState = () => {
                if (emptyVaccinationState) {
                    emptyVaccinationState.hidden = vaccinationList.children.length > 0;
                }
            };

            addVaccinationButton.addEventListener('click', () => {
                if (vaccinationList.children.length >= 100) return;

                const row = vaccinationTemplate.content.cloneNode(true);
                const index = Date.now().toString() + Math.random().toString(36).slice(2);
                row.querySelectorAll('[name]').forEach((input) => {
                    input.name = input.name.replace(/__INDEX__/g, index);
                });
                vaccinationList.appendChild(row);
                updateEmptyState();
            });

            vaccinationList.addEventListener('click', (event) => {
                const removeButton = event.target.closest('[data-remove-prior-vaccination]');
                if (!removeButton) return;

                removeButton.closest('[data-prior-vaccination]').remove();
                updateEmptyState();
            });

            updateEmptyState();
        }
    })();
</script>
@endsection
