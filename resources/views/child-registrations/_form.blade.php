<form method="POST" action="{{ $action }}" class="surface-card space-y-5 p-5 sm:p-7">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <label class="sm:col-span-2">
            <span class="mb-1.5 block text-sm font-medium text-slate-700">Child’s full name <span class="text-rose-600">*</span></span>
            <input type="text" name="child_name" value="{{ old('child_name', $registration?->child_name) }}" maxlength="150" required class="input-control" autocomplete="name">
            @error('child_name')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
        </label>

        <label>
            <span class="mb-1.5 block text-sm font-medium text-slate-700">Date of birth <span class="text-rose-600">*</span></span>
            <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $registration?->date_of_birth?->format('Y-m-d')) }}" max="{{ today()->toDateString() }}" min="{{ today()->subYears(18)->addDay()->toDateString() }}" required class="input-control">
            @error('date_of_birth')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
        </label>

        <label>
            <span class="mb-1.5 block text-sm font-medium text-slate-700">Village <span class="text-rose-600">*</span></span>
            <select name="ward_id" required class="input-control">
                <option value="">Select village</option>
                @foreach ($villages as $village)
                    <option value="{{ $village->id }}" @selected((string) old('ward_id', $registration?->ward_id) === (string) $village->id)>
                        {{ $village->name }}{{ $village->township?->name ? ' · '.$village->township->name : '' }}
                    </option>
                @endforeach
            </select>
            @error('ward_id')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
        </label>

        <label>
            <span class="mb-1.5 block text-sm font-medium text-slate-700">Sex</span>
            <select name="sex_value_id" class="input-control">
                <option value="">Select if known</option>
                @foreach ($sexOptions as $option)
                    <option value="{{ $option->id }}" @selected((string) old('sex_value_id', $registration?->sex_value_id) === (string) $option->id)>{{ $option->label }}</option>
                @endforeach
            </select>
            @error('sex_value_id')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
        </label>

        <label>
            <span class="mb-1.5 block text-sm font-medium text-slate-700">Birth weight (kg)</span>
            <input type="number" name="birth_weight" value="{{ old('birth_weight', $registration?->birth_weight) }}" min="0.1" max="15" step="0.01" class="input-control" inputmode="decimal">
            @error('birth_weight')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
        </label>

        <label class="sm:col-span-2">
            <span class="mb-1.5 block text-sm font-medium text-slate-700">Place of birth</span>
            <input type="text" name="place_of_birth" value="{{ old('place_of_birth', $registration?->place_of_birth) }}" maxlength="200" class="input-control">
            @error('place_of_birth')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
        </label>
    </div>

    @if ($villages->isEmpty())
        <p role="alert" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Village locations are not available right now. Please contact CBIMS support before submitting.</p>
    @endif

    <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4">
        <a href="{{ route('child-registrations.index') }}" class="btn-secondary">Cancel</a>
        <button type="submit" class="btn-primary" @disabled($villages->isEmpty())>
            <x-icon name="check" class="h-4 w-4" />
            {{ $method === 'POST' ? 'Submit for Verification' : 'Save and Resubmit' }}
        </button>
    </div>
</form>
