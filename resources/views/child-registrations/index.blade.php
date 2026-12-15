@extends('layouts.public')

@section('title', 'My Children')
@section('description', 'Register a child and track registration verification.')

@section('content')
<section class="mx-auto max-w-5xl space-y-5 px-4 py-8 sm:px-6" aria-labelledby="my-children-heading">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-sky-700">Parent / Guardian Portal</p>
            <h2 id="my-children-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">My Children</h2>
            <p class="mt-1 text-sm text-slate-500">Submit child information and follow its verification progress.</p>
        </div>
        <a href="{{ route('child-registrations.create') }}" class="btn-primary">
            <x-icon name="plus" class="h-4 w-4" /> Register New Child
        </a>
    </header>

    <section class="surface-card overflow-hidden" aria-labelledby="registrations-heading">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h3 id="registrations-heading" class="text-base font-semibold text-slate-900">Child Registrations</h3>
            <p class="mt-1 text-xs text-slate-500">Health Workers review each submission before it is added to the child list.</p>
        </div>
        @if ($registrations->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[700px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100 text-[11px] uppercase tracking-wide">
                            <th scope="col" class="px-5 py-3 font-semibold sm:px-6">Child</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Date of Birth</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Village</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Submitted</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-5 py-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($registrations as $registration)
                            <tr>
                                <td class="px-5 py-4 text-sm font-semibold text-slate-800 sm:px-6">
                                    {{ $registration->child_name }}
                                    @foreach ($registration->priorVaccinations as $vaccination)
                                        <span class="mt-1 block text-xs font-normal text-slate-500">Parent reported: {{ $vaccination->vaccine?->vaccine_name ?? 'Vaccine' }} · Dose {{ $vaccination->dose_number }}</span>
                                    @endforeach
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $registration->date_of_birth?->format('d M Y') }}</td>
                                <td class="px-5 py-4 text-sm text-slate-600">{{ $registration->ward?->name ?? 'Village unavailable' }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $registration->created_at?->format('d M Y') }}</td>
                                <td class="px-5 py-4">
                                    @if ($registration->status === \App\Models\ChildRegistration::STATUS_PENDING)
                                        <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700">Pending</span>
                                    @elseif ($registration->status === \App\Models\ChildRegistration::STATUS_CORRECTION_REQUESTED)
                                        <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-medium text-rose-700">Correction</span>
                                    @else
                                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">Verified</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right sm:px-6">
                                    @if ($registration->status === \App\Models\ChildRegistration::STATUS_CORRECTION_REQUESTED)
                                        <a href="{{ route('child-registrations.edit', ['childRegistration' => $registration]) }}" class="text-sm font-semibold text-sky-700 hover:text-sky-900">Update</a>
                                    @elseif ($registration->status === \App\Models\ChildRegistration::STATUS_VERIFIED)
                                        <span class="text-xs text-slate-400">Complete</span>
                                    @else
                                        <span class="text-xs text-slate-400">In review</span>
                                    @endif
                                </td>
                            </tr>
                            @if ($registration->status === \App\Models\ChildRegistration::STATUS_CORRECTION_REQUESTED && $registration->correction_note)
                                <tr class="bg-rose-50/50">
                                    <td colspan="6" class="px-5 py-3 text-xs leading-5 text-rose-800 sm:px-6"><strong>Correction requested:</strong> {{ $registration->correction_note }}</td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p class="text-xs text-slate-500">Showing {{ $registrations->firstItem() }}–{{ $registrations->lastItem() }} of {{ number_format($registrations->total()) }} registrations</p>
                {{ $registrations->links() }}
            </div>
        @else
            <div class="px-6 py-12 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-sky-700"><x-icon name="users-round" class="h-6 w-6" /></span>
                <h3 class="mt-4 text-sm font-semibold text-slate-900">No child registrations yet</h3>
                <p class="mt-1 text-sm text-slate-500">Register your child to start the verification process.</p>
                <a href="{{ route('child-registrations.create') }}" class="btn-primary mt-4">Register New Child</a>
            </div>
        @endif
    </section>
</section>
@endsection
