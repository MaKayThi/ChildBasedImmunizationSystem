@extends('layouts.app')

@section('title', 'Add New Stock')
@section('description', 'Record new vaccine stock into the system.')

@section('content')
<section class="mx-auto max-w-4xl" aria-labelledby="create-vaccine-stock-heading">
    <a href="{{ route('role.vaccines.index') }}" class="mb-5 inline-flex items-center gap-2 rounded-lg border border-sky-200 bg-white px-3 py-2 text-sm font-semibold text-sky-700 transition hover:bg-sky-50">
        <x-icon name="arrow-left" class="h-4 w-4" /> Back to Inventory
    </a>

    <div class="mb-6 flex items-center gap-3">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700">
            <x-icon name="box" class="h-6 w-6" />
        </span>
        <div>
            <h2 id="create-vaccine-stock-heading" class="text-2xl font-semibold tracking-tight text-slate-900">Add New Stock</h2>
            <p class="mt-1 text-sm text-slate-500">Record new vaccine stock into the system.</p>
        </div>
    </div>

    @if ($vaccines->isEmpty())
        <div role="status" class="surface-card px-6 py-10 text-center">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-50 text-amber-700"><x-icon name="syringe" class="h-6 w-6" /></span>
            <h3 class="mt-4 text-sm font-semibold text-slate-900">No active vaccines available</h3>
            <p class="mt-1 text-sm text-slate-500">Add or activate a vaccine before recording stock.</p>
            <a href="{{ route('role.vaccines.index') }}" class="btn-secondary mt-4">Back to Inventory</a>
        </div>
    @else
        <form method="POST" action="{{ route('role.vaccines.store') }}" class="surface-card p-5 sm:p-7">
            @csrf

            <div class="mb-5 flex items-center gap-2 border-b border-slate-100 pb-3">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-sky-50 text-sky-700"><x-icon name="box" class="h-4 w-4" /></span>
                <h3 class="text-sm font-semibold text-slate-900">Stock Details</h3>
            </div>

            <div class="grid gap-x-5 gap-y-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="vaccine_id" class="field-label">Vaccine <span class="text-rose-600">*</span></label>
                    <div class="relative">
                        <x-icon name="syringe" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <select id="vaccine_id" name="vaccine_id" required class="input-control !pl-10">
                            <option value="">Select Vaccine</option>
                            @foreach ($vaccines as $vaccine)
                                <option value="{{ $vaccine->vaccine_id }}" @selected(old('vaccine_id') == $vaccine->vaccine_id)>
                                    {{ $vaccine->vaccine_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <x-input-error :messages="$errors->get('vaccine_id')" class="mt-1.5" />
                </div>

                <div>
                    <label for="batch_number" class="field-label">Batch Number <span class="text-rose-600">*</span></label>
                    <input id="batch_number" name="batch_number" type="text" value="{{ old('batch_number') }}" placeholder="Enter batch number" required maxlength="100" class="input-control" autocomplete="off">
                    <x-input-error :messages="$errors->get('batch_number')" class="mt-1.5" />
                </div>

                <div>
                    <label for="expiry_date" class="field-label">Expiry Date <span class="text-rose-600">*</span></label>
                    <input id="expiry_date" name="expiry_date" type="date" value="{{ old('expiry_date') }}" min="{{ today()->addDay()->toDateString() }}" required class="input-control">
                    <x-input-error :messages="$errors->get('expiry_date')" class="mt-1.5" />
                </div>

                <div>
                    <label for="quantity_on_hand" class="field-label">Quantity (Doses) <span class="text-rose-600">*</span></label>
                    <input id="quantity_on_hand" name="quantity_on_hand" type="number" value="{{ old('quantity_on_hand') }}" placeholder="Enter number of doses" required min="1" max="2147483647" step="1" class="input-control">
                    <x-input-error :messages="$errors->get('quantity_on_hand')" class="mt-1.5" />
                </div>

                <div>
                    <label for="received_date" class="field-label">Received Date <span class="text-rose-600">*</span></label>
                    <input id="received_date" name="received_date" type="date" value="{{ old('received_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required class="input-control">
                    <x-input-error :messages="$errors->get('received_date')" class="mt-1.5" />
                </div>

                <div>
                    <label for="manufacture_date" class="field-label">Manufacture Date</label>
                    <input id="manufacture_date" name="manufacture_date" type="date" value="{{ old('manufacture_date') }}" max="{{ today()->toDateString() }}" class="input-control">
                    <x-input-error :messages="$errors->get('manufacture_date')" class="mt-1.5" />
                </div>

                <div>
                    <label for="minimum_stock_level" class="field-label">Minimum Stock Level</label>
                    <input id="minimum_stock_level" name="minimum_stock_level" type="number" value="{{ old('minimum_stock_level') }}" placeholder="Enter minimum stock alert quantity" min="0" max="2147483647" step="1" class="input-control" aria-describedby="minimum-stock-help">
                    <p id="minimum-stock-help" class="mt-1 text-xs text-slate-500">Defaults to {{ number_format($defaultMinimumStockLevel) }} doses when left blank.</p>
                    <x-input-error :messages="$errors->get('minimum_stock_level')" class="mt-1.5" />
                </div>
            </div>

            <div class="mt-5 flex items-start gap-2 rounded-lg border border-blue-100 bg-blue-50 px-3 py-2.5 text-xs leading-5 text-blue-800">
                <x-icon name="info" class="mt-0.5 h-4 w-4 shrink-0" />
                <p>Please ensure the batch number and expiry date are accurate for proper vaccine tracking.</p>
            </div>

            <div class="mt-5 flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                <button type="reset" class="btn-secondary">
                    <x-icon name="rotate-cw" class="h-4 w-4" /> Reset
                </button>
                <button type="submit" class="btn-primary">
                    <x-icon name="save" class="h-4 w-4" /> Save Stock
                </button>
            </div>
        </form>
    @endif
</section>
@endsection
