@extends('layouts.parent')

@section('title', 'Vaccination History')

@section('content')
<div class="space-y-6">
    <header>
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-sky-700">Parent Portal</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Vaccination History</h1>
        <p class="mt-1 text-sm text-slate-500">A record of vaccinations administered to your children.</p>
    </header>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @if ($records->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                            <th scope="col" class="px-5 py-3 font-semibold sm:px-6">Child</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Vaccine</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Dose</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Date administered</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Recorded by</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($records as $record)
                            <tr>
                                <td class="px-5 py-4 sm:px-6">
                                    <a href="{{ route('parent.children.show', ['child' => $record->child]) }}" class="text-sm font-semibold text-sky-700 hover:text-sky-900">{{ $record->child?->full_name }}</a>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ $record->vaccine?->vaccine_name ?? '—' }}</td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ $record->dose_number }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $record->administered_at?->format('d M Y, g:i A') ?? '—' }}</td>
                                <td class="px-5 py-4 text-sm text-slate-600">
                                    {{ $record->administeredBy?->name ?: $record->verifiedBy?->name ?: 'Health Worker' }}
                                    @if ($record->record_source === \App\Models\VaccinationRecord::SOURCE_PARENT_REPORTED_VERIFIED)
                                        <span class="mt-1 block text-xs text-slate-400">Parent reported · Health Worker verified</span>
                                    @elseif ($record->record_source === \App\Models\VaccinationRecord::SOURCE_HEALTH_WORKER_REPORTED)
                                        <span class="mt-1 block text-xs text-slate-400">Historical dose recorded by Health Worker</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $records->links() }}
            </div>
        @else
            <div class="px-6 py-12 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700"><x-icon name="shield" class="h-6 w-6" /></span>
                <h2 class="mt-4 text-base font-bold text-slate-900">No vaccination history yet</h2>
                <p class="mt-1 text-sm text-slate-500">Completed vaccinations will be listed here.</p>
            </div>
        @endif
    </section>
</div>
@endsection
