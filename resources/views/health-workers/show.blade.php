@extends('layouts.app')

@section('title', 'Health Worker Details')

@section('content')
<section class="mx-auto max-w-5xl" aria-labelledby="health-worker-details-heading">
    <a href="{{ route('role.health-workers.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-sky-700 hover:text-sky-900">
        <x-icon name="arrow-left" class="h-4 w-4" /> Back to Health Workers
    </a>

    <div class="surface-card mt-5 flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6">
        <div class="flex items-center gap-4">
            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-sky-100 text-lg font-semibold text-sky-800">
                {{ strtoupper(substr($worker->name ?: $worker->email, 0, 2)) }}
            </span>
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-sky-700">HW-{{ str_pad((string) $worker->id, 6, '0', STR_PAD_LEFT) }}</p>
                <h2 id="health-worker-details-heading" class="mt-1 text-xl font-semibold text-slate-900">{{ $worker->name }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $worker->email }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            @if ($worker->is_active)
                <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">Active</span>
            @else
                <span class="rounded-full bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700">Inactive</span>
            @endif
            <form method="POST" action="{{ route('role.health-workers.status', $worker) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="is_active" value="{{ $worker->is_active ? '0' : '1' }}">
                <button type="submit" class="{{ $worker->is_active ? 'btn-danger' : 'btn-primary' }}">
                    {{ $worker->is_active ? 'Deactivate Account' : 'Activate Account' }}
                </button>
            </form>
        </div>
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-3">
        <!-- <article class="surface-card p-5"><p class="text-sm text-slate-500">Phone</p><p class="mt-2 text-base font-semibold text-slate-800">{{ $worker->phone ?: 'Not provided' }}</p></article> -->
        <article class="surface-card p-5"><p class="text-sm text-slate-500">Joined</p><p class="mt-2 text-base font-semibold text-slate-800">{{ $worker->created_at?->format('j M Y') ?? '—' }}</p></article>
        <article class="surface-card p-5"><p class="text-sm text-slate-500">Active village assignments</p><p class="mt-2 text-2xl font-semibold text-slate-800">{{ $worker->healthWorkerAssignments->where('is_active', true)->whereNull('ended_at')->count() }}</p></article>
    </div>

    <section class="surface-card mt-4 overflow-hidden" aria-labelledby="assigned-villages-heading">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 id="assigned-villages-heading" class="text-base font-semibold text-slate-900">Village Assignments</h3>
                    <p class="mt-1 text-xs text-slate-500">Current and previous village assignments for this health worker.</p>
                </div>
                <a href="{{ route('role.health-workers.create', ['health_worker_id' => $worker->id]) }}" class="btn-primary">
                    <x-icon name="plus" class="h-4 w-4" /> Add Assignment
                </a>
            </div>
        </div>

        @if ($worker->healthWorkerAssignments->isNotEmpty())
            <div class="divide-y divide-slate-100">
                @foreach ($worker->healthWorkerAssignments as $assignment)
                    <article class="flex flex-wrap items-center justify-between gap-4 px-5 py-4 sm:px-6">
                        <div>
                            <p class="text-sm font-semibold text-slate-800">{{ $assignment->ward?->name ?? 'Village unavailable' }}</p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $assignment->ward?->township?->name }} · {{ $assignment->ward?->township?->district?->name }} · {{ $assignment->ward?->township?->district?->state?->name }}
                            </p>
                            <p class="mt-1 text-xs text-slate-500">Assigned {{ $assignment->assigned_at?->format('j M Y') ?? '—' }}</p>
                        </div>
                        @if ($assignment->is_active && ! $assignment->ended_at)
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">Active Assignment</span>
                        @else
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">Ended {{ $assignment->ended_at?->format('j M Y') }}</span>
                        @endif
                    </article>
                @endforeach
            </div>
        @else
            <div class="px-6 py-10 text-center text-sm text-slate-500">No village assignments yet.</div>
        @endif
    </section>
</section>
@endsection
