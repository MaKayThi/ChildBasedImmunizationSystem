@extends('layouts.app')

@section('title', 'Create Campaign')
@section('description', 'Create a preventive or outbreak-response public-health campaign.')

@section('content')
<section class="mx-auto max-w-4xl" aria-labelledby="create-campaign-heading">
    <a href="{{ route('role.campaigns.index') }}" class="mb-5 inline-flex items-center gap-2 text-sm font-medium text-sky-700 hover:text-sky-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> Back to Campaign Management
    </a>

    <div class="surface-card p-5 sm:p-7">
        <h2 id="create-campaign-heading" class="mb-5 text-lg font-semibold text-slate-900">
            Campaign details
        </h2>

        <form method="POST" action="{{ route('role.campaigns.store') }}" class="space-y-6">
            @csrf
            @include('campaigns._form')

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('role.campaigns.index') }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">
                    <x-icon name="save" class="h-4 w-4" /> Create Draft Campaign
                </button>
            </div>
        </form>
    </div>
</section>
@endsection
