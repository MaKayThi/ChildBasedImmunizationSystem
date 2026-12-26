<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">My Campaigns</h1>
            <p class="mt-1 text-sm text-slate-600">Campaigns assigned to you for field activities.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-4 px-4 py-6 sm:px-6 lg:px-8">
        @forelse ($assignments as $assignment)
            @php
                $campaign = $assignment->campaignWard->campaign;
                $ward = $assignment->campaignWard->ward;
            @endphp
            <a
                href="{{ route('role.my-campaigns.show', ['assignment' => $assignment->campaign_assignment_id]) }}"
                class="block rounded-xl border border-sky-100 bg-white p-5 shadow-sm transition hover:border-sky-300 hover:shadow"
            >
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">
                            {{ $campaign->campaign_code }} · {{ $ward->name }}
                        </p>
                        <h2 class="mt-1 text-lg font-semibold text-slate-900">{{ $campaign->name }}</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $campaign->disease?->name ?? 'Disease not specified' }}
                            · {{ $campaign->starts_on?->format('M j, Y') }} – {{ $campaign->ends_on?->format('M j, Y') }}
                        </p>
                    </div>
                    <span class="inline-flex w-fit rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                        Assigned
                    </span>
                </div>
            </a>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                <h2 class="text-base font-semibold text-slate-900">No active campaign assignments</h2>
                <p class="mt-1 text-sm text-slate-600">Campaign assignments will appear here when they are assigned to you.</p>
            </div>
        @endforelse
    </div>
</x-app-layout>
