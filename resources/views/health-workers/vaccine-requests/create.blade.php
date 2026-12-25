@extends('layouts.app')

@section('title', '')
@section('description', '')

@section('content')
<section class="mx-auto max-w-7xl space-y-5" aria-labelledby="create-vaccine-request-heading">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-sky-700">Vaccine Request</p>
            <h2 id="create-vaccine-request-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Create Vaccine Request</h2>
            <p class="mt-1 text-sm text-slate-500">Request the outstanding doses for one of your eligible vaccination sessions.</p>
        </div>
        <a href="{{ route('role.my-vaccine-requests.index') }}" class="btn-secondary">View Requests</a>
    </header>

    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-semibold">Please check the request details.</p>
            <ul class="mt-1 list-inside list-disc text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($sessions->isEmpty())
        <div role="status" class="surface-card flex items-start gap-3 p-4">
            <x-icon name="info" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
            <div>
                <p class="text-sm font-semibold text-slate-800">No eligible vaccination sessions are available.</p>
                <p class="mt-1 text-xs text-slate-500">Create a planned session in an assigned village first. Sessions that have already received a request or are completed cannot be selected.</p>
            </div>
        </div>
    @else
        <section class="surface-card p-5 sm:p-6" aria-labelledby="session-selection-heading">
            <div class="mb-5 border-b border-slate-100 pb-3">
                <h3 id="session-selection-heading" class="text-base font-semibold text-slate-900">Vaccination Session</h3>
                <p class="mt-1 text-xs text-slate-500">Choose an eligible session to calculate its children and outstanding vaccine doses.</p>
            </div>
            <form method="GET" action="{{ route('role.my-vaccine-requests.create') }}" class="flex flex-wrap items-end gap-3">
                <label for="session_id" class="min-w-[16rem] flex-1">
                    <span class="field-label">Session <span class="text-rose-600">*</span></span>
                    <select id="session_id" name="session_id" required class="input-control">
                        <option value="">Select a vaccination session</option>
                        @foreach ($sessions as $session)
                            <option value="{{ $session->session_id }}" @selected((int) ($selectedSession?->session_id ?? old('session_id')) === (int) $session->session_id)>
                                {{ $session->session_name }} · {{ $session->session_date?->format('d M Y') }} · {{ $session->village?->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="btn-secondary justify-center">Load Session</button>
            </form>
            @if ($sessionSelectionError)
                <p role="alert" class="mt-3 text-xs font-medium text-rose-700">{{ $sessionSelectionError }}</p>
            @endif
        </section>

        @if ($selectedSession)
            <form method="POST" action="{{ route('role.my-vaccine-requests.store') }}" class="space-y-5">
                @csrf
                <input type="hidden" name="session_id" value="{{ $selectedSession->session_id }}">

                <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
                    <div class="space-y-5">
                        <section class="surface-card p-5 sm:p-6" aria-labelledby="request-details-heading">
                            <div class="mb-5 border-b border-slate-100 pb-3">
                                <h3 id="request-details-heading" class="text-base font-semibold text-slate-900">Request Details</h3>
                                <p class="mt-1 text-xs text-slate-500">Session details and target children come directly from the selected vaccination session.</p>
                            </div>
                            <dl class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <dt class="field-label">Session</dt>
                                    <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $selectedSession->session_name }}</dd>
                                </div>
                                <div>
                                    <dt class="field-label">Session Date</dt>
                                    <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $selectedSession->session_date?->format('d M Y') ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="field-label">Village</dt>
                                    <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $selectedSession->village?->name ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="field-label">Target Children Count</dt>
                                    <dd class="mt-1 text-sm font-semibold text-slate-800">{{ number_format($requestSummary['target_children_count']) }}</dd>
                                </div>
                            </dl>
                        </section>

                        <section class="surface-card p-5 sm:p-6" aria-labelledby="requested-vaccines-heading">
                            <div class="mb-5 border-b border-slate-100 pb-3">
                                <h3 id="requested-vaccines-heading" class="text-base font-semibold text-slate-900">Vaccine Requirements</h3>
                                <p class="mt-1 text-xs text-slate-500">Counts include only outstanding schedules for children participating in this session. Requested quantities account for usable village stock.</p>
                            </div>

                            @if ($requestItems->isNotEmpty())
                                <div class="space-y-3">
                                    @foreach ($requestItems as $item)
                                        <article class="rounded-xl border border-slate-200 bg-white p-4">
                                            <h4 class="text-sm font-semibold text-slate-900">{{ $item['vaccine_name'] }}</h4>
                                            <dl class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                                                <div>
                                                    <dt class="field-label">Children Requiring This Vaccine</dt>
                                                    <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-800">{{ number_format($item['children_requiring_count']) }}</dd>
                                                </div>
                                                <div>
                                                    <dt class="field-label">Required Doses</dt>
                                                    <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-800">{{ number_format($item['required_doses']) }}</dd>
                                                </div>
                                                <div>
                                                    <dt class="field-label">Available Village Stock</dt>
                                                    <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-800">{{ number_format($item['available_stock']) }}</dd>
                                                </div>
                                                <div>
                                                    <dt class="field-label">Requested Quantity</dt>
                                                    <dd class="mt-1 text-sm font-semibold tabular-nums text-sky-800">{{ number_format($item['requested_quantity']) }}</dd>
                                                </div>
                                            </dl>
                                        </article>
                                    @endforeach
                                </div>
                            @else
                                <p role="status" class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">No outstanding vaccine schedules were found for the children and vaccines in this session.</p>
                            @endif
                        </section>

                        <section class="surface-card p-5 sm:p-6" aria-labelledby="request-notes-heading">
                            <h3 id="request-notes-heading" class="text-base font-semibold text-slate-900">Additional Notes</h3>
                            <p class="mt-1 text-xs text-slate-500">Share any useful details with the administrator reviewing this request.</p>
                            <label for="notes" class="sr-only">Notes</label>
                            <textarea id="notes" name="notes" rows="4" maxlength="2000" class="input-control mt-4" placeholder="Add any details for the administrator (optional)">{{ old('notes') }}</textarea>
                        </section>
                    </div>

                    <aside class="space-y-4 xl:sticky xl:top-5" aria-labelledby="request-summary-heading">
                        <section class="surface-card overflow-hidden">
                            <div class="border-b border-slate-100 px-5 py-4">
                                <h3 id="request-summary-heading" class="text-base font-semibold text-slate-900">Request Summary</h3>
                                <p class="mt-1 text-xs text-slate-500">Requirements are recalculated on the server when submitted.</p>
                            </div>
                            <dl class="space-y-4 px-5 py-5">
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="text-xs text-slate-500">Target Children Count</dt>
                                    <dd class="text-right text-xs font-semibold tabular-nums text-slate-800">{{ number_format($requestSummary['target_children_count']) }}</dd>
                                </div>
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="text-xs text-slate-500">Number of Vaccine Types</dt>
                                    <dd class="text-xs font-semibold tabular-nums text-slate-800">{{ number_format($requestSummary['vaccine_types_count']) }}</dd>
                                </div>
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="text-xs text-slate-500">Total Required Doses</dt>
                                    <dd class="text-xs font-semibold tabular-nums text-slate-800">{{ number_format($requestSummary['total_required_doses']) }}</dd>
                                </div>
                                <div class="flex items-start justify-between gap-3 border-t border-slate-100 pt-4">
                                    <dt class="text-xs text-slate-500">Total Requested Doses</dt>
                                    <dd class="text-sm font-bold tabular-nums text-sky-800">{{ number_format($requestSummary['total_requested_doses']) }}</dd>
                                </div>
                            </dl>
                            <div class="border-t border-slate-100 bg-slate-50/70 px-5 py-4">
                                <div class="flex gap-3">
                                    <x-icon name="info" class="mt-0.5 h-4 w-4 shrink-0 text-sky-700" />
                                    <p class="text-[11px] leading-5 text-slate-500">Submitting a request does not deduct stock. Village stock is updated only when dispatched vaccines are received; vaccine administration deducts stock through the existing session workflow.</p>
                                </div>
                            </div>
                            <div class="space-y-2 border-t border-slate-100 p-5">
                                <button type="submit" @disabled($requestItems->isEmpty() || $requestSummary['total_requested_doses'] <= 0) class="btn-primary w-full justify-center">
                                    <x-icon name="save" class="h-4 w-4" />
                                    Submit Request
                                </button>
                                <a href="{{ route('role.my-vaccine-requests.index') }}" class="btn-secondary w-full justify-center">Cancel</a>
                            </div>
                        </section>
                    </aside>
                </div>
            </form>
        @endif
    @endif
</section>
@endsection
