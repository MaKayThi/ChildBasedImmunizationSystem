@extends('layouts.public')

@section('title', 'Register New Child')
@section('description', 'Submit your child’s information for Health Worker verification.')

@section('content')
<section class="mx-auto max-w-3xl space-y-5 px-4 py-8 sm:px-6" aria-labelledby="register-child-heading">
    <a href="{{ route('child-registrations.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-sky-700 hover:text-sky-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> Back to My Children
    </a>
    <header>
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-sky-700">Parent / Guardian Portal</p>
        <h2 id="register-child-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Register New Child</h2>
        <p class="mt-1 text-sm text-slate-500">Provide accurate details. A Health Worker will review the information before adding the child to the register.</p>
    </header>
    @include('child-registrations._form', ['action' => route('child-registrations.store'), 'method' => 'POST', 'registration' => null])
</section>
@endsection
