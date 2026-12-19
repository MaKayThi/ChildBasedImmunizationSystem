@extends('layouts.app')

@section('title', 'Registration Details')
@section('description', 'Review the submitted child information and verify it or request a correction.')

@section('content')
<section class="mx-auto max-w-5xl space-y-5" aria-labelledby="registration-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.my-villages.index') }}" class="hover:text-sky-700">My Villages</a>
        <span class="mx-1 text-slate-300">/</span>
        <a href="{{ route('role.children.index') }}" class="hover:text-sky-700">Child Management</a>
        <span class="mx-1 text-slate-300">/</span> Registration Details
    </nav>

    <header class="surface-card flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-sky-700">REG-{{ str_pad((string) $registration->registration_id, 3, '0', STR_PAD_LEFT) }}</p>
            <h2 id="registration-heading" class="mt-1 text-xl font-semibold text-slate-900">{{ $registration->child_name }}</h2>
            <p class="mt-1 text-sm text-slate-500">Submitted by {{ $registration->parent?->name ?: $registration->parent?->email }} · {{ $registration->created_at?->format('d M Y') }}</p>
        </div>
        @if ($registration->status === \App\Models\ChildRegistration::STATUS_PENDING)
            <span class="rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700">Pending Verification</span>
        @elseif ($registration->status === \App\Models\ChildRegistration::STATUS_CORRECTION_REQUESTED)
            <span class="rounded-full bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700">Correction Requested</span>
        @else
            <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">Verified</span>
        @endif
    </header>

    @if ($registration->status === \App\Models\ChildRegistration::STATUS_CORRECTION_REQUESTED && $registration->correction_note)
        <aside class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-semibold">Correction requested</p>
            <p class="mt-1">{{ $registration->correction_note }}</p>
        </aside>
    @endif

    <section class="surface-card p-5 sm:p-6" aria-labelledby="submitted-details-heading">
        <h3 id="submitted-details-heading" class="text-base font-semibold text-slate-900">Child Information</h3>
        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
            <div><dt class="text-xs font-medium text-slate-500">Child name</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->child_name }}</dd></div>
            <div><dt class="text-xs font-medium text-slate-500">Date of birth</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->date_of_birth?->format('d M Y') }}</dd></div>
            <div><dt class="text-xs font-medium text-slate-500">Sex</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->sexValue?->label ?? 'Not provided' }}</dd></div>
            <div><dt class="text-xs font-medium text-slate-500">Birth weight</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->birth_weight ? $registration->birth_weight.' kg' : 'Not provided' }}</dd></div>
            <div><dt class="text-xs font-medium text-slate-500">Place of birth</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->place_of_birth ?: 'Not provided' }}</dd></div>
            <div><dt class="text-xs font-medium text-slate-500">Birth registration number</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->birth_registration_number ?: 'Not provided' }}</dd></div>
            <div><dt class="text-xs font-medium text-slate-500">Village</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->ward?->name ?? 'Village unavailable' }}{{ $registration->ward?->township?->name ? ' · '.$registration->ward->township->name : '' }}</dd></div>
        </dl>
        <div class="mt-5 border-t border-slate-100 pt-4">
            <h4 class="text-sm font-semibold text-slate-900">Parent-reported previous doses</h4>
            @if ($registration->priorVaccinations->isNotEmpty())
                <ul class="mt-3 space-y-2">
                    @foreach ($registration->priorVaccinations as $vaccination)
                        <li class="rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-700">
                            {{ $vaccination->vaccine?->vaccine_name ?? 'Vaccine unavailable' }} · Dose {{ $vaccination->dose_number }}
                            <span class="text-slate-500">· Parent date: {{ $vaccination->reported_administered_at?->format('d M Y') ?? 'Unknown' }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-2 text-sm text-slate-500">No prior doses were reported.</p>
            @endif
            <p class="mt-3 text-xs text-slate-500">Parent reports are not official vaccination records until you verify each dose and its administration date.</p>
        </div>
    </section>

    <section class="surface-card p-5 sm:p-6" aria-labelledby="parent-details-heading">
        <h3 id="parent-details-heading" class="text-base font-semibold text-slate-900">Parent / Guardian</h3>
        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
            <div><dt class="text-xs font-medium text-slate-500">Name</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->parent?->name ?: 'Not provided' }}</dd></div>
            <div><dt class="text-xs font-medium text-slate-500">Email</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->parent?->email }}</dd></div>
            <div><dt class="text-xs font-medium text-slate-500">Phone</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->parent?->phone ?: 'Not provided' }}</dd></div>
        </dl>
    </section>

    @if ($registration->status === \App\Models\ChildRegistration::STATUS_PENDING)
        <div class="grid gap-5 lg:grid-cols-2">
            <form method="POST" action="{{ route('role.children.registrations.correction', ['childRegistration' => $registration]) }}" class="surface-card space-y-4 p-5 sm:p-6">
                @csrf
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Request a Correction</h3>
                    <p class="mt-1 text-xs text-slate-500">Explain what the parent needs to correct. They can then update and resubmit.</p>
                </div>
                <label class="block">
                    <span class="mb-1.5 block text-sm font-medium text-slate-700">Correction details</span>
                    <textarea name="correction_note" rows="4" required minlength="5" maxlength="2000" class="input-control" placeholder="Describe the information that needs to be corrected.">{{ old('correction_note') }}</textarea>
                    @error('correction_note')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                </label>
                <button type="submit" class="btn-secondary">Send Correction Request</button>
            </form>

            <form method="POST" action="{{ route('role.children.registrations.verify', ['childRegistration' => $registration]) }}" class="surface-card flex flex-col items-start justify-between gap-5 p-5 sm:p-6">
                @csrf
                <div>
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700"><x-icon name="check-circle" class="h-5 w-5" /></span>
                    <h3 class="mt-3 text-base font-semibold text-slate-900">Verify Registration</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-500">Confirm the registration details. Any reported prior dose must have a Health Worker-confirmed administration date before it is added to the child’s official history.</p>
                    @if ($registration->priorVaccinations->isNotEmpty())
                        <div class="mt-4 space-y-3">
                            @foreach ($registration->priorVaccinations as $vaccination)
                                <label class="block rounded-lg border border-slate-200 p-3">
                                    <span class="block text-sm font-medium text-slate-800">{{ $vaccination->vaccine?->vaccine_name ?? 'Vaccine unavailable' }} · Dose {{ $vaccination->dose_number }}</span>
                                    <span class="mt-2 block text-xs text-slate-500">Confirm or correct the administration date</span>
                                    <input type="date"
                                        name="verified_dose_dates[{{ $vaccination->getKey() }}]"
                                        value="{{ old('verified_dose_dates.'.$vaccination->getKey(), $vaccination->reported_administered_at?->toDateString()) }}"
                                        min="{{ $registration->date_of_birth?->toDateString() }}"
                                        max="{{ today()->toDateString() }}"
                                        required
                                        class="input-control mt-1">
                                    @error('verified_dose_dates.'.$vaccination->getKey())<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                                </label>
                            @endforeach
                            <label class="flex items-start gap-2 text-xs leading-5 text-slate-600">
                                <input type="checkbox" name="confirm_previous_vaccinations" value="1" @checked(old('confirm_previous_vaccinations')) class="mt-0.5 rounded border-slate-300 text-sky-700 focus:ring-sky-600">
                                <span>I reviewed and confirm these prior vaccine doses and dates.</span>
                            </label>
                            @error('confirm_previous_vaccinations')<span class="block text-xs text-rose-600">{{ $message }}</span>@enderror
                        </div>
                    @endif
                </div>
                <button type="submit" class="btn-primary">Verify Child</button>
            </form>
        </div>
    @elseif ($registration->status === \App\Models\ChildRegistration::STATUS_VERIFIED)
        <aside class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            Verified {{ $registration->reviewed_at?->format('d M Y') }} by {{ $registration->reviewer?->name ?? 'Health Worker' }}.
        </aside>
    @endif
</section>
@endsection
