@extends('layouts.app')

@section('title', $village->village_name)

@section('content')
<section class="mx-auto max-w-6xl space-y-5" aria-labelledby="village-details-heading">
    <a href="{{ route('role.my-villages.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-sky-700 hover:text-sky-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> Back to My Villages
    </a>

    <header class="surface-card flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6">
        <div class="flex items-center gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-sky-700"><x-icon name="map-pin" class="h-6 w-6" /></span>
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-sky-700">Assigned Village</p>
                <h2 id="village-details-heading" class="mt-1 text-xl font-semibold text-slate-900">{{ $village->village_name }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $village->township_name ?: 'Township not recorded' }}</p>
            </div>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Active assignment</span>
    </header>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Households', 'value' => $village->households, 'icon' => 'house'],
            ['label' => 'Children', 'value' => $village->children_count, 'icon' => 'users-round'],
            ['label' => 'Children Due', 'value' => $village->due_children, 'icon' => 'syringe'],
            ['label' => 'Vaccination Coverage', 'value' => $village->coverage_percent.'%', 'icon' => 'activity'],
        ] as $stat)
            <article class="surface-card flex items-center justify-between gap-3 p-4 sm:p-5">
                <div>
                    <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                    <p class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">{{ is_numeric($stat['value']) ? number_format($stat['value']) : $stat['value'] }}</p>
                </div>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-700"><x-icon :name="$stat['icon']" class="h-5 w-5" /></span>
            </article>
        @endforeach
    </div>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1.1fr)_minmax(18rem,0.9fr)]">
        <section class="surface-card overflow-hidden" aria-labelledby="upcoming-sessions-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 id="upcoming-sessions-heading" class="text-base font-semibold text-slate-900">Upcoming Sessions</h3>
                <p class="mt-1 text-xs text-slate-500">Sessions scheduled for this assigned village.</p>
            </div>
            @if ($upcomingSessions->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($upcomingSessions as $session)
                        <div class="flex items-center justify-between gap-4 px-5 py-4 sm:px-6">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">{{ $session->session_name ?: 'Vaccination session' }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($session->session_date)->format('l, j M Y') }}</p>
                            </div>
                            <x-icon name="calendar-check" class="h-5 w-5 shrink-0 text-sky-600" />
                        </div>
                    @endforeach
                </div>
            @else
                <div class="px-6 py-10 text-center">
                    <x-icon name="calendar-check" class="mx-auto h-7 w-7 text-slate-400" />
                    <p class="mt-2 text-sm font-medium text-slate-700">No upcoming sessions</p>
                    <p class="mt-1 text-xs text-slate-500">Scheduled sessions will appear here.</p>
                </div>
            @endif
        </section>

        <aside class="surface-card p-5 sm:p-6">
            <h3 class="text-base font-semibold text-slate-900">Assignment details</h3>
            <dl class="mt-4 divide-y divide-slate-100">
                <div class="flex items-center justify-between gap-3 py-3">
                    <dt class="text-sm text-slate-500">Assigned on</dt>
                    <dd class="text-sm font-medium text-slate-800">{{ $village->assigned_at ? \Illuminate\Support\Carbon::parse($village->assigned_at)->format('j M Y') : '—' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-3">
                    <dt class="text-sm text-slate-500">Upcoming sessions</dt>
                    <dd class="text-sm font-medium text-slate-800">{{ number_format($village->upcoming_sessions) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 py-3">
                    <dt class="text-sm text-slate-500">Vaccinated children</dt>
                    <dd class="text-sm font-medium text-slate-800">{{ number_format($village->vaccinated_children) }}</dd>
                </div>
            </dl>
            <p class="mt-4 rounded-xl bg-sky-50 px-4 py-3 text-xs leading-5 text-sky-800">Assignment changes are managed by your administrator. Contact them if this village is no longer part of your work area.</p>
        </aside>
    </div>
</section>
@endsection
