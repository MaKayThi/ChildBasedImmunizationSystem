@extends('layouts.parent')

@section('title', 'Vaccination Schedule')

@section('content')
<div class="space-y-6">
    <header>
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-sky-700">Parent Portal</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Vaccination Schedule</h1>
        <p class="mt-1 text-sm text-slate-500">Upcoming, overdue, and completed doses for your children.</p>
    </header>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @if ($schedules->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                            <th scope="col" class="px-5 py-3 font-semibold sm:px-6">Child</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Vaccine</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Dose</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Due date</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($schedules as $schedule)
                            @php
                                $isComplete = $schedule->completed_at || $schedule->latestRecord;
                                $isSkipped = ! $isComplete && $schedule->isSkippedAt(today());
                                $isOverdue = ! $isComplete && ! $isSkipped && $schedule->due_date?->lte(today());
                            @endphp
                            <tr>
                                <td class="px-5 py-4 sm:px-6">
                                    <a href="{{ route('parent.children.show', ['child' => $schedule->child]) }}" class="text-sm font-semibold text-sky-700 hover:text-sky-900">{{ $schedule->child?->full_name }}</a>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ $schedule->vaccine?->vaccine_name ?? '—' }}</td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ $schedule->dose_number }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $schedule->due_date?->format('d M Y') ?? '—' }}</td>
                                <td class="px-5 py-4">
                                    @if ($isComplete)
                                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Completed</span>
                                    @elseif ($isSkipped)
                                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">Skipped</span>
                                    @elseif ($schedule->requires_manual_review)
                                        <span class="rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold text-violet-700">Health Worker review</span>
                                    @elseif ($isOverdue)
                                        <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700">Overdue</span>
                                    @else
                                        <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">Upcoming</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $schedules->links() }}
            </div>
        @else
            <div class="px-6 py-12 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-sky-700"><x-icon name="calendar-check" class="h-6 w-6" /></span>
                <h2 class="mt-4 text-base font-bold text-slate-900">No vaccination schedules yet</h2>
                <p class="mt-1 text-sm text-slate-500">Schedules will appear here once they have been created for your children.</p>
            </div>
        @endif
    </section>
</div>
@endsection
