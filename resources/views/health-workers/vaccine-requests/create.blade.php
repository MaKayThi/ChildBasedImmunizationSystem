@extends('layouts.app')

@section('title', '')
@section('description', '')

@section('content')
<section class="mx-auto max-w-7xl space-y-5" aria-labelledby="create-vaccine-request-heading">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-sky-700">Vaccine Request</p>
            <h2 id="create-vaccine-request-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Create Vaccine Request</h2>
            <p class="mt-1 text-sm text-slate-500">Request doses for an assigned village and review its current stock.</p>
        </div>
        <a href="{{ route('role.my-vaccine-requests.index') }}" class="btn-secondary">View Requests</a>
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
        x-data="{
            items: @js(old('vaccines', [['vaccine_id' => '', 'requested_quantity' => 1]])),
            selectedVillageId: @js((string) old('village_id', '')),
            villageOptions: @js($villages->map(fn ($village) => ['id' => (string) $village->id, 'name' => $village->name])->values()),
            neededByDate: @js(old('needed_by_date', today()->addWeek()->toDateString())),
            stockBalances: @js($stockBalances),
            get selectedVaccineCount() {
                return new Set(this.items.map(item => String(item.vaccine_id)).filter(Boolean)).size;
            },
            get totalRequestedDoses() {
                return this.items.reduce((total, item) => total + (parseInt(item.requested_quantity, 10) || 0), 0);
            },
            selectedVillageName() {
                const village = this.villageOptions.find(option => option.id === String(this.selectedVillageId));
                return village ? village.name : 'Not selected';
            },
            formattedNeededByDate() {
                if (!this.neededByDate) return 'Not selected';
                const [year, month, day] = this.neededByDate.split('-').map(Number);
                return new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
                    .format(new Date(year, month - 1, day));
            },
            stockLabel(vaccineId) {
                if (!this.selectedVillageId || !vaccineId) return 'Select a village';
                const quantity = Number(this.stockBalances[`${this.selectedVillageId}:${vaccineId}`] || 0);
                return `${quantity.toLocaleString()} ${quantity === 1 ? 'dose' : 'doses'} on hand`;
            },
            addItem() { if (this.items.length < 20) this.items.push({ vaccine_id: '', requested_quantity: 1 }); },
            removeItem(index) { if (this.items.length > 1) this.items.splice(index, 1); }
        }"
        class="space-y-5"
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

        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="space-y-5">
                <section class="surface-card p-5 sm:p-6" aria-labelledby="request-details-heading">
                    <div class="mb-5 border-b border-slate-100 pb-3">
                        <h3 id="request-details-heading" class="text-base font-semibold text-slate-900">Request Details</h3>
                        <p class="mt-1 text-xs text-slate-500">Choose the assigned village and the date the vaccine doses are needed.</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="village_id" class="field-label">Village <span class="text-rose-600">*</span></label>
                            <select id="village_id" name="village_id" x-model="selectedVillageId" required class="input-control">
                                <option value="">Select Assigned Village</option>
                                @foreach ($villages as $village)
                                    <option value="{{ $village->id }}" @selected((string) old('village_id') === (string) $village->id)>{{ $village->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="needed_by_date" class="field-label">Needed By <span class="text-rose-600">*</span></label>
                            <input id="needed_by_date" name="needed_by_date" type="date" min="{{ today()->toDateString() }}" value="{{ old('needed_by_date', today()->addWeek()->toDateString()) }}" x-model="neededByDate" required class="input-control">
                        </div>
                    </div>
                </section>

                <section class="surface-card p-5 sm:p-6" aria-labelledby="requested-vaccines-heading">
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                        <div>
                            <h3 id="requested-vaccines-heading" class="text-base font-semibold text-slate-900">Requested Vaccines</h3>
                            <p class="mt-1 text-xs text-slate-500">Check the village balance, then enter the quantity you need.</p>
                        </div>
                        <button type="button" @click="addItem()" :disabled="items.length >= 20" class="btn-secondary">
                            <x-icon name="plus" class="h-4 w-4" />
                            Add Vaccine
                        </button>
                    </div>

                    <div class="space-y-3">
                        <template x-for="(item, index) in items" :key="index">
                            <div class="rounded-xl border border-slate-200 bg-white p-4">
                                <div class="grid items-end gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(9rem,0.65fr)_minmax(12rem,0.8fr)_auto]">
                                    <label>
                                        <span class="field-label">Vaccine <span class="text-rose-600">*</span></span>
                                        <select :name="`vaccines[${index}][vaccine_id]`" x-model="item.vaccine_id" required class="input-control">
                                            <option value="">Select Vaccine</option>
                                            @foreach ($vaccines as $vaccine)
                                                <option value="{{ $vaccine->vaccine_id }}">{{ $vaccine->vaccine_name }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <div>
                                        <span class="field-label">Current Stock</span>
                                        <p class="flex min-h-11 items-center rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm font-medium text-slate-700" x-text="stockLabel(item.vaccine_id)"></p>
                                    </div>
                                    <div>
                                        <span class="field-label">Requested Doses <span class="text-rose-600">*</span></span>
                                        <div class="flex min-h-11 overflow-hidden rounded-lg border border-slate-200 focus-within:border-sky-500 focus-within:ring-2 focus-within:ring-sky-100">
                                            <button type="button" @click="item.requested_quantity = Math.max(1, (Number(item.requested_quantity) || 1) - 1)" class="w-10 shrink-0 border-r border-slate-200 text-lg text-slate-600 hover:bg-slate-50" :aria-label="`Decrease requested doses for vaccine ${index + 1}`">&minus;</button>
                                            <input :name="`vaccines[${index}][requested_quantity]`" x-model="item.requested_quantity" type="number" min="1" max="2147483647" step="1" required class="min-w-0 w-full border-0 bg-white px-2 text-center text-sm font-semibold text-slate-900 focus:ring-0">
                                            <button type="button" @click="item.requested_quantity = (Number(item.requested_quantity) || 0) + 1" class="w-10 shrink-0 border-l border-slate-200 text-lg text-slate-600 hover:bg-slate-50" :aria-label="`Increase requested doses for vaccine ${index + 1}`">+</button>
                                        </div>
                                    </div>
                                    <button type="button" @click="removeItem(index)" :disabled="items.length <= 1" class="icon-button justify-self-end text-rose-600 disabled:opacity-40" :aria-label="`Remove vaccine ${index + 1}`">
                                        <x-icon name="trash-2" class="h-4 w-4" />
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <button type="button" @click="addItem()" :disabled="items.length >= 20" class="mt-4 flex w-full items-center justify-center gap-2 rounded-lg border border-dashed border-sky-300 bg-sky-50/60 px-4 py-3 text-sm font-semibold text-sky-800 transition hover:bg-sky-50 disabled:cursor-not-allowed disabled:opacity-50">
                        <x-icon name="plus" class="h-4 w-4" />
                        Add Another Vaccine
                    </button>
                    <p class="mt-2 text-right text-[11px] text-slate-400" x-text="`${items.length} of 20 vaccine types`"></p>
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
                        <p class="mt-1 text-xs text-slate-500">Review before submitting.</p>
                    </div>
                    <dl class="space-y-4 px-5 py-5">
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-xs text-slate-500">Village</dt>
                            <dd class="max-w-[65%] text-right text-xs font-semibold text-slate-800" x-text="selectedVillageName()"></dd>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-xs text-slate-500">Needed by</dt>
                            <dd class="text-right text-xs font-semibold text-slate-800" x-text="formattedNeededByDate()"></dd>
                        </div>
                        <div class="flex items-start justify-between gap-3 border-t border-slate-100 pt-4">
                            <dt class="text-xs text-slate-500">Vaccine types</dt>
                            <dd class="text-xs font-semibold tabular-nums text-slate-800" x-text="selectedVaccineCount"></dd>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-xs text-slate-500">Total requested doses</dt>
                            <dd class="text-sm font-bold tabular-nums text-sky-800" x-text="totalRequestedDoses.toLocaleString()"></dd>
                        </div>
                    </dl>
                    <div class="border-t border-slate-100 bg-slate-50/70 px-5 py-4">
                        <div class="flex gap-3">
                            <x-icon name="info" class="mt-0.5 h-4 w-4 shrink-0 text-sky-700" />
                            <div>
                                <p class="text-xs font-semibold text-slate-800">Stock and approval</p>
                                <p class="mt-1 text-[11px] leading-5 text-slate-500">Current stock excludes expired batches. An administrator reviews each request; approved stock is added to village balances only after you confirm receipt.</p>
                            </div>
                        </div>
                    </div>
                    <div class="space-y-2 border-t border-slate-100 p-5">
                        <button type="submit" @disabled($villages->isEmpty() || $vaccines->isEmpty()) class="btn-primary w-full justify-center">
                            <x-icon name="save" class="h-4 w-4" />
                            Submit Request
                        </button>
                        <a href="{{ route('role.my-vaccine-requests.index') }}" class="btn-secondary w-full justify-center">Cancel</a>
                    </div>
                </section>
            </aside>
        </div>
    </form>
</section>
@endsection
