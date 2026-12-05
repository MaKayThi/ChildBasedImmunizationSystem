@extends('layouts.app')

@section('title', 'Register New Child')
@section('description', 'Record a child and their guardian in one of your assigned villages.')

@section('content')
<section class="space-y-5" aria-labelledby="register-child-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.my-villages.index') }}" class="hover:text-sky-700">My Villages</a>
        <span class="mx-1 text-slate-300">/</span>
        <a href="{{ route('role.children.index', ['tab' => 'children']) }}" class="hover:text-sky-700">Children List</a>
        <span class="mx-1 text-slate-300">/</span> Register New Child
    </nav>

    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 id="register-child-heading" class="text-2xl font-semibold tracking-tight text-slate-900">Register New Child</h2>
            <p class="mt-1 text-sm text-slate-500">Enter the child’s information to register a new child in your assigned village.</p>
        </div>
        <a href="{{ route('role.children.index', ['tab' => 'children']) }}" class="btn-secondary">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to Children
        </a>
    </header>

    <form method="POST" action="{{ route('role.children.store') }}" class="space-y-4">
        @csrf

        <section class="surface-card p-5 sm:p-6" aria-labelledby="child-information-heading">
            <div class="mb-5 flex items-start gap-3">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-sky-50 text-xs font-semibold text-sky-700">1</span>
                <div>
                    <h3 id="child-information-heading" class="text-sm font-semibold text-slate-900">Child Information</h3>
                    <p class="mt-1 text-xs text-slate-500">Enter the child’s basic personal information.</p>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <label class="xl:col-span-2">
                    <span class="field-label">Child Full Name <span class="text-rose-600">*</span></span>
                    <input type="text" name="child_name" value="{{ old('child_name') }}" maxlength="150" required class="input-control" autocomplete="off" placeholder="Enter child’s full name">
                    @error('child_name')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                </label>

                <label>
                    <span class="field-label">Gender <span class="text-rose-600">*</span></span>
                    <select name="sex_value_id" required class="input-control">
                        <option value="">Select gender</option>
                        @foreach ($genderOptions as $gender)
                            <option value="{{ $gender->id }}" @selected((string) old('sex_value_id') === (string) $gender->id)>{{ $gender->label }}</option>
                        @endforeach
                    </select>
                    @error('sex_value_id')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                </label>

                <label>
                    <span class="field-label">Date of Birth <span class="text-rose-600">*</span></span>
                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" min="{{ today()->subYears(18)->addDay()->toDateString() }}" max="{{ today()->toDateString() }}" required class="input-control">
                    @error('date_of_birth')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                </label>

                <label class="md:col-span-1 xl:col-span-2">
                    <span class="field-label">Place of Birth</span>
                    <input type="text" name="place_of_birth" value="{{ old('place_of_birth') }}" maxlength="200" class="input-control" placeholder="Enter place of birth (optional)">
                    @error('place_of_birth')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                </label>

                <label class="md:col-span-1 xl:col-span-2">
                    <span class="field-label">Household / Family ID</span>
                    <input type="text" name="household_id" value="{{ old('household_id') }}" maxlength="100" class="input-control" placeholder="Enter household ID (optional)">
                    @error('household_id')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                </label>
            </div>
        </section>

        <section class="surface-card border-2 border-sky-500 p-5 sm:p-6" aria-labelledby="guardian-information-heading">
            <div class="mb-5 flex items-start gap-3">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-sky-50 text-xs font-semibold text-sky-700">2</span>
                <div>
                    <h3 id="guardian-information-heading" class="text-sm font-semibold text-slate-900">Parent / Guardian Information</h3>
                    <p class="mt-1 text-xs text-slate-500">Provide contact information for the child’s parent or guardian.</p>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <label class="xl:col-span-2">
                    <span class="field-label">Parent / Guardian Name <span class="text-rose-600">*</span></span>
                    <input type="text" name="guardian_name" value="{{ old('guardian_name') }}" maxlength="150" required class="input-control" placeholder="Enter parent or guardian name">
                    @error('guardian_name')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                </label>

                <label>
                    <span class="field-label">Relationship to Child <span class="text-rose-600">*</span></span>
                    <select name="relationship" required class="input-control">
                        <option value="">Select relationship</option>
                        @foreach ($guardianRelationships as $relationship)
                            <option value="{{ $relationship }}" @selected(old('relationship') === $relationship)>{{ $relationship }}</option>
                        @endforeach
                    </select>
                    @error('relationship')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                </label>

                <label>
                    <span class="field-label">Phone Number <span class="text-rose-600">*</span></span>
                    <input type="tel" name="guardian_phone" value="{{ old('guardian_phone') }}" maxlength="30" required class="input-control" autocomplete="tel" placeholder="09XXXXXXXXX">
                    @error('guardian_phone')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                </label>

                <label class="md:col-span-2">
                    <span class="field-label">Email Address</span>
                    <input type="email" name="guardian_email" value="{{ old('guardian_email') }}" maxlength="150" class="input-control" autocomplete="email" placeholder="Enter email address (optional)">
                    @error('guardian_email')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                </label>
            </div>
        </section>

        <section class="surface-card p-5 sm:p-6" aria-labelledby="address-information-heading">
            <div class="mb-5 flex items-start gap-3">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-sky-50 text-xs font-semibold text-sky-700">3</span>
                <div>
                    <h3 id="address-information-heading" class="text-sm font-semibold text-slate-900">Address Information</h3>
                    <p class="mt-1 text-xs text-slate-500">Select the village where the child currently lives.</p>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <label>
                    <span class="field-label">Township <span class="text-rose-600">*</span></span>
                    <select id="township_id" name="township_id" required class="input-control">
                        <option value="">Select township</option>
                        @foreach ($townships as $township)
                            <option value="{{ $township->id }}" @selected((string) old('township_id') === (string) $township->id)>{{ $township->name }}</option>
                        @endforeach
                    </select>
                    @error('township_id')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                </label>

                <label>
                    <span class="field-label">Village <span class="text-rose-600">*</span></span>
                    <select id="ward_id" name="ward_id" required class="input-control" @disabled($villages->isEmpty())>
                        <option value="">Select assigned village</option>
                        @foreach ($villages as $village)
                            <option value="{{ $village->id }}" data-township="{{ $village->township_id }}" @selected((string) old('ward_id') === (string) $village->id)>
                                {{ $village->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('ward_id')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                </label>

                <label>
                    <span class="field-label">Household / Address</span>
                    <input type="text" name="address_detail" value="{{ old('address_detail') }}" maxlength="255" class="input-control" placeholder="Enter detailed address">
                    @error('address_detail')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
                </label>
            </div>
            <p class="mt-3 text-xs text-slate-500">Village selection is limited to your active assignments.</p>
            @if ($villages->isEmpty())
                <p role="alert" class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">You have no active village assignments. Contact an administrator before registering a child.</p>
            @endif
        </section>

        <aside class="flex items-start gap-3 rounded-xl border border-sky-100 bg-sky-50 px-4 py-3.5 text-sm text-sky-900">
            <x-icon name="info" class="mt-0.5 h-4 w-4 shrink-0 text-sky-700" />
            <div>
                <p class="font-semibold text-sky-800">Registration Source: Health Worker</p>
                <p class="mt-0.5 text-xs text-sky-700">This child profile will be recorded by the assigned Health Worker.</p>
            </div>
        </aside>

        <div class="flex flex-wrap justify-end gap-2">
            <a href="{{ route('role.children.index', ['tab' => 'children']) }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary" @disabled($villages->isEmpty())>
                <x-icon name="check" class="h-4 w-4" />
                Register Child
            </button>
        </div>
    </form>
</section>
@endsection

@section('scripts')
<script>
    (() => {
        const townshipSelect = document.getElementById('township_id');
        const villageSelect = document.getElementById('ward_id');
        if (!townshipSelect || !villageSelect) return;

        const filterVillages = () => {
            const townshipId = townshipSelect.value;
            const selectedOption = villageSelect.value;
            Array.from(villageSelect.options).forEach((option) => {
                if (!option.value) return;
                option.hidden = option.dataset.township !== townshipId;
                option.disabled = option.hidden;
            });
            if (selectedOption && villageSelect.selectedOptions[0]?.disabled) {
                villageSelect.value = '';
            }
        };

        townshipSelect.addEventListener('change', filterVillages);
        filterVillages();
    })();
</script>
@endsection
