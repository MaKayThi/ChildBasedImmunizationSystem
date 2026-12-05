@extends('layouts.app')

@section('title', 'Update Child Registration')
@section('description', 'Update the requested information and resubmit for verification.')

@section('content')
<section class="mx-auto max-w-3xl space-y-5" aria-labelledby="update-child-heading">
    <a href="{{ route('child-registrations.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-sky-700 hover:text-sky-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> Back to My Children
    </a>
    <header>
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-rose-700">Correction Requested</p>
        <h2 id="update-child-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Update Child Registration</h2>
        <p class="mt-1 text-sm text-slate-500">Review the note below, update the details, then submit it again.</p>
    </header>
    @if ($registration->correction_note)
        <aside class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-semibold">Health Worker’s note</p>
            <p class="mt-1">{{ $registration->correction_note }}</p>
        </aside>
    @endif
    @include('child-registrations._form', [
        'action' => route('child-registrations.update', ['childRegistration' => $registration]),
        'method' => 'PUT',
        'registration' => $registration,
    ])
</section>
@endsection
