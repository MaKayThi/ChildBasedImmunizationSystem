@extends('layouts.app')

@section('title', '')
@section('description', '')

@section('content')
@php
    $statusKey = strtolower($vaccineRequest->status?->key ?? 'unassigned');
    $statusLabel = $vaccineRequest->status?->label
        ?: $vaccineRequest->status?->value
        ?: \Illuminate\Support\Str::headline($statusKey);

    $roleSlug = request()->route('roleSlug');
@endphp

<section class="mx-auto max-w-4xl" aria-labelledby="request-detail-heading">

    <a href="{{ route('role.vaccine-requests.index') }}"
       class="inline-flex items-center gap-2 text-sm font-medium text-sky-700 hover:text-sky-900">
        <x-icon name="arrow-left" class="h-4 w-4" />
        Back to Vaccine Requests
    </a>

    @if ($errors->any())
        <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <p class="font-semibold">Please check the following:</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-5 mt-4 flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                Request REQ-{{ str_pad((string) $vaccineRequest->request_id, 5, '0', STR_PAD_LEFT) }}
            </p>
            <h2 id="request-detail-heading"
                class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                Vaccine Request Details
            </h2>
        </div>

        <span @class([
            'inline-flex rounded-full px-3 py-1.5 text-xs font-semibold',
            'bg-amber-50 text-amber-700' => $statusKey === 'pending',
            'bg-blue-50 text-blue-700' => in_array($statusKey, ['approved', 'partially_approved'], true),
            'bg-rose-50 text-rose-700' => $statusKey === 'rejected',
            'bg-sky-50 text-sky-700' => $statusKey === 'shipped',
            'bg-emerald-50 text-emerald-700' => $statusKey === 'received',
            'bg-slate-100 text-slate-600' => ! in_array($statusKey, ['pending', 'approved', 'partially_approved', 'rejected', 'shipped', 'received'], true),
        ])>
            {{ $statusLabel }}
        </span>
    </div>

    <div class="grid gap-4 md:grid-cols-2">

        <section class="surface-card p-5 sm:p-6"
                 aria-labelledby="request-information-heading">
            <h3 id="request-information-heading"
                class="text-base font-semibold text-slate-900">
                Request Information
            </h3>

            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-slate-500">Health Worker</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">
                        {{ $vaccineRequest->requester?->name ?: '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs text-slate-500">Email</dt>
                    <dd class="mt-1 break-all text-sm font-medium text-slate-800">
                        {{ $vaccineRequest->requester?->email ?: '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs text-slate-500">Village</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">
                        {{ $vaccineRequest->village?->name ?: '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs text-slate-500">Vaccination Session</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">
                        {{ $vaccineRequest->session?->session_name ?: '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs text-slate-500">Session Date</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">
                        {{ $vaccineRequest->session?->session_date?->format('d M Y') ?? $vaccineRequest->needed_by_date?->format('d M Y') ?? '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs text-slate-500">Target Children Count</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">
                        {{ $vaccineRequest->target_children_count === null ? '—' : number_format($vaccineRequest->target_children_count) }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs text-slate-500">Submitted</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">
                        {{ $vaccineRequest->created_at?->format('d M Y, H:i') ?? '—' }}
                    </dd>
                </div>
            </dl>

            @if ($vaccineRequest->notes)
                <div class="mt-5 border-t border-slate-100 pt-4">
                    <h4 class="text-xs font-semibold text-slate-700">Notes</h4>
                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600">
                        {{ $vaccineRequest->notes }}
                    </p>
                </div>
            @endif
        </section>

        <section class="surface-card overflow-hidden"
                 aria-labelledby="requested-vaccines-heading">
            <div class="border-b border-slate-100 px-5 py-4">
                <h3 id="requested-vaccines-heading"
                    class="text-base font-semibold text-slate-900">
                    Requested Vaccines
                </h3>
            </div>

            @if ($vaccineRequest->items->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($vaccineRequest->items as $item)
                        @php
                            $approved = (int) ($item->approved_quantity ?? 0);
                            $remaining = max(0, (int) $item->requested_quantity - $approved);
                        @endphp

                        <div class="flex items-start justify-between gap-4 px-5 py-4">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">
                                    {{ $item->vaccine?->vaccine_name ?? 'Vaccine unavailable' }}
                                </p>

                                @if ($item->required_doses !== null)
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ number_format($item->children_requiring_count) }} children requiring ·
                                        {{ number_format($item->required_doses) }} required ·
                                        {{ number_format($item->available_stock) }} available at request
                                    </p>
                                @endif

                                @if ($item->notes)
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $item->notes }}
                                    </p>
                                @endif
                            </div>

                            <div class="shrink-0 text-right">
                                <p class="text-sm font-semibold text-slate-800">
                                    {{ number_format($item->requested_quantity) }} Quentities
                                </p>

                                @if ($item->approved_quantity !== null)
                                    <p class="mt-1 text-xs text-blue-700">
                                        {{ number_format($approved) }} approved
                                    </p>

                                    @if ($statusKey === 'partially_approved')
                                        <p class="mt-1 text-xs text-amber-700">
                                            {{ number_format($remaining) }} not approved
                                        </p>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="px-5 py-8 text-sm text-slate-500">
                    No vaccine line items were included in this request.
                </p>
            @endif
        </section>
    </div>

    {{-- ADMIN APPROVAL --}}
    @if ($statusKey === 'pending' && $vaccineRequest->items->isNotEmpty())
        <section class="surface-card mt-5 p-5 sm:p-6"
                 aria-labelledby="approval-heading">

            <h3 id="approval-heading" class="text-base font-semibold text-slate-900">
                Review and Approve Request
            </h3>

            <p class="mt-1 text-sm text-slate-500">
                Enter the quantity to approve for each vaccine.
                To partially approve, enter fewer doses than requested for at least one vaccine.
                At least one dose must be approved.
            </p>

            <form id="vaccine-request-approval-form"
                  method="POST"
                  action="{{ route('role.vaccine-requests.approve', [
                      'roleSlug' => $roleSlug,
                      'vaccineRequest' => $vaccineRequest->request_id,
                  ]) }}"
                  class="mt-5">

                @csrf

                <div class="space-y-4">
                    @foreach ($vaccineRequest->items as $item)
                        <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-sky-50/70 p-4">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">
                                    {{ $item->vaccine?->vaccine_name ?? 'Vaccine unavailable' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ number_format($item->children_requiring_count ?? 0) }} children ·
                                    {{ number_format($item->required_doses ?? 0) }} required ·
                                    {{ number_format($item->available_stock ?? 0) }} available ·
                                    {{ number_format($item->requested_quantity) }} requested
                                </p>
                            </div>

                            <div class="w-32">
                                <label for="approved-{{ $item->request_item_id }}"
                                       class="mb-1 block text-xs font-medium text-slate-600">
                                    Approve doses
                                </label>

                                <input
                                    id="approved-{{ $item->request_item_id }}"
                                    type="number"
                                    name="approved_quantities[{{ $item->request_item_id }}]"
                                    min="0"
                                    max="{{ $item->requested_quantity }}"
                                    value="{{ old('approved_quantities.'.$item->request_item_id, $item->requested_quantity) }}"
                                    required
                                    class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-sky-500 focus:ring-sky-500">
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
                    <p id="approval-outcome" class="text-sm text-slate-500" role="status" aria-live="polite">
                        All requested doses are selected. This will be fully approved.
                    </p>
                    <button type="submit"
                            class="inline-flex items-center rounded-lg bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700">
                        <span id="approval-submit-label">Approve Full Request</span>
                    </button>
                </div>
            </form>
        </section>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const form = document.getElementById('vaccine-request-approval-form');
                const inputs = Array.from(form.querySelectorAll('input[name^="approved_quantities["]'));
                const buttonLabel = document.getElementById('approval-submit-label');
                const outcome = document.getElementById('approval-outcome');

                function updateApprovalAction() {
                    if (inputs.some((input) => !input.checkValidity())) {
                        buttonLabel.textContent = 'Review Quantities';
                        outcome.textContent = 'Enter a valid whole number between zero and the requested amount for each vaccine.';
                        return;
                    }

                    const totalApproved = inputs.reduce((total, input) => total + Number(input.value), 0);

                    if (totalApproved === 0) {
                        buttonLabel.textContent = 'Review Quantities';
                        outcome.textContent = 'At least one dose must be approved.';
                        return;
                    }

                    const isPartialApproval = inputs.some((input) => Number(input.value) < Number(input.max));
                    buttonLabel.textContent = isPartialApproval ? 'Partially Approve Request' : 'Approve Full Request';
                    outcome.textContent = isPartialApproval
                        ? 'This request will be marked Partially Approved.'
                        : 'All requested doses are selected. This request will be fully approved.';
                }

                inputs.forEach((input) => input.addEventListener('input', updateApprovalAction));
                updateApprovalAction();
            });
        </script>

        {{-- ADMIN REJECTION --}}
        <section class="surface-card mt-5 p-5 sm:p-6"
                 aria-labelledby="rejection-heading">

            <h3 id="rejection-heading" class="text-base font-semibold text-slate-900">
                Reject Request
            </h3>

            <p class="mt-1 text-sm text-slate-500">
                Provide a reason if this request cannot be approved.
            </p>

            <form method="POST"
                  action="{{ route('role.vaccine-requests.reject', [
                      'roleSlug' => $roleSlug,
                      'vaccineRequest' => $vaccineRequest->request_id,
                  ]) }}"
                  class="mt-4">

                @csrf

                <label for="rejection-reason"
                       class="mb-1 block text-sm font-medium text-slate-700">
                    Rejection reason
                </label>

                <textarea
                    id="rejection-reason"
                    name="reason"
                    rows="3"
                    maxlength="1000"
                    required
                    class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-sky-500 focus:ring-sky-500"
                    placeholder="Explain why this request is being rejected...">{{ old('reason') }}</textarea>

                <div class="mt-4 flex justify-end">
                    <button type="submit"
                            class="rounded-lg border border-rose-200 bg-rose-50 px-5 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">
                        Reject Request
                    </button>
                </div>
            </form>
        </section>
    @endif

    {{-- ADMIN DISPATCH --}}
    @if (in_array($statusKey, ['approved', 'partially_approved'], true))
        <section class="surface-card mt-5 p-5 sm:p-6"
                 aria-labelledby="dispatch-heading">

            <h3 id="dispatch-heading" class="text-base font-semibold text-slate-900">
                Dispatch Approved Vaccines
            </h3>

            <p class="mt-1 text-sm leading-6 text-slate-500">
                Dispatch deducts the approved quantities from available,
                unexpired stock. This action cannot be repeated after dispatch.
            </p>

            <form method="POST"
                  action="{{ route('role.vaccine-requests.dispatch', [
                      'roleSlug' => $roleSlug,
                      'vaccineRequest' => $vaccineRequest->request_id,
                  ]) }}"
                  class="mt-5">

                @csrf

                <div class="flex justify-end">
                    <button type="submit"
                            class="rounded-lg bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700">
                        Dispatch Approved Quantities
                    </button>
                </div>
            </form>
        </section>
    @endif

    @if ($statusKey === 'shipped')
        <div class="mt-5 rounded-xl border border-sky-100 bg-sky-50 p-5">
            <h3 class="text-sm font-semibold text-sky-900">
                Awaiting Receipt Confirmation
            </h3>
            <p class="mt-1 text-sm leading-6 text-sky-800">
                The request has been dispatched. The Health Worker must confirm
                receipt before the request can be marked as received.
            </p>
        </div>
    @endif

</section>
@endsection
