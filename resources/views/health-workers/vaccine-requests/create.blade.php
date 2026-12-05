@extends('layouts.app')

@section('title', 'New Vaccine Request')
@section('description', 'Request vaccine doses for one of your assigned villages.')

@section('content')
<section class="mx-auto max-w-4xl space-y-5" aria-labelledby="create-vaccine-request-heading">
    <nav aria-label="Breadcrumb" class="text-xs font-medium text-slate-500">
        <a href="{{ route('role.my-vaccine-requests.index') }}" class="hover:text-sky-700">Vaccine Requests</a>
        <span class="mx-1.5 text-slate-300">/</span>
        <span class="text-sky-800">New Request</span>
    </nav>

    <header>
        <h2 id="create-vaccine-request-heading" class="text-2xl font-semibold tracking-tight text-slate-900">New Vaccine Request</h2>
        <p class="mt-1 text-sm text-slate-500">Submit a request for vaccine doses for one of your assigned villages.</p>
    </header>

    @if ($villages->isEmpty() || $vaccines->isEmpty())
        <div role="status" class="surface-card flex items-start gap-3 p-4">
            <x-icon name="info" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
            <div>
                <p class="text-sm font-semibold text-slate-800">
                    {{ $villages->isEmpty() ? 'No active village assignments.' : 'No active vaccines are available.' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $villages->isEmpty() ? 'Contact an administrator to be assigned a village before submitting a request.' : 'Please contact an administrator to add an active vaccine.' }}
                </p>
            </div>
        </div>
    @endif

    <form
        method="POST"
        action="{{ route('role.my-vaccine-requests.store') }}"
        class="surface-card space-y-6 p-5 sm:p-7"
        x-data="{
            items: @js(old('vaccines', [['vaccine_id' => '', 'requested_quantity' => 1]])),
            addItem() { if (this.items.length < 20) this.items.push({ vaccine_id: '', requested_quantity: 1 }); },
            removeItem(index) { if (this.items.length > 1) this.items.splice(index, 1); }
        }"
    >
        @csrf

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

        <section aria-labelledby="request-details-heading">
            <div class="mb-4 border-b border-slate-100 pb-3">
                <h3 id="request-details-heading" class="text-sm font-semibold text-slate-900">Request Details</h3>
                <p class="mt-1 text-xs text-slate-500">Choose the village and date the vaccine doses are needed.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="village_id" class="field-label">Village <span class="text-rose-600">*</span></label>
                    <select id="village_id" name="village_id" required class="input-control">
                        <option value="">Select Assigned Village</option>
                        @foreach ($villages as $village)
                            <option value="{{ $village->id }}" @selected((string) old('village_id') === (string) $village->id)>{{ $village->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="needed_by_date" class="field-label">Needed By <span class="text-rose-600">*</span></label>
                    <input id="needed_by_date" name="needed_by_date" type="date" min="{{ today()->toDateString() }}" value="{{ old('needed_by_date', today()->addWeek()->toDateString()) }}" required class="input-control">
                </div>
            </div>
        </section>

        <section aria-labelledby="requested-vaccines-heading">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                <div>
                    <h3 id="requested-vaccines-heading" class="text-sm font-semibold text-slate-900">Requested Vaccines</h3>
                    <p class="mt-1 text-xs text-slate-500">Add each vaccine and the number of doses required.</p>
                </div>
                <button type="button" @click="addItem()" :disabled="items.length >= 20" class="btn-secondary">
                    <x-icon name="plus" class="h-4 w-4" />
                    Add Vaccine
                </button>
            </div>

            <div class="space-y-3">
                <template x-for="(item, index) in items" :key="index">
                    <div class="grid items-end gap-3 rounded-lg border border-slate-100 p-3 sm:grid-cols-[minmax(0,1fr)_12rem_auto]">
                        <label>
                            <span class="field-label">Vaccine <span class="text-rose-600">*</span></span>
                            <select :name="`vaccines[${index}][vaccine_id]`" x-model="item.vaccine_id" required class="input-control">
                                <option value="">Select Vaccine</option>
                                @foreach ($vaccines as $vaccine)
                                    <option value="{{ $vaccine->vaccine_id }}">{{ $vaccine->vaccine_name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            <span class="field-label">Requested Doses <span class="text-rose-600">*</span></span>
                            <input :name="`vaccines[${index}][requested_quantity]`" x-model="item.requested_quantity" type="number" min="1" max="2147483647" step="1" required class="input-control">
                        </label>
                        <button type="button" @click="removeItem(index)" :disabled="items.length <= 1" class="icon-button justify-self-end text-rose-600 disabled:opacity-40" :aria-label="`Remove vaccine ${index + 1}`">
                            <x-icon name="trash-2" class="h-4 w-4" />
                        </button>
                    </div>
                </template>
            </div>
        </section>

        <div>
            <label for="notes" class="field-label">Notes</label>
            <textarea id="notes" name="notes" rows="3" maxlength="2000" class="input-control" placeholder="Add any details for the administrator (optional)">{{ old('notes') }}</textarea>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
            <a href="{{ route('role.my-vaccine-requests.index') }}" class="btn-secondary">Cancel</a>
            <button type="submit" @disabled($villages->isEmpty() || $vaccines->isEmpty()) class="btn-primary">
                <x-icon name="save" class="h-4 w-4" />
                Submit Request
            </button>
        </div>
    </form>
</section>
@endsection
