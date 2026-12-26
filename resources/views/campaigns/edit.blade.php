@extends('layouts.app')

@section('title', 'Edit Campaign')
@section('description', 'Update fields allowed by the Campaign planning rules.')

@section('content')
<section class="mx-auto max-w-4xl" aria-labelledby="edit-campaign-heading">
    <a href="{{ route('role.campaigns.show', $campaign->getKey()) }}" class="mb-5 inline-flex items-center gap-2 text-sm font-medium text-sky-700 hover:text-sky-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> Back to Campaign Details
    </a>

    <div class="surface-card p-5 sm:p-7">
        <h2 id="edit-campaign-heading" class="mb-5 text-lg font-semibold text-slate-900">
            Edit {{ $campaign->name }}
        </h2>

        <form method="POST"
              action="{{ route('role.campaigns.update', $campaign->getKey()) }}"
              class="space-y-6">
            @csrf
            @method('PUT')
            @include('campaigns._form')

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('role.campaigns.show', $campaign->getKey()) }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">
                    <x-icon name="save" class="h-4 w-4" /> Save Changes
                </button>
            </div>
        </form>
    </div>
</section>
@endsection
