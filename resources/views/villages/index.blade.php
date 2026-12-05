@extends('layouts.app')

@section('title', 'Village Management')

@section('content')
<section aria-labelledby="villages-heading">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-sky-700">Administration / Locations</p>
            <h2 id="villages-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Villages Management</h2>
            <p class="mt-1 text-sm text-slate-500">Manage village and ward records across Myanmar's administrative divisions.</p>
        </div>
        <a href="{{ route('role.villages.create') }}" class="btn-primary">
            <x-icon name="plus" class="h-4 w-4" />
            Add New Village
        </a>
    </div>

    <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Villages', 'value' => $stats['villages'], 'caption' => 'Imported and registered wards', 'icon' => 'map-pin', 'color' => 'sky'],
            ['label' => 'Townships Covered', 'value' => $stats['townships'], 'caption' => 'With village records', 'icon' => 'building', 'color' => 'emerald'],
            ['label' => 'States / Regions', 'value' => $stats['states'], 'caption' => 'With village records', 'icon' => 'map', 'color' => 'violet'],
            ['label' => 'Address-linked Villages', 'value' => $stats['address_linked'], 'caption' => 'Used in saved user addresses', 'icon' => 'house', 'color' => 'amber'],
        ] as $stat)
            <article class="surface-card p-4 sm:p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                        <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">{{ number_format($stat['value']) }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $stat['caption'] }}</p>
                    </div>
                    <span @class([
                        'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl',
                        'bg-sky-50 text-sky-700' => $stat['color'] === 'sky',
                        'bg-emerald-50 text-emerald-700' => $stat['color'] === 'emerald',
                        'bg-violet-50 text-violet-700' => $stat['color'] === 'violet',
                        'bg-amber-50 text-amber-700' => $stat['color'] === 'amber',
                    ])>
                        <x-icon :name="$stat['icon']" class="h-5 w-5" />
                    </span>
                </div>
            </article>
        @endforeach
    </div>

    <section class="surface-card overflow-hidden" aria-labelledby="village-directory-heading">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h3 id="village-directory-heading" class="text-base font-semibold text-slate-900">Village Directory</h3>
            <p class="mt-1 text-xs text-slate-500">Search by village, township, district, state, or source ID.</p>
        </div>

        <form method="GET" action="{{ route('role.villages.index') }}" class="flex flex-col gap-3 border-b border-slate-100 bg-slate-50/60 p-4 sm:flex-row sm:items-center sm:px-5">
            <label class="relative min-w-0 flex-1">
                <span class="sr-only">Search village directory</span>
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search villages or locations..." class="input-control !pl-9">
            </label>
            <label>
                <span class="sr-only">Filter by township</span>
                <select name="township_id" class="input-control min-w-48">
                    <option value="">All Townships</option>
                    @foreach ($townships as $township)
                        <option value="{{ $township->id }}" @selected((string) ($filters['township_id'] ?? '') === (string) $township->id)>
                            {{ $township->name }} — {{ $township->district?->name }}
                        </option>
                    @endforeach
                </select>
            </label>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary">Search</button>
                @if (($filters['search'] ?? null) || ($filters['township_id'] ?? null))
                    <a href="{{ route('role.villages.index') }}" class="btn-secondary">Clear</a>
                @endif
            </div>
            <a href="{{ route('role.villages.export', request()->only(['search', 'township_id'])) }}" class="btn-secondary sm:ml-auto">
                <x-icon name="download" class="h-4 w-4" />
                Export Data
            </a>
        </form>

        @if ($villages->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100 uppercase tracking-wide">
                            <th scope="col" class="px-5 py-3.5 font-semibold sm:px-6">Village ID</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Village Name</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">State / Region</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">District</th>
                            <th scope="col" class="px-5 py-3.5 font-semibold">Township</th>
                            <th scope="col" class="px-5 py-3.5 text-right font-semibold">Addresses</th>
                            <th scope="col" class="px-5 py-3.5 text-right font-semibold sm:px-6">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($villages as $village)
                            <tr class="transition-colors hover:bg-sky-50/50">
                                <td class="whitespace-nowrap px-5 py-4 text-xs font-medium text-slate-500 sm:px-6">
                                    {{ $village->source_id }}
                                </td>
                                <td class="px-5 py-4">
                                    <p class="text-sm font-semibold text-slate-800">{{ $village->name }}</p>
                                    @if ($village->name_local)
                                        <p class="mt-0.5 text-xs text-slate-500">{{ $village->name_local }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-600">{{ $village->township?->district?->state?->name ?? '—' }}</td>
                                <td class="px-5 py-4 text-sm text-slate-600">{{ $village->township?->district?->name ?? '—' }}</td>
                                <td class="px-5 py-4 text-sm text-slate-600">{{ $village->township?->name ?? '—' }}</td>
                                <td class="px-5 py-4 text-right text-sm font-medium text-slate-700">{{ number_format($village->user_addresses_count) }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-right sm:px-6">
                                    <a href="{{ route('role.villages.show', $village) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-sky-700 hover:text-sky-900">
                                        View Details <x-icon name="arrow-right" class="h-4 w-4" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p class="text-xs text-slate-500">
                    Showing {{ $villages->firstItem() }}–{{ $villages->lastItem() }} of {{ number_format($villages->total()) }} villages
                </p>
                {{ $villages->links() }}
            </div>
        @else
            <div class="px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-sky-700"><x-icon name="map-pin" class="h-6 w-6" /></span>
                <h3 class="mt-4 text-sm font-semibold text-slate-900">No villages found</h3>
                <p class="mt-1 text-sm text-slate-500">Try a different search or add a village to the directory.</p>
                <a href="{{ route('role.villages.create') }}" class="btn-primary mt-4">Add New Village</a>
            </div>
        @endif
    </section>

    <footer class="mt-5 text-xs text-slate-400">{{ config('app.name', 'CBIMS') }} · Child Immunization Management System</footer>
</section>
@endsection
