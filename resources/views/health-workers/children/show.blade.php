@extends('layouts.app')

@section('title', 'Registration Details')
@section('description', 'Review submitted child information and confirm reported vaccination dates.')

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

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1.5fr)_minmax(18rem,1fr)]">
        <section class="surface-card overflow-hidden" aria-labelledby="submitted-details-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 id="submitted-details-heading" class="text-base font-semibold text-slate-900">Submitted Child Information</h3>
                <p class="mt-1 text-xs text-slate-500">Review the details provided by the parent.</p>
            </div>
            <div class="p-5 sm:p-6">
                <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                    <div><dt class="text-xs font-medium text-slate-500">Child name</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->child_name }}</dd></div>
                    <div><dt class="text-xs font-medium text-slate-500">Date of birth</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->date_of_birth?->format('d M Y') }}</dd></div>
                    <div><dt class="text-xs font-medium text-slate-500">Sex</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->sexValue?->label ?? 'Not provided' }}</dd></div>
                    <div><dt class="text-xs font-medium text-slate-500">Birth weight (lbs)</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->birth_weight ? $registration->birth_weight.' lbs' : 'Not provided' }}</dd></div>
                    <div><dt class="text-xs font-medium text-slate-500">Place of birth</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->place_of_birth ?: 'Not provided' }}</dd></div>
                    <div><dt class="text-xs font-medium text-slate-500">Birth registration number</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->birth_registration_number ?: 'Not provided' }}</dd></div>
                    <div><dt class="text-xs font-medium text-slate-500">Village</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->ward?->name ?? 'Village unavailable' }}{{ $registration->ward?->township?->name ? ' · '.$registration->ward->township->name : '' }}</dd></div>
                </dl>
                <div class="mt-5 border-t border-slate-100 pt-4">
                    <h4 class="text-sm font-semibold text-slate-900">Parent-reported previous doses</h4>
                    @if ($registration->priorVaccinations->isNotEmpty())
                        <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                            @foreach ($registration->priorVaccinations as $vaccination)
                                <li class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-700">
                                    <span class="block font-medium text-slate-800">{{ $vaccination->vaccine?->vaccine_name ?? 'Vaccine unavailable' }} · Dose {{ $vaccination->dose_number }}</span>
                                    <span class="mt-1 block text-xs text-slate-500">Parent-reported date: {{ $vaccination->reported_administered_at?->format('d M Y') ?? 'Unknown' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-2 text-sm text-slate-500">No prior doses were reported.</p>
                    @endif
                    <p class="mt-3 text-xs leading-5 text-slate-500">Reported doses become part of the child’s official vaccination history only after you confirm their administration dates.</p>
                </div>
            </div>
        </section>

        <section class="surface-card overflow-hidden" aria-labelledby="parent-details-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 id="parent-details-heading" class="text-base font-semibold text-slate-900">Parent / Guardian</h3>
                <p class="mt-1 text-xs text-slate-500">Contact information for follow-up.</p>
            </div>
            <dl class="space-y-4 p-5 sm:p-6">
                <div><dt class="text-xs font-medium text-slate-500">Name</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->parent?->name ?: 'Not provided' }}</dd></div>
                <div><dt class="text-xs font-medium text-slate-500">Email</dt><dd class="mt-1 break-words text-sm font-semibold text-slate-800">{{ $registration->parent?->email ?: 'Not provided' }}</dd></div>
                <div><dt class="text-xs font-medium text-slate-500">Phone</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $registration->parent?->phone ?: 'Not provided' }}</dd></div>
            </dl>
        </section>
    </div>

    @if ($registration->status === \App\Models\ChildRegistration::STATUS_PENDING)
        <form method="POST" action="{{ route('role.children.registrations.verify', ['childRegistration' => $registration]) }}" class="surface-card overflow-hidden" aria-labelledby="verify-registration-heading">
            @csrf
            <div class="flex items-start gap-4 border-b border-slate-100 bg-sky-50/70 px-5 py-5 sm:px-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-emerald-700 shadow-sm ring-1 ring-slate-200"><x-icon name="check-circle" class="h-5 w-5" /></span>
                <div>
                    <h3 id="verify-registration-heading" class="text-base font-semibold text-slate-900">Verify Registration</h3>
                    <p class="mt-1 max-w-3xl text-sm leading-6 text-slate-600">Confirm the submitted details. For each reported prior dose, enter the administration date you have verified before it is added to the child’s official vaccination history.</p>
                </div>
            </div>

            <div class="space-y-4 p-5 sm:p-6">
                @if ($registration->priorVaccinations->isNotEmpty())
                    <div>
                        <h4 class="text-sm font-semibold text-slate-900">Confirm prior dose dates</h4>
                        <p class="mt-1 text-xs text-slate-500">Dates must be between the child’s date of birth and today.</p>
                    </div>
                    <div class="grid gap-3 md:grid-cols-2">
                        @foreach ($registration->priorVaccinations as $vaccination)
                            <label class="block rounded-xl border border-slate-200 bg-white p-4 transition hover:border-sky-300">
                                <span class="block text-sm font-semibold text-slate-800">{{ $vaccination->vaccine?->vaccine_name ?? 'Vaccine unavailable' }} · Dose {{ $vaccination->dose_number }}</span>
                                <span class="mt-2 block text-xs text-slate-500">Health Worker-confirmed administration date</span>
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
                    </div>
                    <label class="flex items-start gap-3 rounded-xl border border-sky-100 bg-sky-50/60 p-4 text-sm leading-5 text-slate-700">
                        <input type="checkbox" name="confirm_previous_vaccinations" value="1" @checked(old('confirm_previous_vaccinations')) class="mt-0.5 rounded border-slate-300 text-sky-700 focus:ring-sky-600">
                        <span>I reviewed and confirm these prior vaccine doses and administration dates.</span>
                    </label>
                    @error('confirm_previous_vaccinations')<span class="block text-xs text-rose-600">{{ $message }}</span>@enderror
                @else
                    <div class="rounded-xl border border-emerald-100 bg-emerald-50/70 p-4 text-sm text-emerald-800">
                        No prior vaccine doses were reported. Review the submitted child and parent information above before verifying.
                    </div>
                @endif
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 bg-slate-50/70 px-5 py-4 sm:px-6">
                <button type="submit" class="btn-primary">
                    <x-icon name="check" class="h-4 w-4" /> Verify Child
                </button>
            </div>
        </form>
    @elseif ($registration->status === \App\Models\ChildRegistration::STATUS_VERIFIED)
        <aside class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            Verified {{ $registration->reviewed_at?->format('d M Y') }} by {{ $registration->reviewer?->name ?? 'Health Worker' }}.
        </aside>
    @endif
</section>
@endsection
