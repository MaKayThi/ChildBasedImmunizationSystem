@extends('layouts.app')

@section('title', 'Add New Village')

@section('content')
<section class="mx-auto max-w-3xl" aria-labelledby="create-village-heading">
    <div class="mb-5">
        <a href="{{ route('role.villages.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-sky-700 hover:text-sky-900">
            <x-icon name="arrow-left" class="h-4 w-4" /> Back to Village Management
        </a>
        <h2 id="create-village-heading" class="mt-4 text-2xl font-semibold tracking-tight text-slate-900">Add New Village</h2>
        <p class="mt-1 text-sm text-slate-500">Choose a ward or village tract, then add a village within it.</p>
    </div>

    <form id="create-village-form" method="POST" action="{{ route('role.villages.store') }}" class="surface-card space-y-5 p-5 sm:p-7">
        @csrf
        <div>
            <label for="township_input" class="field-label">Township <span class="text-rose-600">*</span></label>
            <input
                id="township_input"
                name="township_search"
                type="text"
                list="township-options"
                value="{{ old('township_search') }}"
                required
                class="input-control"
                placeholder="Type or choose a township"
                autocomplete="off"
                aria-describedby="township-help"
            >
            <input id="township_id" name="township_id" type="hidden" value="{{ old('township_id') }}">
            <datalist id="township-options">
                @foreach ($townships as $township)
                    <option value="{{ $township->name }} — {{ $township->district?->name }}, {{ $township->district?->state?->name }}" data-id="{{ $township->id }}"></option>
                @endforeach
            </datalist>
            <p id="township-help" class="mt-1.5 text-xs text-slate-500">Select the administrative township that contains this village.</p>
            <x-input-error :messages="$errors->get('township_id')" class="mt-2" />
        </div>

        <div>
            <label for="parent_area_input" class="field-label">Ward / village tract <span class="text-rose-600">*</span></label>
            <input
                id="parent_area_input"
                name="parent_area_search"
                type="text"
                list="parent-area-options"
                value="{{ old('parent_area_search') }}"
                required
                class="input-control"
                placeholder="Type or choose a ward / village tract"
                autocomplete="off"
                aria-describedby="parent-area-help"
                disabled
            >
            <input id="parent_ward_id" name="parent_ward_id" type="hidden" value="{{ old('parent_ward_id') }}">
            <datalist id="parent-area-options"></datalist>
            <p id="parent-area-help" class="mt-1.5 text-xs text-slate-500">Choose the existing ward or village tract that contains this village.</p>
            <x-input-error :messages="$errors->get('parent_ward_id')" class="mt-2" />
        </div>

        <div>
            <label for="name" class="field-label">Village name <span class="text-rose-600">*</span></label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255" class="input-control" autocomplete="off">
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="{{ route('role.villages.index') }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="h-4 w-4" /> Save Village
            </button>
        </div>
    </form>
</section>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const townshipInput = document.getElementById('township_input');
        const townshipIdInput = document.getElementById('township_id');
        const townshipDatalist = document.getElementById('township-options');
        const parentAreaInput = document.getElementById('parent_area_input');
        const parentAreaIdInput = document.getElementById('parent_ward_id');
        const parentAreaDatalist = document.getElementById('parent-area-options');
        const parentAreaHelp = document.getElementById('parent-area-help');
        let parentAreaOptions = [];
        let loadedTownshipId = '';
        const selectedParentAreaId = @json(old('parent_ward_id'));
        const initialTownshipId = townshipIdInput.value;

        let townshipOptions = Array.from(townshipDatalist.options).map((option) => ({
            id: option.dataset.id,
            label: option.value,
        }));
        townshipOptions = makeLabelsUnique(townshipOptions);
        renderDatalist(townshipDatalist, townshipOptions);

        function resetParentArea() {
            parentAreaOptions = [];
            parentAreaInput.value = '';
            parentAreaInput.disabled = true;
            parentAreaIdInput.value = '';
            parentAreaDatalist.replaceChildren();
            parentAreaHelp.textContent = 'Choose a township first.';
        }

        async function loadParentAreas(townshipId, preferredParentAreaId = null) {
            parentAreaInput.disabled = true;
            parentAreaInput.value = '';
            parentAreaIdInput.value = '';
            parentAreaDatalist.replaceChildren();
            parentAreaHelp.textContent = 'Loading wards and village tracts...';

            try {
                const response = await fetch(`/address-locations/townships/${encodeURIComponent(townshipId)}/wards`, {
                    headers: { Accept: 'application/json' },
                });

                if (!response.ok) {
                    const message = response.status >= 500
                        ? 'Server error loading areas. Confirm database migrations are up to date.'
                        : `Could not load areas (HTTP ${response.status}). Please try again.`;
                    throw new Error(message);
                }

                const areas = (await response.json())
                    .filter((area) => area.parent_ward_id === null)
                    .map((area) => ({
                        id: String(area.id),
                        label: area.name_local ? `${area.name} (${area.name_local})` : area.name,
                    }));

                if (townshipId !== townshipIdInput.value) {
                    return;
                }

                parentAreaOptions = makeLabelsUnique(areas);
                renderDatalist(parentAreaDatalist, parentAreaOptions);

                if (parentAreaOptions.length === 0) {
                    parentAreaHelp.textContent = 'No wards or village tracts were found in this township.';
                    return;
                }

                parentAreaInput.disabled = false;
                parentAreaHelp.textContent = 'Type or choose the existing ward or village tract that contains this village.';

                const preferredOption = parentAreaOptions.find((option) => option.id === String(preferredParentAreaId));
                if (preferredOption) {
                    parentAreaInput.value = preferredOption.label;
                    parentAreaIdInput.value = preferredOption.id;
                }
            } catch (error) {
                if (townshipId !== townshipIdInput.value) {
                    return;
                }

                parentAreaHelp.textContent = error instanceof Error
                    ? error.message
                    : 'Could not load areas. Please try again.';
                console.error('Failed to load ward and village tract options:', error);
            }
        }

        townshipInput.addEventListener('input', () => {
            const option = findOption(townshipOptions, townshipInput.value);
            townshipInput.setCustomValidity(option || !townshipInput.value ? '' : 'Choose a township from the suggestions.');
            townshipIdInput.value = option ? option.id : '';

            if (!option) {
                if (loadedTownshipId) {
                    loadedTownshipId = '';
                    resetParentArea();
                }
                return;
            }

            if (loadedTownshipId !== option.id) {
                loadedTownshipId = option.id;
                loadParentAreas(option.id, option.id === initialTownshipId ? selectedParentAreaId : null);
            }
        });

        parentAreaInput.addEventListener('input', () => {
            const option = findOption(parentAreaOptions, parentAreaInput.value);
            parentAreaInput.setCustomValidity(option || !parentAreaInput.value ? '' : 'Choose a ward or village tract from the suggestions.');
            parentAreaIdInput.value = option ? option.id : '';
        });

        const selectedTownship = findOption(townshipOptions, townshipInput.value)
            || townshipOptions.find((option) => option.id === initialTownshipId);
        if (selectedTownship) {
            townshipInput.value = selectedTownship.label;
            townshipIdInput.value = selectedTownship.id;
            loadedTownshipId = selectedTownship.id;
            loadParentAreas(selectedTownship.id, selectedParentAreaId);
        } else {
            townshipIdInput.value = '';
        }

        document.getElementById('create-village-form').addEventListener('submit', (event) => {
            const townshipOption = findOption(townshipOptions, townshipInput.value);
            const parentAreaOption = findOption(parentAreaOptions, parentAreaInput.value);
            townshipInput.setCustomValidity(townshipOption ? '' : 'Choose a township from the suggestions.');
            parentAreaInput.setCustomValidity(parentAreaOption ? '' : 'Choose a ward or village tract from the suggestions.');

            if (!townshipOption || !parentAreaOption) {
                event.preventDefault();

                if (!townshipOption) {
                    townshipInput.reportValidity();
                } else {
                    parentAreaInput.reportValidity();
                }
            }
        });
    });

    function findOption(options, value) {
        const normalizedValue = value.trim().toLocaleLowerCase();

        return options.find((option) => option.label.toLocaleLowerCase() === normalizedValue);
    }

    function makeLabelsUnique(options) {
        const labelCounts = new Map();
        options.forEach((option) => labelCounts.set(option.label, (labelCounts.get(option.label) || 0) + 1));

        const duplicateIndexes = new Map();

        return options.map((option) => {
            if (labelCounts.get(option.label) === 1) {
                return option;
            }

            const index = (duplicateIndexes.get(option.label) || 0) + 1;
            duplicateIndexes.set(option.label, index);

            return { ...option, label: `${option.label} (${index})` };
        });
    }

    function renderDatalist(datalist, options) {
        datalist.replaceChildren(...options.map((option) => {
            const element = document.createElement('option');
            element.value = option.label;
            element.dataset.id = option.id;
            return element;
        }));
    }
</script>
@endsection
