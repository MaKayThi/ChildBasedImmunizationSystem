@extends('layouts.app')

@section('title', 'Campaign Management')
@section('description', 'Manage public-health campaigns separately from routine immunization.')

@section('content')
<section aria-labelledby="campaign-list-heading">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 id="campaign-list-heading" class="text-xl font-semibold tracking-tight text-slate-900">
                Campaigns
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Review campaign periods, disease focus, and current lifecycle status.
            </p>
        </div>

        <a href="{{ route('role.campaigns.create') }}" class="btn-primary">
            <x-icon name="plus" class="h-4 w-4" />
            Add New Campaign
        </a>
    </div>

    <section class="surface-card overflow-hidden" aria-labelledby="campaign-table-heading">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
            <div>
                <h3 id="campaign-table-heading" class="text-base font-semibold text-slate-900">
                    Campaign register
                </h3>
                <p class="mt-1 text-xs text-slate-500">
                    Search by campaign code or name, or narrow by type and disease.
                </p>
            </div>

            <form method="GET"
                  action="{{ route('role.campaigns.index') }}"
                  class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:flex-wrap">
                <label class="relative min-w-0 sm:w-52">
                    <span class="sr-only">Search campaigns</span>
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="search"
                           name="search"
                           value="{{ $filters['search'] }}"
                           maxlength="100"
                           placeholder="Code or campaign name"
                           class="input-control !pl-9">
                </label>

                <label>
                    <span class="sr-only">Filter by campaign type</span>
                    <select name="campaign_type" class="input-control min-w-44">
                        <option value="">All campaign types</option>
                        <option value="preventive" @selected($filters['campaign_type'] === 'preventive')>
                            Preventive
                        </option>
                        <option value="outbreak_response" @selected($filters['campaign_type'] === 'outbreak_response')>
                            Outbreak Response
                        </option>
                    </select>
                </label>

                <label>
                    <span class="sr-only">Filter by disease</span>
                    <select name="disease_id" class="input-control min-w-44">
                        <option value="">All diseases</option>
                        @foreach ($diseases as $disease)
                            <option value="{{ $disease->disease_id }}"
                                @selected((string) $filters['disease_id'] === (string) $disease->disease_id)>
                                {{ $disease->name }}{{ $disease->is_active ? '' : ' (Inactive)' }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <button type="submit" class="btn-secondary">Filter</button>
                @if (collect($filters)->contains(fn ($value): bool => $value !== '' && $value !== null))
                    <a href="{{ route('role.campaigns.index') }}" class="btn-secondary">Clear</a>
                @endif
            </form>
        </div>

        @if ($campaigns->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[980px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100 uppercase tracking-wide">
                            <th scope="col" class="px-5 py-3.5 font-semibold sm:px-6">Campaign Code</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Campaign Name</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Type</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Disease</th>
                            <th scope="col" class="whitespace-nowrap px-5 py-3.5 font-semibold">Campaign Period</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Status</th>
                            <th scope="col" class="px-5 py-3.5 text-right font-semibold sm:px-6">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($campaigns as $campaign)
                            @php($statusKey = $campaign->status?->key)
                            <tr class="transition-colors hover:bg-sky-50/50">
                                <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-sky-800 sm:px-6">
                                    {{ $campaign->campaign_code }}
                                </td>
                                <td class="max-w-xs px-5 py-4">
                                    <p class="truncate text-sm font-semibold text-slate-800">{{ $campaign->name }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                    {{ \Illuminate\Support\Str::headline($campaign->campaign_type) }}
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-600">
                                    {{ $campaign->disease?->name ?? '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">
                                    {{ $campaign->starts_on?->format('d M Y') }} – {{ $campaign->ends_on?->format('d M Y') }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span @class([
                                        'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium',
                                        'bg-sky-50 text-sky-700' => in_array($statusKey, ['planning', 'submitted'], true),
                                        'bg-emerald-50 text-emerald-700' => in_array($statusKey, ['active', 'approved', 'completed'], true),
                                        'bg-amber-50 text-amber-700' => $statusKey === 'on_hold',
                                        'bg-rose-50 text-rose-700' => in_array($statusKey, ['cancelled', 'closed'], true),
                                        'bg-slate-100 text-slate-700' => ! in_array($statusKey, ['planning', 'submitted', 'active', 'approved', 'completed', 'on_hold', 'cancelled', 'closed'], true),
                                    ])>
                                        {{ $campaign->status?->label ?? $campaign->status?->value ?? \Illuminate\Support\Str::headline($statusKey ?? 'unknown') }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right sm:px-6">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('role.campaigns.show', $campaign->getKey()) }}"
                                           class="btn-secondary !px-3 !py-2"
                                           aria-label="View {{ $campaign->name }}">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                        @can('update', $campaign)
                                            @if (in_array($campaign->getKey(), $editableCampaignIds, true))
                                                <a href="{{ route('role.campaigns.edit', $campaign->getKey()) }}"
                                                   class="btn-secondary !px-3 !py-2"
                                                   aria-label="Edit {{ $campaign->name }}">
                                                    <x-icon name="pencil" class="h-4 w-4" />
                                                </a>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p class="text-xs text-slate-500">
                    Showing {{ $campaigns->firstItem() }}–{{ $campaigns->lastItem() }}
                    of {{ number_format($campaigns->total()) }} campaigns
                </p>
                {{ $campaigns->links() }}
            </div>
        @else
            <x-crud.empty-state
                icon="virus"
                :title="collect($filters)->contains(fn ($value): bool => $value !== '' && $value !== null) ? 'No campaigns match these filters' : 'No campaigns yet'"
                :description="collect($filters)->contains(fn ($value): bool => $value !== '' && $value !== null) ? 'Try changing or clearing the search and filters.' : 'Create a campaign to begin managing a public-health response.'"
            >
                @if (! collect($filters)->contains(fn ($value): bool => $value !== '' && $value !== null))
                    <a href="{{ route('role.campaigns.create') }}" class="btn-primary">
                        <x-icon name="plus" class="h-4 w-4" /> Add New Campaign
                    </a>
                @endif
            </x-crud.empty-state>
        @endif
    </section>
</section>
@endsection
