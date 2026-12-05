@extends('layouts.app')

@php
    $isEditing = $session !== null;
    $initialVaccines = old('vaccines', $isEditing
        ? $session->vaccines->map(fn ($item) => ['vaccine_id' => (string) $item->vaccine_id, 'planned_quantity' => $item->planned_quantity])->values()->all()
        : [['vaccine_id' => '', 'planned_quantity' => 1]]);
    if ($initialVaccines === []) {
        $initialVaccines = [['vaccine_id' => '', 'planned_quantity' => 1]];
    }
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
    <nav aria-label="Breadcrumb" class="text-xs font-medium text-slate-500">
        <a href="{{ route('role.my-vaccination-sessions.index') }}" class="hover:text-sky-700">Vaccination Sessions</a>
        <span class="mx-1.5 text-slate-300">/</span>
        <span class="text-sky-800">{{ $isEditing ? 'Edit Session' : 'Create Session' }}</span>
    </nav>

    <header>
        <h2 id="vaccination-session-form-heading" class="text-2xl font-semibold tracking-tight text-slate-900">{{ $isEditing ? 'Edit Vaccination Session' : 'Create Vaccination Session' }}</h2>
        <p class="mt-1 text-sm text-slate-500">Plan a vaccination session for one of your assigned villages.</p>
    </header>

    @if ($villages->isEmpty() || $vaccines->isEmpty())
        <div role="status" class="surface-card flex items-start gap-3 p-4">
            <x-icon name="info" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
            <div>
                <p class="text-sm font-semibold text-slate-800">{{ $villages->isEmpty() ? 'No villages are currently assigned to you.' : 'No active vaccines are available.' }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $villages->isEmpty() ? 'Contact an administrator to receive an active village assignment.' : 'Ask an administrator to activate a vaccine before creating a session.' }}</p>
            </div>
        </div>
    @endif

    <form
        method="POST"
        action="{{ $isEditing ? route('role.my-vaccination-sessions.update', ['session' => $session]) : route('role.my-vaccination-sessions.store') }}"
        class="surface-card p-5 sm:p-7"
        x-data="{
            vaccines: @js($initialVaccines),
            villageId: @js((string) old('village_id', $session?->village_id ?? '')),
            sessionDate: @js(old('session_date', $session?->session_date?->toDateString() ?? today()->toDateString())),
            selectedChildren: @js($initialSelectedChildren),
            eligibleChildren: [],
            loadingEligibleChildren: false,
            eligibilityError: '',
            childrenEndpoint: @js(route('role.my-vaccination-sessions.eligible-children')),
            sessionId: @js($session?->session_id),
            addVaccine() { this.vaccines.push({ vaccine_id: '', planned_quantity: 1 }); },
            removeVaccine(index) { if (this.vaccines.length > 1) { this.vaccines.splice(index, 1); this.loadEligibleChildren(); } },
            selectAllEligibleChildren() { this.selectedChildren = this.eligibleChildren.map(child => String(child.id)); },
            async loadEligibleChildren() {
                const vaccineIds = [...new Set(this.vaccines.map(item => String(item.vaccine_id || '')).filter(Boolean))];
                this.eligibilityError = '';
                this.eligibleChildren = [];
                if (!this.villageId || !this.sessionDate || vaccineIds.length === 0) {
                    this.selectedChildren = [];
                    return;
                }

                this.loadingEligibleChildren = true;
                try {
                    const url = new URL(this.childrenEndpoint, window.location.origin);
                    url.searchParams.set('village_id', this.villageId);
                    url.searchParams.set('session_date', this.sessionDate);
                    vaccineIds.forEach(id => url.searchParams.append('vaccine_ids[]', id));
                    if (this.sessionId) url.searchParams.set('session_id', this.sessionId);
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (!response.ok) throw new Error('Unable to load eligible children. Please check your selections and try again.');
                    const result = await response.json();
                    this.eligibleChildren = result.children;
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

        <section aria-labelledby="session-details-heading">
            <div class="mb-5">
                <h3 id="session-details-heading" class="text-sm font-semibold text-slate-900">Session Details</h3>
                <p class="mt-1 text-xs text-slate-500">Set the session schedule, village, and venue.</p>
            </div>

            <div class="grid gap-x-5 gap-y-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="session_name" class="field-label">Session Name <span class="text-rose-600">*</span></label>
                    <input id="session_name" name="session_name" type="text" value="{{ old('session_name', $session?->session_name) }}" required maxlength="150" placeholder="e.g. Monthly Child Immunization Clinic" class="input-control">
                    <x-input-error :messages="$errors->get('session_name')" class="mt-1.5" />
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
                <div class="grid grid-cols-2 gap-3">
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

        <section class="mt-6 border-t border-slate-100 pt-5" aria-labelledby="session-vaccines-heading">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 id="session-vaccines-heading" class="text-sm font-semibold text-slate-900">Vaccines Planned</h3>
                    <p class="mt-1 text-xs text-slate-500">Choose each vaccine and the planned number of doses.</p>
                </div>
                <button type="button" @click="addVaccine()" class="btn-secondary !py-2">
                    <x-icon name="plus" class="h-4 w-4" /> Add Vaccine
                </button>
            </div>

            <div class="space-y-3">
                <template x-for="(item, index) in vaccines" :key="index">
                    <div class="grid gap-3 rounded-xl border border-slate-100 bg-slate-50/60 p-3 sm:grid-cols-[minmax(0,1fr)_12rem_auto] sm:items-end">
                        <div>
                            <label :for="'vaccine-' + index" class="field-label">Vaccine <span class="text-rose-600">*</span></label>
                            <select :id="'vaccine-' + index" :name="'vaccines[' + index + '][vaccine_id]'" x-model="item.vaccine_id" @change="loadEligibleChildren()" required class="input-control">
                                <option value="">Select vaccine</option>
                                @foreach ($vaccines as $vaccine)
                                    <option value="{{ $vaccine->vaccine_id }}">{{ $vaccine->vaccine_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label :for="'quantity-' + index" class="field-label">Planned Doses <span class="text-rose-600">*</span></label>
                            <input :id="'quantity-' + index" :name="'vaccines[' + index + '][planned_quantity]'" x-model="item.planned_quantity" type="number" min="1" max="2147483647" required class="input-control">
                        </div>
                        <button type="button" @click="removeVaccine(index)" :disabled="vaccines.length === 1" class="inline-flex h-10 items-center justify-center gap-1 rounded-lg px-3 text-xs font-semibold text-rose-700 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-40" aria-label="Remove vaccine">
                            <x-icon name="trash-2" class="h-4 w-4" /> Remove
                        </button>
                    </div>
                </template>
            </div>
            <x-input-error :messages="$errors->get('vaccines')" class="mt-2" />
            @foreach ($errors->getMessages() as $field => $messages)
                @if (str_starts_with($field, 'vaccines.'))
                    <p class="mt-1 text-xs text-rose-600">{{ $messages[0] }}</p>
                @endif
            @endforeach
        </section>

        <section class="mt-6 border-t border-slate-100 pt-5" aria-labelledby="eligible-children-heading">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 id="eligible-children-heading" class="text-sm font-semibold text-slate-900">Eligible Children</h3>
                    <p class="mt-1 max-w-2xl text-xs leading-5 text-slate-500">Children with an incomplete schedule for a selected vaccine, due on or before the session date, are listed here. Choose who to include in this session.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="selectAllEligibleChildren()" :disabled="eligibleChildren.length === 0" class="btn-secondary !py-2">Select All</button>
                    <button type="button" @click="selectedChildren = []" :disabled="selectedChildren.length === 0" class="btn-secondary !py-2">Clear</button>
                </div>
            </div>

            <div class="mb-3 flex flex-wrap items-center gap-x-4 gap-y-1 rounded-lg bg-sky-50 px-3 py-2 text-xs">
                <span class="font-medium text-sky-900"><span x-text="eligibleChildren.length"></span> eligible</span>
                <span class="text-slate-600"><span x-text="selectedChildren.length"></span> selected</span>
                <span x-show="loadingEligibleChildren" class="text-slate-500" role="status">Checking schedules…</span>
            </div>
            <p x-show="eligibilityError" x-text="eligibilityError" role="alert" class="mb-3 text-xs font-medium text-rose-700"></p>
            <p x-show="!loadingEligibleChildren && !eligibilityError && (!villageId || vaccines.every(item => !item.vaccine_id))" class="rounded-lg border border-dashed border-slate-200 px-4 py-6 text-center text-xs text-slate-500">Select a village and at least one vaccine to load eligible children.</p>
            <p x-show="!loadingEligibleChildren && !eligibilityError && villageId && vaccines.some(item => item.vaccine_id) && eligibleChildren.length === 0" class="rounded-lg border border-dashed border-slate-200 px-4 py-6 text-center text-xs text-slate-500">No children have an incomplete matching schedule due by this session date.</p>
            <div x-show="eligibleChildren.length > 0" class="max-h-80 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-100">
                <template x-for="child in eligibleChildren" :key="child.id">
                    <label class="flex cursor-pointer items-start gap-3 px-3 py-3 hover:bg-sky-50/60">
                        <input type="checkbox" name="children[]" :value="String(child.id)" x-model="selectedChildren" class="mt-0.5 rounded border-slate-300 text-sky-700 focus:ring-sky-600">
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="text-xs font-semibold text-slate-800" x-text="child.name"></span>
                                <span class="text-[10px] text-slate-500" x-text="child.age === null ? 'Age not recorded' : child.age + ' years'"></span>
                            </span>
                            <span class="mt-1 block text-[10px] text-slate-500">Parent / Guardian: <span x-text="child.guardian"></span></span>
                            <span x-show="child.vaccines.length" class="mt-1 block text-[10px] text-sky-800">Due for: <span x-text="child.vaccines.join(', ')"></span></span>
                            <span x-show="child.already_linked && !child.vaccines.length" class="mt-1 block text-[10px] text-slate-500">Previously added to this session</span>
                        </span>
                    </label>
                </template>
            </div>
            <x-input-error :messages="$errors->get('children')" class="mt-2" />
        </section>

        <section class="mt-6 border-t border-slate-100 pt-5" aria-labelledby="session-notes-heading">
            <h3 id="session-notes-heading" class="text-sm font-semibold text-slate-900">Additional Notes</h3>
            <label for="notes" class="sr-only">Additional notes</label>
            <textarea id="notes" name="notes" rows="3" maxlength="2000" placeholder="Add any preparation or coordination notes..." class="input-control mt-3">{{ old('notes', $session?->notes) }}</textarea>
            <x-input-error :messages="$errors->get('notes')" class="mt-1.5" />
        </section>

        <div class="mt-6 flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-slate-400">* Required fields. Notifications are not sent from this form.</p>
            <div class="flex flex-col-reverse gap-2 sm:flex-row">
                <a href="{{ route('role.my-vaccination-sessions.index') }}" class="btn-secondary">Cancel</a>
                <button type="submit" @disabled($villages->isEmpty() || $vaccines->isEmpty()) class="btn-primary">
                    <x-icon name="save" class="h-4 w-4" />
                    {{ $isEditing ? 'Save Changes' : 'Create Session' }}
                </button>
            </div>
        </div>
    </form>
</section>
@endsection
