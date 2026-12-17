@extends('layouts.app')

@section('title', '')
@section('description', '')

@section('content')
<section class="mx-auto max-w-6xl space-y-5" aria-labelledby="register-child-heading">
    <header class="flex flex-col gap-4 rounded-2xl border border-cyan-100 bg-gradient-to-r from-cyan-50 to-sky-50 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-7 sm:py-5">
        <div class="flex items-start gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-cyan-100 text-cyan-800 ring-1 ring-cyan-200/70">
                <x-icon name="clipboard-list" class="h-6 w-6" />
            </span>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-cyan-800">Child Health Record</p>
                <h2 id="register-child-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Register New Child</h2>
                <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-600">Enter the child’s details, guardian contact, village tract and village name, and vaccination history.</p>
            </div>
        </div>
        <a href="{{ route('role.children.index', ['tab' => 'children']) }}" class="btn-secondary shrink-0">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to Children
        </a>
    </header>

    <nav aria-label="Registration sections" class="surface-card p-4 sm:px-6 sm:py-5">
        <p id="registration-progress-label" class="inline-flex items-center gap-2 rounded-full bg-cyan-50 px-3 py-1.5 text-xs font-semibold text-cyan-800">
            <span class="h-2 w-2 rounded-full bg-cyan-600"></span>
            <span id="registration-progress-text">Step 1 of 2: Child &amp; Guardian Details</span>
        </p>
        <ol class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <li>
                <a href="#child-personal-details" data-registration-section-link data-phase="1" aria-current="step" class="flex items-center gap-2.5 rounded-lg text-sky-800">
                    <span data-step-indicator class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-sky-700 text-xs font-semibold text-white">1</span>
                    <span data-step-label class="text-xs font-semibold">Child Information</span>
                </a>
            </li>
            <li>
                <a href="#guardian-location" data-registration-section-link data-phase="1" class="flex items-center gap-2.5 rounded-lg text-slate-500">
                    <span data-step-indicator class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-500">2</span>
                    <span data-step-label class="text-xs font-medium">Guardian &amp; Location</span>
                </a>
            </li>
            <li>
                <a href="#previous-vaccinations" data-registration-section-link data-phase="2" class="flex items-center gap-2.5 rounded-lg text-slate-500">
                    <span data-step-indicator class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-500">3</span>
                    <span data-step-label class="text-xs font-medium">Previous Vaccinations <span class="font-normal">(Optional)</span></span>
                </a>
            </li>
            <li>
                <a href="#registration-submit" data-registration-section-link data-phase="2" class="flex items-center gap-2.5 rounded-lg text-slate-500">
                    <span data-step-indicator class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-500">4</span>
                    <span data-step-label class="text-xs font-medium">Review &amp; Submit</span>
                </a>
            </li>
        </ol>
    </nav>

    <form method="POST" action="{{ route('role.children.store') }}" class="space-y-5">
        @csrf

        <section class="surface-card space-y-6 p-5 sm:p-6" aria-label="Child registration details">
            <section id="child-personal-details" class="scroll-mt-24" aria-labelledby="child-information-heading">
                <div class="mb-4 flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-cyan-50 text-cyan-800">
                        <x-icon name="user-round" class="h-4 w-4" />
                    </span>
                    <h3 id="child-information-heading" class="text-sm font-semibold text-slate-900">Child's Personal Details</h3>
                </div>
                <div class="grid gap-x-4 gap-y-4 sm:grid-cols-2 xl:grid-cols-5">
                    <label>
                        <span class="field-label">Child Full Name <span class="text-rose-600">*</span></span>
                        <input type="text" name="child_name" value="{{ old('child_name') }}" maxlength="150" required class="input-control" autocomplete="off" placeholder="Enter child’s full name">
                        @error('child_name')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label>

                    <label>
                        <span class="field-label">Date of Birth <span class="text-rose-600">*</span></span>
                        <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" min="{{ today()->subYears(18)->addDay()->toDateString() }}" max="{{ today()->toDateString() }}" required class="input-control">
                        @error('date_of_birth')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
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
                        <span class="field-label">Place of Birth</span>
                        <input type="text" name="place_of_birth" value="{{ old('place_of_birth') }}" maxlength="200" class="input-control" placeholder="Enter place of birth (optional)">
                        @error('place_of_birth')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label>

                    <label>
                        <span class="field-label">Birth Weight (lb)</span>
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
                </div>
            </section>

            <section id="guardian-location" class="scroll-mt-24 border-t border-slate-100 pt-5" aria-labelledby="guardian-contact-heading">
                <div class="mb-4 flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-50 text-sky-800">
                        <x-icon name="users-round" class="h-4 w-4" />
                    </span>
                    <h3 id="guardian-contact-heading" class="text-sm font-semibold text-slate-900">Parent / Guardian Contact</h3>
                </div>
                <div class="grid gap-x-4 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
                    <label>
                        <span class="field-label">Parent / Guardian Name <span class="text-rose-600">*</span></span>
                        <input type="text" name="guardian_name" value="{{ old('guardian_name') }}" maxlength="150" required class="input-control" placeholder="Enter parent or guardian name">
                        @error('guardian_name')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label>

                    <label>
                        <span class="field-label">Relationship to Child <span class="text-rose-600">*</span></span>
                        <select name="relationship" required class="input-control">
                            <option value="">Select relationship</option>
                            @foreach ($guardianRelationships as $relationship)
                                <option value="{{ $relationship }}" @selected(old('relationship') === $relationship)>{{ $relationship }}</option>
                            @endforeach
                        </select>
                        @error('relationship')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label>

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
                </div>

                <div class="mt-6 border-t border-slate-100 pt-5" aria-labelledby="location-heading">
                    <div class="mb-4 flex items-center gap-2.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-50 text-sky-800">
                            <x-icon name="map-pin" class="h-4 w-4" />
                        </span>
                        <h4 id="location-heading" class="text-sm font-semibold text-slate-900">Location &amp; Village Assignment</h4>
                    </div>
                    <div class="grid gap-x-4 gap-y-4 sm:grid-cols-2 xl:grid-cols-3">
                        <div>
                            <label id="township-label" for="township-combobox" class="field-label">Township <span class="text-rose-600">*</span></label>
                            <select id="township_id" name="township_id" required aria-labelledby="township-label" class="input-control">
                                <option value="">Select township</option>
                                @foreach ($townships as $township)
                                    <option value="{{ $township->id }}" @selected((string) old('township_id') === (string) $township->id)>{{ $township->name }}</option>
                                @endforeach
                            </select>
                            <div id="township-combobox-wrapper" class="relative hidden">
                                <input
                                    id="township-combobox"
                                    type="text"
                                    value="{{ $townships->firstWhere('id', old('township_id'))?->name ?? '' }}"
                                    autocomplete="off"
                                    placeholder="Type or choose a township"
                                    role="combobox"
                                    aria-autocomplete="list"
                                    aria-haspopup="listbox"
                                    aria-expanded="false"
                                    aria-controls="township-options"
                                    aria-labelledby="township-label"
                                    class="input-control pr-11"
                                >
                                <button type="button" data-combobox-toggle="township" aria-label="Show township options" aria-expanded="false" aria-controls="township-options" class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-slate-500 hover:text-slate-800">
                                    <x-icon name="chevron-down" class="h-4 w-4" />
                                </button>
                                <ul id="township-options" role="listbox" aria-labelledby="township-label" class="absolute z-20 mt-1 hidden max-h-56 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-lg">
                                    @foreach ($townships as $township)
                                        <li id="township-option-{{ $township->id }}" role="option" aria-selected="false" data-value="{{ $township->id }}" data-label="{{ $township->name }}" class="cursor-pointer rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-sky-50">{{ $township->name }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            @error('township_id')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                        </div>

                        <div>
                            <label id="village-tract-label" for="village-tract-combobox" class="field-label">Village Tract <span class="text-rose-600">*</span></label>
                            <select id="ward_id" name="ward_id" required aria-labelledby="village-tract-label" class="input-control" @disabled($villages->isEmpty())>
                                <option value="">Select assigned village tract</option>
                                @foreach ($villages as $village)
                                    <option value="{{ $village->id }}" data-township="{{ $village->township_id }}" @selected((string) old('ward_id') === (string) $village->id)>{{ $village->name }}</option>
                                @endforeach
                            </select>
                            <div id="village-tract-combobox-wrapper" class="relative hidden">
                                <input
                                    id="village-tract-combobox"
                                    type="text"
                                    value="{{ $villages->firstWhere('id', old('ward_id'))?->name ?? '' }}"
                                    autocomplete="off"
                                    placeholder="Type or choose a village tract"
                                    role="combobox"
                                    aria-autocomplete="list"
                                    aria-haspopup="listbox"
                                    aria-expanded="false"
                                    aria-controls="village-tract-options"
                                    aria-labelledby="village-tract-label"
                                    class="input-control pr-11"
                                >
                                <button type="button" data-combobox-toggle="village-tract" aria-label="Show village tract options" aria-expanded="false" aria-controls="village-tract-options" class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-slate-500 hover:text-slate-800">
                                    <x-icon name="chevron-down" class="h-4 w-4" />
                                </button>
                                <ul id="village-tract-options" role="listbox" aria-labelledby="village-tract-label" class="absolute z-20 mt-1 hidden max-h-56 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-lg">
                                    @foreach ($villages as $village)
                                        <li id="village-tract-option-{{ $village->id }}" role="option" aria-selected="false" data-value="{{ $village->id }}" data-township="{{ $village->township_id }}" data-label="{{ $village->name }}" class="cursor-pointer rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-sky-50">{{ $village->name }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            @error('ward_id')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                        </div>

                        <label>
                            <span class="field-label">Village <span class="text-rose-600">*</span></span>
                            <input type="text" name="village_name" value="{{ old('village_name') }}" maxlength="150" required class="input-control" autocomplete="address-level3" placeholder="Enter village name">
                            @error('village_name')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                        </label>
                    </div>
                </div>

                @if ($villages->isEmpty())
                    <p role="alert" class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-5 text-amber-800">You have no active village assignments. Contact an administrator before registering a child.</p>
                @endif
            </section>

            @php
                $priorVaccinationRows = old('prior_vaccinations', []);
                if (! is_array($priorVaccinationRows)) {
                    $priorVaccinationRows = [];
                }
            @endphp
            <section id="previous-vaccinations" class="scroll-mt-24 border-t border-slate-100 pt-5" aria-labelledby="prior-vaccinations-heading">
                <div class="mb-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100">
                            <x-icon name="syringe" class="h-4 w-4" />
                        </span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 id="prior-vaccinations-heading" class="text-sm font-semibold text-slate-900">Previous Vaccinations</h3>
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-500">Optional</span>
                            </div>
                            <p class="mt-1 max-w-2xl text-xs leading-5 text-slate-500">Add doses from the child’s vaccination card or history. Enter the vaccine, dose number, and administration date for each record.</p>
                        </div>
                    </div>
                    <button type="button" id="add-prior-vaccination" class="btn-secondary shrink-0">
                        <x-icon name="plus" class="h-4 w-4" />
                        Add Dose Record
                    </button>
                </div>

                <div id="prior-vaccination-list" class="space-y-3">
                    @foreach ($priorVaccinationRows as $index => $vaccination)
                        <div data-prior-vaccination class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-4 md:grid-cols-2 lg:grid-cols-4 lg:items-end">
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
                                <span class="field-label">Dose Number <span class="text-rose-600">*</span></span>
                                <input type="number" name="prior_vaccinations[{{ $index }}][dose_number]" value="{{ data_get($vaccination, 'dose_number') }}" min="1" max="100" step="1" required class="input-control" inputmode="numeric">
                                @error("prior_vaccinations.$index.dose_number")<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                            </label>
                            <label>
                                <span class="field-label">Date Administered <span class="text-rose-600">*</span></span>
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
            </section>
        </section>

        <div id="registration-submit" class="sticky bottom-0 z-20 flex scroll-mt-24 flex-col gap-3 border-t border-slate-200 bg-white/95 px-4 py-3 shadow-[0_-8px_24px_rgba(15,23,42,0.06)] backdrop-blur sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <p class="text-xs text-slate-500">Fields marked with <span class="font-semibold text-rose-600">*</span> are required.</p>
            <div class="flex flex-col-reverse gap-2 sm:flex-row">
                <a href="{{ route('role.children.index', ['tab' => 'children']) }}" class="btn-secondary w-full sm:w-auto">Cancel</a>
                <button type="submit" class="btn-primary w-full sm:w-auto" @disabled($villages->isEmpty())>
                    <x-icon name="check" class="h-4 w-4" />
                    Register Child
                </button>
            </div>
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

        const progressText = document.getElementById('registration-progress-text');
        const registrationSectionLinks = Array.from(
            document.querySelectorAll('[data-registration-section-link]')
        );
        registrationSectionLinks.forEach((link) => {
            link.addEventListener('click', () => {
                const isDetailsPhase = link.dataset.phase === '1';

                if (progressText) {
                    progressText.textContent = isDetailsPhase
                        ? 'Step 1 of 2: Child & Guardian Details'
                        : 'Step 2 of 2: Previous Vaccinations & Submit';
                }

                registrationSectionLinks.forEach((sectionLink) => {
                    const isActive = sectionLink === link;
                    const indicator = sectionLink.querySelector('[data-step-indicator]');
                    const label = sectionLink.querySelector('[data-step-label]');

                    if (isActive) {
                        sectionLink.setAttribute('aria-current', 'step');
                    } else {
                        sectionLink.removeAttribute('aria-current');
                    }

                    indicator?.classList.toggle('bg-sky-700', isActive);
                    indicator?.classList.toggle('text-white', isActive);
                    indicator?.classList.toggle('bg-slate-100', !isActive);
                    indicator?.classList.toggle('text-slate-500', !isActive);
                    label?.classList.toggle('font-semibold', isActive);
                    label?.classList.toggle('font-medium', !isActive);
                    sectionLink.classList.toggle('text-sky-800', isActive);
                    sectionLink.classList.toggle('text-slate-500', !isActive);
                });
            });
        });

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

        const createSearchableSelect = (select, inputId, wrapperId, listId, toggleSelector) => {
            const input = document.getElementById(inputId);
            const wrapper = document.getElementById(wrapperId);
            const listbox = document.getElementById(listId);
            const toggle = document.querySelector(toggleSelector);

            if (!input || !wrapper || !listbox || !toggle) {
                return null;
            }

            const options = Array.from(listbox.querySelectorAll('[role="option"]'));
            let visibleOptions = [];
            let activeIndex = -1;
            let isOpen = false;
            let showAllOptions = false;

            const refreshOptions = () => {
                const search = showAllOptions ? '' : input.value.trim().toLocaleLowerCase();
                visibleOptions = options.filter((item) => {
                    const selectOption = Array.from(select.options)
                        .find((option) => option.value === item.dataset.value);
                    const inCurrentScope = selectOption && !selectOption.hidden && !selectOption.disabled;
                    const matchesSearch = item.dataset.label.toLocaleLowerCase().includes(search);

                    item.hidden = !inCurrentScope || !matchesSearch;
                    item.setAttribute('aria-selected', 'false');
                    item.classList.remove('bg-sky-100', 'text-sky-900');

                    return !item.hidden;
                });

                if (activeIndex >= visibleOptions.length) {
                    activeIndex = visibleOptions.length - 1;
                }

                if (activeIndex >= 0) {
                    const activeOption = visibleOptions[activeIndex];
                    activeOption.setAttribute('aria-selected', 'true');
                    activeOption.classList.add('bg-sky-100', 'text-sky-900');
                    input.setAttribute('aria-activedescendant', activeOption.id);
                } else {
                    input.removeAttribute('aria-activedescendant');
                }

                listbox.classList.toggle('hidden', !isOpen || visibleOptions.length === 0);
                input.setAttribute('aria-expanded', String(isOpen && visibleOptions.length > 0));
                toggle.setAttribute('aria-expanded', String(isOpen && visibleOptions.length > 0));
            };

            const closeOptions = () => {
                isOpen = false;
                showAllOptions = false;
                activeIndex = -1;
                refreshOptions();
            };

            const syncFromSelect = () => {
                input.value = select.value
                    ? select.selectedOptions[0]?.textContent.trim() || ''
                    : '';
                input.setCustomValidity('');
                closeOptions();
            };

            const chooseOption = (item) => {
                if (!item || item.hidden) {
                    return;
                }

                select.value = item.dataset.value;
                input.value = item.dataset.label;
                input.setCustomValidity('');
                closeOptions();
                select.dispatchEvent(new Event('change', { bubbles: true }));
            };

            input.addEventListener('focus', () => {
                isOpen = true;
                showAllOptions = true;
                refreshOptions();
            });

            input.addEventListener('input', () => {
                const selectedLabel = select.selectedOptions[0]?.textContent.trim() || '';
                if (input.value.trim() !== selectedLabel) {
                    select.value = '';
                }

                input.setCustomValidity('');
                isOpen = true;
                showAllOptions = false;
                activeIndex = -1;
                refreshOptions();
            });

            input.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    isOpen = true;
                    refreshOptions();
                    if (visibleOptions.length > 0) {
                        activeIndex = event.key === 'ArrowDown'
                            ? (activeIndex + 1) % visibleOptions.length
                            : (activeIndex - 1 + visibleOptions.length) % visibleOptions.length;
                        refreshOptions();
                    }
                } else if (event.key === 'Enter' && isOpen && activeIndex >= 0) {
                    event.preventDefault();
                    chooseOption(visibleOptions[activeIndex]);
                } else if (event.key === 'Escape' && isOpen) {
                    event.preventDefault();
                    closeOptions();
                }
            });

            toggle.addEventListener('click', () => {
                if (isOpen) {
                    closeOptions();
                    return;
                }

                isOpen = true;
                showAllOptions = true;
                refreshOptions();
                input.focus();
            });

            listbox.addEventListener('mousedown', (event) => {
                event.preventDefault();
            });
            listbox.addEventListener('click', (event) => {
                const item = event.target.closest('[role="option"]');
                if (item) {
                    chooseOption(item);
                }
            });
            document.addEventListener('mousedown', (event) => {
                if (!wrapper.contains(event.target)) {
                    closeOptions();
                }
            });
            wrapper.addEventListener('focusout', (event) => {
                if (!wrapper.contains(event.relatedTarget)) {
                    closeOptions();
                }
            });

            select.addEventListener('change', syncFromSelect);
            select.required = false;
            select.tabIndex = -1;
            select.setAttribute('aria-hidden', 'true');
            select.classList.add('hidden');
            input.required = true;
            input.disabled = select.disabled;
            toggle.disabled = select.disabled;
            wrapper.classList.remove('hidden');
            syncFromSelect();

            return {
                input,
                syncFromSelect,
                isSelectionValid: () => {
                    const selectedLabel = select.selectedOptions[0]?.textContent.trim() || '';

                    return Boolean(select.value) && input.value.trim() === selectedLabel;
                },
            };
        };

        const townshipCombobox = createSearchableSelect(
            townshipSelect,
            'township-combobox',
            'township-combobox-wrapper',
            'township-options',
            '[data-combobox-toggle="township"]'
        );
        const villageTractCombobox = createSearchableSelect(
            villageSelect,
            'village-tract-combobox',
            'village-tract-combobox-wrapper',
            'village-tract-options',
            '[data-combobox-toggle="village-tract"]'
        );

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
            villageTractCombobox?.syncFromSelect();
        };

        townshipSelect.addEventListener('change', filterVillages);
        filterVillages();

        const registrationForm = townshipSelect.form;
        registrationForm?.addEventListener('submit', (event) => {
            const invalidCombobox = [
                [townshipCombobox, 'Choose a township from the suggestions.'],
                [villageTractCombobox, 'Choose a village tract from the suggestions.'],
            ].find(([combobox]) => combobox && !combobox.isSelectionValid());

            if (!invalidCombobox) {
                return;
            }

            event.preventDefault();
            const [combobox, message] = invalidCombobox;
            combobox.input.setCustomValidity(message);
            combobox.input.reportValidity();
        });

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
