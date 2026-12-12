
@extends('layouts.app')

@section('title', 'Add Vaccination Record')
@section('description', 'Record a vaccine dose after it has actually been administered to a child.')

@section('content')
<section class="mx-auto max-w-5xl space-y-5" aria-labelledby="create-vaccination-record-heading">
    <nav aria-label="Breadcrumb" class="text-xs font-medium text-slate-500">
        <a href="{{ route('role.vaccination-records.index') }}" class="hover:text-sky-700">Vaccination Records</a>
        <span class="mx-1.5 text-slate-300">/</span>
        <span class="text-sky-800">Add Vaccination Record</span>
    </nav>

    <header>
        <h2 id="create-vaccination-record-heading" class="text-2xl font-semibold tracking-tight text-slate-900">Add Vaccination Record</h2>
        <p class="mt-1 text-sm text-slate-500">Record a vaccine dose after it has actually been administered to a child.</p>
    </header>

    @if ($children->isEmpty() || $vaccines->isEmpty())
        <div role="status" class="surface-card flex items-start gap-3 p-4">
            <x-icon name="info" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
            <div>
                <p class="text-sm font-semibold text-slate-800">
                    {{ $children->isEmpty() ? 'No children are available in your assigned villages.' : 'No active vaccines are available.' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $children->isEmpty() ? 'Ask an administrator to check your village assignment or child registration.' : 'Ask an administrator to add or activate vaccine master data.' }}
                </p>
            </div>
        </div>
    @endif

    <form
        method="POST"
        action="{{ route('role.vaccination-records.store') }}"
        class="surface-card p-5 sm:p-7"
        x-data="{
            selectedChildId: @js((string) old('child_id', '')),
            childInfo: @js($children->keyBy('child_id'))
        }"
    >
        @csrf

        <section aria-labelledby="child-information-heading">
            <div class="mb-5">
                <h3 id="child-information-heading" class="text-sm font-semibold text-slate-900">1. Child Information</h3>
                <p class="mt-1 text-xs text-slate-500">Select the registered child who received the vaccination.</p>
            </div>

            <div class="grid gap-x-5 gap-y-4 sm:grid-cols-2">
                <div>
                    <label for="child_id" class="field-label">
                        Child ID <span class="text-rose-600">*</span>
                    </label>

                    <select
                        id="child_id"
                        name="child_id"
                        required
                        x-model="selectedChildId"
                        class="input-control"
                    >
                        <option value="">Select Child</option>

                        @foreach ($children as $child)
                            <option
                                value="{{ $child->child_id }}"
                                @selected((string) old('child_id') === (string) $child->child_id)
                            >
                                CH-{{ str_pad((string) $child->child_id, 5, '0', STR_PAD_LEFT) }}
                                · {{ $child->full_name }}
                            </option>
                        @endforeach
                    </select>

                    <x-input-error :messages="$errors->get('child_id')" class="mt-1.5" />
                </div>

                <div>
                    <label for="child_name" class="field-label">Child Name</label>
                    <input
                        id="child_name"
                        type="text"
                        :value="childInfo[selectedChildId]?.full_name || ''"
                        readonly
                        class="input-control bg-slate-50 text-slate-600"
                    >
                </div>

                <div>
                    <label for="village_name" class="field-label">Village</label>
                    <input
                        id="village_name"
                        type="text"
                        :value="
                            childInfo[selectedChildId]?.guardian?.ward?.name
                            || childInfo[selectedChildId]?.guardian?.user?.user_addresses?.[0]?.ward?.name
                            || ''
                        "
                        readonly
                        class="input-control bg-slate-50 text-slate-600"
                    >
                </div>

                <div>
                    <label for="guardian_name" class="field-label">Parent / Guardian Name</label>
                    <input
                        id="guardian_name"
                        type="text"
                        :value="childInfo[selectedChildId]?.guardian?.full_name || ''"
                        readonly
                        class="input-control bg-slate-50 text-slate-600"
                    >
                </div>
            </div>
        </section>

        <section class="mt-6 border-t border-slate-100 pt-5" aria-labelledby="vaccination-information-heading">
            <div class="mb-5">
                <h3 id="vaccination-information-heading" class="text-sm font-semibold text-slate-900">2. Vaccination Information</h3>
                <p class="mt-1 text-xs text-slate-500">Enter the details of the vaccine dose administered.</p>
            </div>

            <div class="grid gap-x-5 gap-y-4 sm:grid-cols-2">
                <div>
                    <label for="session_id" class="field-label">Vaccination Session ID</label>

                    <select id="session_id" name="session_id" class="input-control">
                        <option value="">Select Session (Optional)</option>

                        @foreach ($sessions as $session)
                            <option
                                value="{{ $session->session_id }}"
                                @selected((string) old('session_id') === (string) $session->session_id)
                            >
                                {{ $session->session_name ?: 'Vaccination Session' }}
                                · {{ $session->session_date->format('d M Y') }}
                                · {{ $session->village?->name }}
                            </option>
                        @endforeach
                    </select>

                    <x-input-error :messages="$errors->get('session_id')" class="mt-1.5" />
                </div>

                <div>
                    <label for="vaccine_id" class="field-label">
                        Vaccine Name <span class="text-rose-600">*</span>
                    </label>

                    <select id="vaccine_id" name="vaccine_id" required class="input-control">
                        <option value="">Select Vaccine</option>

                        @foreach ($vaccines as $vaccine)
                            <option
                                value="{{ $vaccine->vaccine_id }}"
                                @selected((string) old('vaccine_id') === (string) $vaccine->vaccine_id)
                            >
                                {{ $vaccine->vaccine_name }}
                            </option>
                        @endforeach
                    </select>

                    <x-input-error :messages="$errors->get('vaccine_id')" class="mt-1.5" />
                </div>

                <div>
                    <label for="dose_number" class="field-label">
                        Dose Number <span class="text-rose-600">*</span>
                    </label>

                    <select id="dose_number" name="dose_number" required class="input-control">
                        <option value="">Select Dose Number</option>

                        @foreach (range(1, 10) as $doseNumber)
                            <option
                                value="{{ $doseNumber }}"
                                @selected((string) old('dose_number') === (string) $doseNumber)
                            >
                                Dose {{ $doseNumber }}
                            </option>
                        @endforeach
                    </select>

                    <x-input-error :messages="$errors->get('dose_number')" class="mt-1.5" />
                </div>

                <div>
                    <label for="administered_at" class="field-label">
                        Date Given <span class="text-rose-600">*</span>
                    </label>

                    <input
                        id="administered_at"
                        name="administered_at"
                        type="date"
                        value="{{ old('administered_at', today()->toDateString()) }}"
                        max="{{ today()->toDateString() }}"
                        required
                        class="input-control"
                    >

                    <x-input-error :messages="$errors->get('administered_at')" class="mt-1.5" />
                </div>

                <div>
                    <label for="health_worker" class="field-label">Health Worker</label>
                    <input
                        id="health_worker"
                        type="text"
                        value="{{ $workerName }}"
                        readonly
                        class="input-control bg-slate-50 text-slate-600"
                    >
                </div>
            </div>
        </section>

        <div class="mt-6 flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-slate-400">
                * Required fields. Record only a vaccine dose that has actually been administered.
            </p>

            <div class="flex flex-col-reverse gap-2 sm:flex-row">
                <a href="{{ route('role.vaccination-records.index') }}" class="btn-secondary">
                    Cancel
                </a>

                <button
                    type="submit"
                    @disabled($children->isEmpty() || $vaccines->isEmpty())
                    class="btn-primary"
                >
                    <x-icon name="save" class="h-4 w-4" />
                    Save Record
                </button>
            </div>
        </div>
    </form>
</section>
@endsection
