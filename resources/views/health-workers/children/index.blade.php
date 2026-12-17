@extends('layouts.app')

@section('title', '')
@section('description', '')

@section('content')
<section class="space-y-5" aria-labelledby="child-management-heading">
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
        @if ($tab === 'pending')
            <p class="text-xs font-semibold text-slate-500">
                <a href="{{ route('role.children.index', ['tab' => 'children']) }}" class="hover:text-sky-700">Child Management </a>
                <span class="mx-1 text-slate-300">/</span> Pending Verification
            </p>
        @endif
        <h2 id="child-management-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
            {{ $tab === 'children' ? 'Children' : 'Pending Verification' }}
        </h2>
        <p class="mt-1 text-sm text-slate-500">
            {{ $tab === 'children' ? 'Manage children registered in your assigned villages.' : 'Review child registrations submitted by parents.' }}
        </p>
        </div>
        <a href="{{ route('role.children.create') }}" class="btn-primary">
            <x-icon name="plus" class="h-4 w-4" />
            Register New Child
        </a>
    </header>

    <aside class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-sky-100 bg-sky-50 px-4 py-3.5 sm:px-5" aria-label="Assigned villages">
        <div class="flex min-w-0 items-start gap-3">
            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-sky-700 text-white"><x-icon name="info" class="h-4 w-4" /></span>
            <div class="min-w-0">
                <h3 class="text-sm font-semibold text-slate-800">Your Assigned Villages</h3>
                @if ($villages->isNotEmpty())
                    <p class="mt-0.5 text-xs leading-5 text-slate-600">
                        {{ auth()->user()->name }} is responsible for
                        {{ $villages->take(5)->pluck('name')->join(', ') }}{{ $villages->count() > 5 ? ', and '.($villages->count() - 5).' more' : '' }}.
                    </p>
                @else
                    <p class="mt-0.5 text-xs leading-5 text-slate-600">No active village assignments. Contact an administrator to be assigned villages.</p>
                @endif
            </div>
        </div>
        <span class="ml-11 rounded-full bg-sky-100 px-4 py-1.5 text-xs font-semibold text-sky-800 sm:ml-0">
            {{ $villages->count() }} {{ \Illuminate\Support\Str::plural('Village', $villages->count()) }}
        </span>
    </aside>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ([
            ['label' => 'Total Children', 'value' => $stats['total_children'], 'caption' => 'Across '.$villages->count().' '.\Illuminate\Support\Str::plural('village', $villages->count()), 'tone' => 'slate'],
            ['label' => 'Up to Date', 'value' => $stats['up_to_date'], 'caption' => 'Children', 'tone' => 'emerald'],
            ['label' => 'Due', 'value' => $stats['due'], 'caption' => 'Children', 'tone' => 'amber'],
            ['label' => 'Overdue', 'value' => $stats['overdue'], 'caption' => 'Children', 'tone' => 'rose'],
            ['label' => 'Manual Review', 'value' => $stats['manual_review'], 'caption' => 'Children', 'tone' => 'violet'],
        ] as $stat)
            <article data-metric="{{ \Illuminate\Support\Str::slug($stat['label']) }}" data-value="{{ $stat['value'] }}" @class([
                'surface-card border-t-4 p-4 sm:p-5',
                'border-t-slate-300' => $stat['tone'] === 'slate',
                'border-t-emerald-500' => $stat['tone'] === 'emerald',
                'border-t-amber-400' => $stat['tone'] === 'amber',
                'border-t-rose-500' => $stat['tone'] === 'rose',
                'border-t-violet-500' => $stat['tone'] === 'violet',
            ])>
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $stat['label'] }}</p>
                        <div class="mt-2 flex items-baseline gap-2">
                            <p class="text-2xl font-semibold tabular-nums text-slate-900">{{ number_format($stat['value']) }}</p>
                            <span class="text-[11px] text-slate-400">{{ $stat['caption'] }}</span>
                        </div>
                    </div>
                    @if ($stat['tone'] !== 'slate')
                        <span @class([
                            'flex h-9 w-9 shrink-0 items-center justify-center rounded-full',
                            'bg-emerald-50 text-emerald-700' => $stat['tone'] === 'emerald',
                            'bg-amber-50 text-amber-700' => $stat['tone'] === 'amber',
                            'bg-rose-50 text-rose-700' => $stat['tone'] === 'rose',
                            'bg-violet-50 text-violet-700' => $stat['tone'] === 'violet',
                        ])>
                            <x-icon :name="$stat['tone'] === 'emerald' ? 'check' : ($stat['tone'] === 'amber' ? 'clock' : ($stat['tone'] === 'violet' ? 'circle-help' : 'triangle-alert'))" class="h-4 w-4" />
                        </span>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    <section class="surface-card overflow-hidden" aria-labelledby="child-records-heading">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-5">
            <div>
                <h3 id="child-records-heading" class="text-base font-semibold text-slate-900">
                    {{ $tab === 'children' ? 'Children List' : 'Parent Registration List' }}
                </h3>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $tab === 'children' ? 'Verified children from all your assigned villages.' : 'Parent submissions awaiting review or updated information.' }}
                </p>
            </div>
            @if ($tab === 'children')
                <a href="{{ route('role.children.index', ['tab' => 'pending']) }}" class="inline-flex items-center gap-2 rounded-lg border border-sky-200 bg-white px-3 py-2 text-xs font-semibold text-sky-800 transition hover:bg-sky-50">
                    Pending Verification
                    <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-sky-100 px-1.5 text-[10px]">{{ number_format($stats['pending'] + $stats['correction_requested']) }}</span>
                </a>
            @else
                <a href="{{ route('role.children.index', ['tab' => 'children']) }}" class="btn-secondary">Children List</a>
            @endif
        </div>

        <form method="GET" action="{{ route('role.children.index') }}" class="grid gap-2 border-b border-slate-100 p-4 sm:grid-cols-2 xl:grid-cols-[minmax(12rem,1.3fr)_minmax(10rem,0.9fr)_minmax(9rem,0.8fr)_minmax(9rem,0.75fr)_auto]">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <label>
                <span class="sr-only">{{ $tab === 'children' ? 'Search child ID or name' : 'Search registration ID or child name' }}</span>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ $tab === 'children' ? 'Search Child ID or Name' : 'Search registration ID or name' }}" class="input-control">
            </label>
            <label>
                <span class="sr-only">Filter by village</span>
                <select name="ward_id" class="input-control">
                    <option value="">{{ $tab === 'children' ? 'All Assigned Villages' : 'All Villages' }}</option>
                    @foreach ($villages as $village)
                        <option value="{{ $village->id }}" @selected((string) ($filters['ward_id'] ?? '') === (string) $village->id)>{{ $village->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="sr-only">Filter by status</span>
                <select name="status" class="input-control">
                    <option value="">All Status</option>
                    @if ($tab === 'children')
                        <option value="up_to_date" @selected(($filters['status'] ?? '') === 'up_to_date')>Up to Date</option>
                        <option value="due" @selected(($filters['status'] ?? '') === 'due')>Due</option>
                        <option value="overdue" @selected(($filters['status'] ?? '') === 'overdue')>Overdue</option>
                        <option value="manual_review" @selected(($filters['status'] ?? '') === 'manual_review')>Manual Review</option>
                    @else
                        <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>Pending</option>
                        <option value="correction_requested" @selected(($filters['status'] ?? '') === 'correction_requested')>Correction</option>
                    @endif
                </select>
            </label>
            @if ($tab === 'children')
                <label>
                    <span class="sr-only">Filter by gender</span>
                    <select name="gender_id" class="input-control">
                        <option value="">All Gender</option>
                        @foreach ($genderOptions as $gender)
                            <option value="{{ $gender->id }}" @selected((string) ($filters['gender_id'] ?? '') === (string) $gender->id)>{{ $gender->label }}</option>
                        @endforeach
                    </select>
                </label>
            @else
                <label>
                    <span class="sr-only">Filter by submission date</span>
                    <input type="date" name="submitted_date" value="{{ $filters['submitted_date'] ?? '' }}" class="input-control">
                </label>
            @endif
            <div class="flex gap-2">
                <button type="submit" class="btn-primary">Filter</button>
                <a href="{{ route('role.children.index', ['tab' => $tab]) }}" class="btn-secondary">Reset</a>
            </div>
        </form>

        @if ($records->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[980px] text-left">
                    <thead>
                        @if ($tab === 'children')
                            <tr class="table-heading border-b border-slate-100 text-[10px] uppercase tracking-wide">
                                <th scope="col" class="px-4 py-3 font-semibold sm:px-5">Child ID</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Child Name</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Gender</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Date of Birth</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Age</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Village / Tract</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Parent Name</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Action</th>
                            </tr>
                        @else
                            <tr class="table-heading border-b border-slate-100 text-[10px] uppercase tracking-wide">
                                <th scope="col" class="px-4 py-3 font-semibold sm:px-5">Reg. ID</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Child Name</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Date of Birth</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Parent Name</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Village</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Submitted</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Action</th>
                            </tr>
                        @endif
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @if ($tab === 'children')
                            @foreach ($records as $child)
                                @php($activeAddress = $child->guardian?->user?->userAddresses?->first())
                                <tr class="hover:bg-sky-50/50">
                                    <td class="whitespace-nowrap px-4 py-3 text-xs font-medium text-slate-500 sm:px-5">CH-{{ str_pad((string) $child->child_id, 3, '0', STR_PAD_LEFT) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm font-semibold text-slate-800">{{ $child->full_name }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">{{ $child->sexValue?->label ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">{{ $child->date_of_birth?->format('d M Y') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">{{ $child->age_label ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                                        {{ $child->village_name ? $child->village_name.' · ' : '' }}{{ $activeAddress?->ward?->name ?? $child->guardian?->ward?->name ?? '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">{{ $child->guardian?->full_name ?: $child->guardian?->user?->name ?: $child->guardian?->user?->email ?: '—' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($child->overdue_schedule_count > 0)
                                            <span class="rounded-full bg-rose-50 px-2.5 py-1 text-[10px] font-semibold text-rose-700">Overdue</span>
                                        @elseif ($child->due_schedule_count > 0)
                                            <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-semibold text-amber-700">Due</span>
                                        @elseif ($child->manual_review_schedule_count > 0)
                                            <span class="rounded-full bg-violet-50 px-2.5 py-1 text-[10px] font-semibold text-violet-700">Manual Review</span>
                                        @else
                                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold text-emerald-700">Up to Date</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <a href="{{ route('role.children.records.show', ['child' => $child]) }}" class="text-xs font-semibold text-sky-700 hover:text-sky-900">View</a>
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            @foreach ($records as $registration)
                                <tr class="hover:bg-sky-50/50">
                                    <td class="whitespace-nowrap px-4 py-3.5 text-xs font-medium text-slate-500 sm:px-5">REG-{{ str_pad((string) $registration->registration_id, 3, '0', STR_PAD_LEFT) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-sm font-semibold text-slate-800">{{ $registration->child_name }}</td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-600">{{ $registration->date_of_birth?->format('d M Y') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-600">{{ $registration->parent?->name ?: $registration->parent?->email }}</td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-600">{{ $registration->ward?->name ?? 'Village unavailable' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-600">{{ $registration->created_at?->format('d M Y') }}</td>
                                    <td class="px-4 py-3.5">
                                        @if ($registration->status === \App\Models\ChildRegistration::STATUS_CORRECTION_REQUESTED)
                                            <span class="rounded-full bg-rose-50 px-2.5 py-1 text-[10px] font-semibold text-rose-700">Correction</span>
                                        @else
                                            <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-semibold text-amber-700">Pending</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                        <a href="{{ route('role.children.registrations.show', ['childRegistration' => $registration]) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-sky-700 hover:text-sky-900">
                                            View Details <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 border-t border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <p class="text-xs text-slate-500">Showing {{ $records->firstItem() }}–{{ $records->lastItem() }} of {{ number_format($records->total()) }} {{ $tab === 'children' ? 'children' : 'registrations' }}</p>
                {{ $records->links() }}
            </div>
        @else
            <div class="px-6 py-12 text-center">
                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-700"><x-icon name="users-round" class="h-5 w-5" /></span>
                <h3 class="mt-3 text-sm font-semibold text-slate-900">{{ $tab === 'children' ? 'No children found' : 'No pending registrations found' }}</h3>
                <p class="mt-1 text-xs text-slate-500">{{ $tab === 'children' ? 'Registered children in your assigned villages will appear here.' : 'Parent submissions in your assigned villages will appear here.' }}</p>
            </div>
        @endif
    </section>

    <footer class="text-xs text-slate-400">{{ config('app.name', 'CBIMS') }} · Child Management</footer>
</section>
@endsection
