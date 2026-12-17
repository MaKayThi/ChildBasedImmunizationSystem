@extends('layouts.app')

@section('title', 'Add Health Worker')

@section('content')
<section class="mx-auto max-w-3xl" aria-labelledby="assign-health-worker-heading">
    <div class="mb-5">
        <a href="{{ route('role.health-workers.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-sky-700 hover:text-sky-900">
            <x-icon name="arrow-left" class="h-4 w-4" /> Back to Health Workers
        </a>
        <h2 id="assign-health-worker-heading" class="mt-4 text-2xl font-semibold tracking-tight text-slate-900">Add Health Worker Assignment</h2>
        <p class="mt-1 text-sm text-slate-500">Assign an active health worker account to a village.</p>
    </div>

    @unless ($healthWorkerRoleExists)
        <div role="status" class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold">The Health Worker role is not configured.</p>
            <p class="mt-1">Create a role named <code class="rounded bg-amber-100 px-1.5 py-0.5">health-worker</code> and assign it to staff accounts before creating village assignments.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @can('viewAny', \App\Models\Role::class)
                    <a href="{{ route('role.roles.create') }}" class="btn-secondary">Manage Roles</a>
                @endcan
                @can('viewAny', \App\Models\User::class)
                    <a href="{{ route('role.users.index') }}" class="btn-secondary">Manage Users</a>
                @endcan
            </div>
        </div>
    @endunless

    @if ($healthWorkerRoleExists && $workers->isEmpty())
        <div role="status" class="mb-4 rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900">
            No active accounts currently have the Health Worker role. Assign the role to a staff account in User Management first.
            @can('viewAny', \App\Models\User::class)
                <a href="{{ route('role.users.index') }}" class="ml-1 font-semibold underline">Manage Users</a>
            @endcan
        </div>
    @endif

    <form method="POST" action="{{ route('role.health-workers.assignments.store') }}" class="surface-card space-y-5 p-5 sm:p-7">
        @csrf
        <div>
            <label for="health_worker_id" class="field-label">Health worker <span class="text-rose-600">*</span></label>
            <select id="health_worker_id" name="health_worker_id" required class="input-control" @disabled($workers->isEmpty())>
                <option value="">Select an active health worker</option>
                @foreach ($workers as $worker)
                    <option value="{{ $worker->id }}" @selected(old('health_worker_id', $selectedWorkerId) == $worker->id)>
                        HW-{{ str_pad((string) $worker->id, 6, '0', STR_PAD_LEFT) }} · {{ $worker->name }}{{ $worker->phone ? ' · '.$worker->phone : '' }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('health_worker_id')" class="mt-2" />
        </div>

        <div>
            <label for="township_id" class="field-label">Township <span class="text-rose-600">*</span></label>
            <select id="township_id" name="township_id" required class="input-control" onchange="loadWards(this.value)">
                <option value="">Select a township</option>
                @foreach ($townships as $township)
                    <option value="{{ $township->id }}" @selected(old('township_id') == $township->id)>
                        {{ $township->name }} · {{ $township->district?->name }}, {{ $township->district?->state?->name }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('township_id')" class="mt-2" />
        </div>

        <div>
            <label for="ward_id" class="field-label">Village Tract <span class="text-rose-600">*</span></label>
            <select id="ward_id" name="ward_id" required class="input-control" disabled>
                <option value="">Choose a township first</option>
            </select>
            <x-input-error :messages="$errors->get('ward_id')" class="mt-2" />
        </div>

        <div>
            <label for="assigned_at" class="field-label">Assignment date <span class="text-rose-600">*</span></label>
            <input id="assigned_at" name="assigned_at" type="date" value="{{ old('assigned_at', now()->toDateString()) }}" required class="input-control">
            <x-input-error :messages="$errors->get('assigned_at')" class="mt-2" />
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="{{ route('role.health-workers.index') }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary" @disabled($workers->isEmpty())>
                <x-icon name="check" class="h-4 w-4" /> Save Assignment
            </button>
        </div>
    </form>
</section>

<script>
    async function loadWards(townshipId, selectedWardId = null) {
        const select = document.getElementById('ward_id');
        select.disabled = true;
        select.innerHTML = '<option value="">Loading villages...</option>';

        if (!townshipId) {
            select.innerHTML = '<option value="">Choose a township first</option>';
            return;
        }

        try {
            const response = await fetch(`/address-locations/townships/${encodeURIComponent(townshipId)}/wards`, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                throw new Error('Unable to load villages for the selected township.');
            }

            const wards = await response.json();
            select.innerHTML = '<option value="">Select a village</option>';
            wards.forEach((ward) => {
                const option = document.createElement('option');
                option.value = ward.id;
                option.textContent = ward.name_local ? `${ward.name} (${ward.name_local})` : ward.name;
                option.selected = String(ward.id) === String(selectedWardId);
                select.appendChild(option);
            });
            select.disabled = false;
        } catch (error) {
            select.innerHTML = '<option value="">Villages could not be loaded. Please try again.</option>';
            console.error(error);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const townshipSelect = document.getElementById('township_id');
        const selectedWardId = @json(old('ward_id'));

        if (townshipSelect.value) {
            loadWards(townshipSelect.value, selectedWardId);
        }
    });
</script>
@endsection
