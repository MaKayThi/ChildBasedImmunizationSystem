@extends('layouts.app')

@php
    $isEditing = $session !== null;
    $initialSessionType = old('session_type', $session?->session_type ?? 'catch_up');
    $initialMilestoneAge = old('milestone_age_months', $session?->milestone_age_months);
    $initialSelectedVaccineIds = old('vaccine_ids', $isEditing
        ? $session->vaccines->pluck('vaccine_id')->map(fn ($id) => (string) $id)->all()
        : []);
    $initialSelectedVaccineIds = is_array($initialSelectedVaccineIds)
        ? array_map('strval', $initialSelectedVaccineIds)
        : [];
    $initialSelectedChildren = old('children', $isEditing
        ? $session->children->pluck('child_id')->map(fn ($id) => (string) $id)->all()
        : []);
    $initialSelectedChildren = is_array($initialSelectedChildren)
        ? array_map('strval', $initialSelectedChildren)
        : [];
@endphp

@section('title', $isEditing ? 'Edit Vaccination Session' : 'Create Vaccination Session')
@section('description', 'Plan a vaccination session for one of your assigned villages.')

@section('content')
<section class="mx-auto max-w-5xl space-y-5" aria-labelledby="vaccination-session-form-heading">
    <header class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-teal-400 via-cyan-500 to-sky-600 px-5 py-5 text-white shadow-sm sm:px-7">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/20 text-white ring-1 ring-white/30">
                    <x-icon name="calendar-check" class="h-6 w-6" />
                </span>
                <div class="min-w-0">
                    <span class="inline-flex rounded-full bg-white/20 px-2.5 py-1 text-[9px] font-semibold uppercase tracking-[0.12em] text-white">Vaccination Session Setup</span>
                    <h2 id="vaccination-session-form-heading" class="mt-1 text-xl font-semibold tracking-tight sm:text-2xl">{{ $isEditing ? 'Edit Vaccination Session' : 'Create Vaccination Session' }}</h2>
                    <p class="mt-1 text-xs text-cyan-50 sm:text-sm">Schedule a session, select vaccines, assign a venue, and add eligible children.</p>
                </div>
            </div>
            <a href="{{ route('role.my-vaccination-sessions.index') }}" class="inline-flex shrink-0 items-center gap-2 rounded-lg border border-white/50 bg-white/95 px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-white">
                <x-icon name="arrow-left" class="h-4 w-4" />
                Back to Sessions List
            </a>
        </div>
        <span aria-hidden="true" class="pointer-events-none absolute -right-6 -top-10 h-40 w-40 rounded-full border border-white/15"></span>
        <span aria-hidden="true" class="pointer-events-none absolute -bottom-16 right-20 h-40 w-40 rounded-full border border-white/10"></span>
    </header>

    @if ($villages->isEmpty() || $milestoneAges->isEmpty() || $vaccines->isEmpty())
        <div role="status" class="surface-card flex items-start gap-3 p-4">
            <x-icon name="info" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
            <div>
                <p class="text-sm font-semibold text-slate-800">{{ $villages->isEmpty() ? 'No villages are currently assigned to you.' : ($vaccines->isEmpty() ? 'No active vaccines are configured.' : 'No active routine milestone guidelines are configured.') }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $villages->isEmpty() ? 'Contact an administrator to receive an active village assignment.' : ($vaccines->isEmpty() ? 'Contact an administrator to configure active vaccines.' : 'Catch-up sessions remain available when active guideline-backed child schedules are due.') }}</p>
            </div>
        </div>
    @endif

    <form
        method="POST"
        action="{{ $isEditing ? route('role.my-vaccination-sessions.update', ['session' => $session]) : route('role.my-vaccination-sessions.store') }}"
        class="space-y-5"
        x-data="{
            sessionType: @js($initialSessionType),
            milestoneAgeMonths: @js((string) $initialMilestoneAge),
            selectedVaccineIds: @js($initialSelectedVaccineIds),
            activeVaccines: @js($vaccines->map(fn ($vaccine) => [
                'vaccine_id' => (int) $vaccine->vaccine_id,
                'vaccine_name' => $vaccine->vaccine_name,
            ])->values()),
            villageId: @js((string) old('village_id', $session?->village_id ?? '')),
            sessionDate: @js(old('session_date', $session?->session_date?->toDateString() ?? today()->toDateString())),
            selectedChildren: @js($initialSelectedChildren),
            eligibleChildren: [],
            routineDoses: [],
            routineVaccineIds: [],
            routineVaccineOptions: [],
            vaccineDropdownOpen: false,
            loadingEligibleChildren: false,
            eligibilityError: '',
            childrenEndpoint: @js(route('role.my-vaccination-sessions.eligible-children')),
            sessionId: @js($session?->session_id),
            get vaccineOptions() {
                return this.sessionType === 'routine' ? this.routineVaccineOptions : this.activeVaccines;
            },
            get selectedVaccineNames() {
                return this.vaccineOptions
                    .filter(vaccine => this.selectedVaccineIds.includes(String(vaccine.vaccine_id)))
                    .map(vaccine => vaccine.vaccine_name);
            },
            selectAllEligibleChildren() { this.selectedChildren = this.eligibleChildren.filter(child => child.eligible || child.already_linked).map(child => String(child.id)); },
            async loadEligibleChildren() {
                this.eligibilityError = '';
                this.eligibleChildren = [];
                this.routineDoses = [];
                if (!this.sessionDate || (this.sessionType === 'routine' && !this.milestoneAgeMonths)) {
                    this.selectedChildren = [];
                    return;
                }
                if (this.sessionType === 'catch_up' && !this.villageId) {
                    this.selectedChildren = [];
                    return;
                }
                if (this.sessionType === 'catch_up' && this.selectedVaccineIds.length === 0) {
                    this.selectedChildren = [];
                    return;
                }

                this.loadingEligibleChildren = true;
                try {
                    const url = new URL(this.childrenEndpoint, window.location.origin);
                    if (this.villageId) url.searchParams.set('village_id', this.villageId);
                    url.searchParams.set('session_date', this.sessionDate);
                    url.searchParams.set('session_type', this.sessionType);
                    this.selectedVaccineIds.forEach(vaccineId => url.searchParams.append('vaccine_ids[]', vaccineId));
                    if (this.sessionType === 'routine') {
                        url.searchParams.set('milestone_age_months', this.milestoneAgeMonths);
                    }
                    if (this.sessionId) url.searchParams.set('session_id', this.sessionId);
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (!response.ok) throw new Error('Unable to load eligible children. Please check your selections and try again.');
                    const result = await response.json();
                    this.eligibleChildren = result.children;
                    this.routineDoses = result.routine_doses || [];
                    this.routineVaccineIds = result.routine_vaccine_ids || [];
                    this.routineVaccineOptions = result.routine_vaccines || [];
                    if (this.sessionType === 'routine') {
                        this.selectedVaccineIds = this.selectedVaccineIds.filter(id => this.routineVaccineIds.includes(Number(id)));
                    }
                    const availableIds = new Set(this.eligibleChildren.map(child => String(child.id)));
                    this.selectedChildren = this.selectedChildren.filter(id => availableIds.has(String(id)));
                } catch (error) {
                    this.eligibilityError = error.message || 'Unable to load eligible children.';
                } finally {
                    this.loadingEligibleChildren = false;
                }
            }
        }"
        x-init="loadEligibleChildren()"
    >
        @csrf
        @if ($isEditing)
            @method('PUT')
        @endif

        <section class="surface-card p-5 sm:p-6" aria-labelledby="session-details-heading">
            <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                <x-icon name="calendar-check" class="h-4 w-4 text-sky-700" />
                <div>
                    <h3 id="session-details-heading" class="text-sm font-semibold text-slate-900">Session Details &amp; Schedule</h3>
                    <p class="mt-0.5 text-[11px] text-slate-500">Set the session schedule, village, and venue.</p>
                </div>
            </div>

            <div class="grid gap-x-4 gap-y-4 sm:grid-cols-2">
                <div>
                    <label for="session_name" class="field-label">Session Name <span class="text-rose-600">*</span></label>
                    <input id="session_name" name="session_name" type="text" value="{{ old('session_name', $session?->session_name) }}" required maxlength="150" placeholder="e.g. Monthly Child Immunization Clinic" class="input-control">
                    <x-input-error :messages="$errors->get('session_name')" class="mt-1.5" />
                </div>
                <div>
                    <label for="session_type" class="field-label">Session Type <span class="text-rose-600">*</span></label>
                    <select id="session_type" name="session_type" x-model="sessionType" @change="loadEligibleChildren()" required class="input-control">
                        <option value="routine">Routine milestone</option>
                        <option value="catch_up">Catch-up / mixed-age</option>
                    </select>
                    <x-input-error :messages="$errors->get('session_type')" class="mt-1.5" />
                    <div x-show="sessionType === 'routine'" class="mt-3">
                        <label for="milestone_age_months" class="field-label">Milestone Age <span class="text-rose-600">*</span></label>
                        <select id="milestone_age_months" name="milestone_age_months" x-model="milestoneAgeMonths" @change="loadEligibleChildren()" :required="sessionType === 'routine'" :disabled="sessionType !== 'routine'" class="input-control">
                            <option value="">Select milestone age</option>
                            @foreach ($milestoneAges as $ageMonths)
                                <option value="{{ $ageMonths }}">{{ $ageMonths }} months</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('milestone_age_months')" class="mt-1.5" />
                    </div>
                </div>
                <div>
                    <span id="vaccine-selection-label" class="field-label">Vaccines <span class="text-rose-600">*</span></span>
                    <div class="relative" @click.outside="vaccineDropdownOpen = false" @keydown.escape.stop="vaccineDropdownOpen = false">
                        <button
                            id="vaccine_ids"
                            type="button"
                            @click="vaccineDropdownOpen = !vaccineDropdownOpen"
                            :aria-expanded="vaccineDropdownOpen"
                            aria-controls="vaccine-options"
                            aria-labelledby="vaccine-selection-label"
                            :disabled="vaccineOptions.length === 0"
                            class="input-control flex w-full items-center justify-between gap-3 text-left disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-400"
                        >
                            <span class="min-w-0 flex-1 truncate" x-text="selectedVaccineNames.length ? selectedVaccineNames.join(', ') : 'Select one or more vaccines'"></span>
                            <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <div
                            id="vaccine-options"
                            x-cloak
                            x-show="vaccineDropdownOpen"
                            x-transition.origin.top
                            role="group"
                            aria-labelledby="vaccine-selection-label"
                            class="absolute z-30 mt-1 max-h-60 w-full overflow-y-auto rounded-lg border border-slate-200 bg-white p-2 shadow-lg"
                        >
                            <template x-for="vaccine in vaccineOptions" :key="vaccine.vaccine_id">
                                <label class="flex cursor-pointer items-center gap-2 rounded-md px-2.5 py-2 text-sm text-slate-700 hover:bg-sky-50">
                                    <input
                                        type="checkbox"
                                        x-model="selectedVaccineIds"
                                        :value="String(vaccine.vaccine_id)"
                                        @change="loadEligibleChildren()"
                                        class="rounded border-slate-300 text-sky-700 focus:ring-sky-600"
                                    >
                                    <span x-text="vaccine.vaccine_name"></span>
                                </label>
                            </template>
                        </div>
                        <template x-for="vaccineId in selectedVaccineIds" :key="'selected-vaccine-' + vaccineId">
                            <input type="hidden" name="vaccine_ids[]" :value="vaccineId">
                        </template>
                    </div>
                    <p class="mt-1 text-[10px] text-slate-500">Choose one or more vaccines. Only children with an incomplete, eligible dose for the selected vaccines will appear.</p>
                    <p x-show="sessionType === 'routine' && !milestoneAgeMonths" class="mt-1 text-[10px] text-slate-500">Select a milestone age to load vaccines for that milestone.</p>
                    <p x-show="sessionType === 'routine' && milestoneAgeMonths && !villageId" class="mt-1 text-[10px] text-slate-500">Select an assigned village to load eligible children.</p>
                    <p x-show="sessionType === 'routine' && milestoneAgeMonths && villageId && !loadingEligibleChildren && vaccineOptions.length === 0" class="mt-1 text-[10px] text-amber-700">No active vaccines are configured for this milestone and session date.</p>
                    <x-input-error :messages="$errors->get('vaccine_ids')" class="mt-1.5" />
                    <x-input-error :messages="$errors->get('vaccine_ids.*')" class="mt-1.5" />
                </div>
                <div>
                    <label for="village_id" class="field-label">Village <span class="text-rose-600">*</span></label>
                    <select id="village_id" name="village_id" x-model="villageId" @change="loadEligibleChildren()" required class="input-control">
                        <option value="">Select assigned village</option>
                        @foreach ($villages as $village)
                            <option value="{{ $village->id }}" @selected((string) old('village_id', $session?->village_id) === (string) $village->id)>{{ $village->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('village_id')" class="mt-1.5" />
                </div>
                <div>
                    <label for="location" class="field-label">Session Location <span class="text-rose-600">*</span></label>
                    <input id="location" name="location" type="text" value="{{ old('location', $session?->location) }}" required maxlength="255" placeholder="e.g. Village Health Center" class="input-control">
                    <x-input-error :messages="$errors->get('location')" class="mt-1.5" />
                </div>
                <div>
                    <label for="session_date" class="field-label">Session Date <span class="text-rose-600">*</span></label>
                    <input id="session_date" name="session_date" type="date" x-model="sessionDate" @change="loadEligibleChildren()" value="{{ old('session_date', $session?->session_date?->toDateString() ?? today()->toDateString()) }}" min="{{ $isEditing ? '' : today()->toDateString() }}" required class="input-control">
                    <x-input-error :messages="$errors->get('session_date')" class="mt-1.5" />
                </div>
                <div>
                    <label for="start_time" class="field-label">Start Time <span class="text-rose-600">*</span></label>
                    <input id="start_time" name="start_time" type="time" value="{{ old('start_time', $session?->start_time ? substr($session->start_time, 0, 5) : '') }}" required class="input-control">
                    <x-input-error :messages="$errors->get('start_time')" class="mt-1.5" />
                </div>
                <div>
                    <label for="end_time" class="field-label">End Time</label>
                    <input id="end_time" name="end_time" type="time" value="{{ old('end_time', $session?->end_time ? substr($session->end_time, 0, 5) : '') }}" class="input-control">
                    <x-input-error :messages="$errors->get('end_time')" class="mt-1.5" />
                </div>
                @if ($isEditing)
                    <div>
                        <label for="status" class="field-label">Status <span class="text-rose-600">*</span></label>
                        <select id="status" name="status" required class="input-control">
                            @foreach ($statuses as $key => $label)
                                <option value="{{ $key }}" @selected(old('status', strtolower($session->status?->key ?? 'planned')) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('status')" class="mt-1.5" />
                    </div>
                @endif
            </div>
        </section>

        <section class="surface-card p-5 sm:p-6" aria-labelledby="eligible-children-heading">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-icon name="users" class="h-4 w-4 text-sky-700" />
                        <h3 id="eligible-children-heading" class="text-sm font-semibold text-slate-900">Eligible Children</h3>
                        <span class="rounded-full bg-cyan-50 px-2.5 py-1 text-[9px] font-semibold text-cyan-800">Guideline-Based Doses</span>
                    </div>
                    <p class="mt-1 max-w-2xl text-xs leading-5 text-slate-500">Only children with a due, incomplete dose that meets the active guideline’s age, interval, date, and eligibility rules are listed. Choose who to include in this session.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="selectAllEligibleChildren()" :disabled="eligibleChildren.length === 0" class="btn-secondary !py-2 !text-xs">Select All</button>
                    <button type="button" @click="selectedChildren = []" :disabled="selectedChildren.length === 0" class="btn-secondary !py-2 !text-xs">Clear</button>
                </div>
            </div>

            <p class="mb-3 text-[10px] text-amber-700">Eligibility reflects configured guideline records. Confirm clinical rules against authorized Myanmar EPI guidance before use; seeded examples are not clinical approval.</p>
            <div x-show="sessionType === 'routine' && routineDoses.length > 0" class="mb-3 flex flex-wrap gap-2">
                <template x-for="dose in routineDoses" :key="dose.vaccine_id + '-' + dose.dose_number">
                    <span class="rounded-full bg-sky-50 px-3 py-1.5 text-[10px] font-medium text-sky-800" x-text="dose.vaccine_name + ' · Dose ' + dose.dose_number"></span>
                </template>
            </div>
            <p x-show="sessionType === 'routine' && milestoneAgeMonths && routineDoses.length === 0 && !loadingEligibleChildren" class="mb-3 text-xs text-amber-700">No active guideline doses apply to this milestone on the selected session date.</p>
            <div class="mb-3 flex flex-wrap items-center gap-x-4 gap-y-1 rounded-lg bg-sky-50 px-3 py-2 text-xs">
                <span class="font-medium text-sky-900"><span x-text="eligibleChildren.filter(child => child.eligible).length"></span> eligible</span>
                <span class="text-slate-600"><span x-text="selectedChildren.length"></span> selected</span>
                <span x-show="loadingEligibleChildren" class="text-slate-500" role="status">Checking schedules…</span>
            </div>
            <p x-show="eligibilityError" x-text="eligibilityError" role="alert" class="mb-3 text-xs font-medium text-rose-700"></p>
            <p x-show="!loadingEligibleChildren && !eligibilityError && ((!villageId && sessionType === 'catch_up') || selectedVaccineIds.length === 0 || (sessionType === 'routine' && !milestoneAgeMonths))" class="rounded-lg border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center text-xs text-slate-500">Select a session type, village, date, at least one vaccine, and (for routine sessions) milestone age to load eligible children.</p>
            <p x-show="!loadingEligibleChildren && !eligibilityError && villageId && (sessionType === 'catch_up' || milestoneAgeMonths) && eligibleChildren.filter(child => child.eligible).length === 0 && eligibleChildren.length === 0" class="rounded-lg border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center text-xs text-slate-500">No children have due doses that meet the active guideline rules on this session date.</p>
            <p x-show="!loadingEligibleChildren && !eligibilityError && eligibleChildren.length > 0 && eligibleChildren.filter(child => child.eligible).length === 0" class="rounded-lg border border-dashed border-slate-200 bg-slate-50/60 px-4 py-4 text-xs text-slate-500">There are no currently eligible doses. Previously linked children are listed to preserve this session’s existing roster; they cannot be added to a new session without an eligible dose.</p>
            <div x-show="eligibleChildren.length > 0" class="max-h-80 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200">
                <template x-for="child in eligibleChildren" :key="child.id">
                    <label class="flex cursor-pointer items-start gap-3 px-3 py-3 hover:bg-sky-50/60">
                        <input type="checkbox" name="children[]" :value="String(child.id)" x-model="selectedChildren" class="mt-0.5 rounded border-slate-300 text-sky-700 focus:ring-sky-600">
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="text-xs font-semibold text-slate-800" x-text="child.name"></span>
                                <span class="text-[10px] text-slate-500" x-text="child.age === null ? 'Age not recorded' : child.age"></span>
                            </span>
                            <span class="mt-1 block text-[10px] text-slate-500">Parent / Guardian: <span x-text="child.guardian"></span></span>
                            <span x-show="child.doses.length" class="mt-1 block text-[10px] text-sky-800">Due for:
                                <span x-text="child.doses.map(dose => dose.vaccine_name + ' · Dose ' + dose.dose_number).join(', ')"></span>
                            </span>
                            <span x-show="child.already_linked && !child.vaccines.length" class="mt-1 block text-[10px] text-slate-500">Previously added to this session</span>
                        </span>
                    </label>
                </template>
            </div>
            <x-input-error :messages="$errors->get('children')" class="mt-2" />
        </section>

        <section class="surface-card p-5 sm:p-6" aria-labelledby="session-notes-heading">
            <div class="mb-4 flex items-center gap-2">
                <x-icon name="pencil" class="h-4 w-4 text-sky-700" />
                <h3 id="session-notes-heading" class="text-sm font-semibold text-slate-900">Additional Notes</h3>
            </div>
            <label for="notes" class="sr-only">Additional notes</label>
            <textarea id="notes" name="notes" rows="3" maxlength="2000" placeholder="Add any preparation or coordination notes..." class="input-control">{{ old('notes', $session?->notes) }}</textarea>
            <x-input-error :messages="$errors->get('notes')" class="mt-1.5" />
        </section>

        <div class="sticky bottom-0 z-30 flex flex-col gap-3 border-t border-slate-200 bg-white/95 px-4 py-3 shadow-[0_-8px_24px_rgba(15,23,42,0.06)] backdrop-blur sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <p class="text-xs text-slate-500"><span class="font-semibold text-rose-600">*</span> Required fields. {{ $isEditing ? 'Changes are saved when you save the session.' : 'Changes are saved when you create the session.' }}</p>
            <div class="flex flex-col-reverse gap-2 sm:flex-row">
                <a href="{{ route('role.my-vaccination-sessions.index') }}" class="btn-secondary justify-center">Cancel</a>
                <button type="submit" @disabled($villages->isEmpty()) class="btn-primary justify-center">
                    <x-icon name="check" class="h-4 w-4" />
                    {{ $isEditing ? 'Save Changes' : 'Create Vaccination Session' }}
                </button>
            </div>
        </div>
    </form>
</section>
@endsection
