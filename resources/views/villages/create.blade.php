@extends('layouts.app')

@section('title', 'Add New Village')

@section('content')
<section class="mx-auto max-w-3xl" aria-labelledby="create-village-heading">
    <div class="mb-5">
        <a href="{{ route('role.villages.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-sky-700 hover:text-sky-900">
            <x-icon name="arrow-left" class="h-4 w-4" /> Back to Village Management
        </a>
        <h2 id="create-village-heading" class="mt-4 text-2xl font-semibold tracking-tight text-slate-900">Add New Village</h2>
        <p class="mt-1 text-sm text-slate-500">Add a village or ward under an existing township.</p>
    </div>

    <form method="POST" action="{{ route('role.villages.store') }}" class="surface-card space-y-5 p-5 sm:p-7">
        @csrf
        <div>
            <label for="township_id" class="field-label">Township <span class="text-rose-600">*</span></label>
            <select id="township_id" name="township_id" required class="input-control" aria-describedby="township-help">
                <option value="">Choose a township</option>
                @foreach ($townships as $township)
                    <option value="{{ $township->id }}" @selected(old('township_id') == $township->id)>
                        {{ $township->name }} — {{ $township->district?->name }}, {{ $township->district?->state?->name }}
                    </option>
                @endforeach
            </select>
            <p id="township-help" class="mt-1.5 text-xs text-slate-500">Select the administrative township that contains this village.</p>
            <x-input-error :messages="$errors->get('township_id')" class="mt-2" />
        </div>

        <div>
            <label for="name" class="field-label">Village name <span class="text-rose-600">*</span></label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255" class="input-control" autocomplete="off">
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <label for="name_local" class="field-label">Local name <span class="text-slate-400">(optional)</span></label>
            <input id="name_local" name="name_local" type="text" value="{{ old('name_local') }}" maxlength="255" class="input-control" autocomplete="off">
            <x-input-error :messages="$errors->get('name_local')" class="mt-2" />
        </div>

        <div>
            <label for="postal_code" class="field-label">Postal code <span class="text-slate-400">(optional)</span></label>
            <input id="postal_code" name="postal_code" type="text" value="{{ old('postal_code') }}" maxlength="20" class="input-control" autocomplete="postal-code">
            <x-input-error :messages="$errors->get('postal_code')" class="mt-2" />
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="{{ route('role.villages.index') }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="h-4 w-4" /> Save Village
            </button>
        </div>
    </form>
</section>
@endsection
