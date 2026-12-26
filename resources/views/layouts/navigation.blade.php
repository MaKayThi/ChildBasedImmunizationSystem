<div
    x-cloak
    x-show="sidebarOpen"
    x-transition.opacity
    @click="sidebarOpen = false"
    class="fixed inset-0 z-40 bg-slate-950/40 lg:hidden"
    aria-hidden="true"
></div>

<aside
    class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-sky-900/80 bg-sky-950 text-slate-300 transition-[width,transform] duration-200 lg:translate-x-0"
    :class="{ 'translate-x-0': sidebarOpen, '-translate-x-full': !sidebarOpen, 'lg:w-[5.5rem]': sidebarCollapsed }"
    aria-label="Main navigation"
>
    <a
        href="{{ route('home') }}"
        aria-label="CBIMS home"
        class="sidebar-brand flex h-[4.5rem] items-center gap-2 border-b border-sky-800/80 px-4 transition-colors hover:bg-sky-900/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sky-400"
        :class="{ 'lg:justify-center lg:px-3': sidebarCollapsed }"
    >
        <span class="flex h-[3.75rem] w-[3.75rem] shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white shadow-sm shadow-sky-950/20">
            <img
                src="{{ asset('images/cbims/cbims_logo.png') }}"
                alt=""
                class="h-16 w-16 object-contain"
            >
        </span>
        <span class="min-w-0" :class="{ 'lg:hidden': sidebarCollapsed }">
            <span class="sidebar-brand-title block text-base font-extrabold leading-tight tracking-tight text-white">CBIMS</span>
            <span class="sidebar-brand-subtitle block text-[10px] leading-tight text-sky-100/90">
                Child-Based Immunization<br>
                Management System
            </span>
        </span>
    </a>

    @php($isHealthWorker = ($activeRole ?? null) && \Illuminate\Support\Str::slug($activeRole->name) === 'health-worker')
    <div class="flex-1 overflow-y-auto px-3 py-5">
        @if ($isHealthWorker)
            @php($healthWorkerDashboardUrl = route('role.dashboard', ['roleSlug' => $roleSlugs[$activeRole->id]]))
            <p class="sidebar-label" :class="{ 'lg:hidden': sidebarCollapsed }">Health Worker</p>
            <nav class="space-y-1" aria-label="Health worker workspace">
                <a href="{{ $healthWorkerDashboardUrl }}" @click="sidebarOpen = false" @if (request()->routeIs('role.dashboard')) aria-current="page" @endif @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.dashboard')])>
                    <x-icon name="layout-dashboard" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Dashboard</span>
                </a>
                <a href="{{ route('role.my-villages.index') }}" @click="sidebarOpen = false" @if (request()->routeIs('role.my-villages.*')) aria-current="page" @endif @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.my-villages.*')])>
                    <x-icon name="map-pin" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">My Villages</span>
                </a>
                <a href="{{ route('role.children.index') }}" @click="sidebarOpen = false" @if (request()->routeIs('role.children.*')) aria-current="page" @endif @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.children.*')])>
                    <x-icon name="users-round" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Child Management</span>
                </a>
                <a href="{{ route('role.vaccination-records.index') }}" @click="sidebarOpen = false" @if (request()->routeIs('role.vaccination-records.*')) aria-current="page" @endif @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.vaccination-records.*')])>
                    <x-icon name="syringe" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Vaccination Records</span>
                </a>
                <a href="{{ route('role.my-vaccine-requests.index') }}" @click="sidebarOpen = false" @if (request()->routeIs('role.my-vaccine-requests.*')) aria-current="page" @endif @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.my-vaccine-requests.*')])>
                    <x-icon name="clipboard-list" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Vaccine Request</span>
                </a>
                <a href="{{ route('role.my-vaccine-stock.index') }}" @click="sidebarOpen = false" @if (request()->routeIs('role.my-vaccine-stock.*')) aria-current="page" @endif @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.my-vaccine-stock.*')])>
                    <x-icon name="box" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">My Vaccine Stock</span>
                </a>
                <a href="{{ route('role.my-vaccination-sessions.index') }}" @click="sidebarOpen = false" @if (request()->routeIs('role.my-vaccination-sessions.*')) aria-current="page" @endif @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.my-vaccination-sessions.*')])>
                    <x-icon name="calendar-check" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Vaccination Sessions</span>
                </a>
                <a href="{{ route('role.my-campaigns.index') }}" @click="sidebarOpen = false" @if (request()->routeIs('role.my-campaigns.*')) aria-current="page" @endif @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.my-campaigns.*')])>
                    <x-icon name="virus" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">My Campaigns</span>
                </a>
            </nav>

        @else
        @if (isset($availableRoles) && $availableRoles->count() > 1)
            <label for="active-role-switcher" class="sidebar-label">Active role</label>
            <form method="POST" action="{{ route('active-role.update') }}" class="mb-5">
                @csrf
                <select id="active-role-switcher" name="role_id" class="sidebar-role-select w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-200 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-400/40"
                    aria-label="Switch active role" onchange="this.form.submit()">
                    @foreach ($availableRoles as $role)
                        <option value="{{ $role->id }}" @selected(($activeRole ?? null)?->id === $role->id)>
                            {{ \Illuminate\Support\Str::headline($role->name) }}
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
        <p class="sidebar-label" :class="{ 'lg:hidden': sidebarCollapsed }">CBIMS</p>
        <nav class="space-y-1" aria-label="Workspace">
            @if (($activeRole ?? null) || auth()->user()->can('access-admin-dashboard'))
                <a href="{{ ($activeRole ?? null) ? route('role.dashboard', ['roleSlug' => $roleSlugs[$activeRole->id]]) : route('dashboard') }}" @click="sidebarOpen = false" @if (request()->routeIs('dashboard', 'role.dashboard')) aria-current="page" @endif @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('dashboard', 'role.dashboard')]) :title="sidebarCollapsed ? 'Dashboard' : null">
                    <x-icon name="layout-dashboard" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Dashboard Overview</span>
                </a>
            @endif
            @can('viewAny', \App\Models\User::class)
                <a href="{{ route('role.users.index') }}" @click="sidebarOpen = false" @if (request()->routeIs('role.users.*')) aria-current="page" @endif @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.users.*')]) :title="sidebarCollapsed ? 'Users' : null">
                    <x-icon name="users" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">User Management</span>
                </a>
            @endcan
            @can('manage master data')
                <a href="{{ route('role.villages.index') }}" @click="sidebarOpen = false" @if (request()->routeIs('role.villages.*')) aria-current="page" @endif @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.villages.*')]) :title="sidebarCollapsed ? 'Village Management' : null">
                    <x-icon name="map-pin" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Village Management</span>
                </a>
            @endcan
            @can('manage master data')
                <a href="{{ route('role.health-workers.index') }}" @click="sidebarOpen = false" @if (request()->routeIs('role.health-workers.*')) aria-current="page" @endif @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.health-workers.*')]) :title="sidebarCollapsed ? 'Health Worker Assignment' : null">
                    <x-icon name="users-round" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Health Worker Assignment</span>
                </a>
            @endcan
            @can('manage master data')
                <a href="{{ route('role.vaccines.index') }}" @click="sidebarOpen = false" @if (request()->routeIs('role.vaccines.*')) aria-current="page" @endif @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.vaccines.*')]) :title="sidebarCollapsed ? 'Vaccine Management' : null">
                    <x-icon name="syringe" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Vaccine Management</span>
                </a>
            @endcan
            @can('manage master data')
                <a href="{{ route('role.vaccine-requests.index') }}" @click="sidebarOpen = false" @if (request()->routeIs('role.vaccine-requests.*')) aria-current="page" @endif @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.vaccine-requests.*')]) :title="sidebarCollapsed ? 'Vaccine Requests' : null">
                    <x-icon name="clipboard-list" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Vaccine Requests</span>
                </a>
            @endcan
            @can('manage master data')
    <a href="{{ route('role.health-education.index') }}" @click="sidebarOpen = false" @if (request()->routeIs('role.health-education.*')) aria-current="page" @endif @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.health-education.*')]) :title="sidebarCollapsed ? 'Health Education' : null">
        <x-icon name="book-open" class="h-[18px] w-[18px] shrink-0" />
        <span :class="{ 'lg:hidden': sidebarCollapsed }">Health Education</span>
    </a>
@endcan
            @if (
                ($activeRole ?? null)
                && ! \App\Support\ParentPortalAccess::isParentGuardian(auth()->user())
                && ! \App\Support\ParentPortalAccess::isParentRole($activeRole)
                && \Illuminate\Support\Str::slug($activeRole->name) !== 'health-worker'
                && auth()->user()->can('viewAny', \App\Models\Campaign::class)
            )
                <a href="{{ route('role.campaigns.index', ['roleSlug' => $roleSlugs[$activeRole->id]]) }}" @click="sidebarOpen = false" @if (request()->routeIs('role.campaigns.*')) aria-current="page" @endif @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.campaigns.*')]) :title="sidebarCollapsed ? 'Campaign Management' : null">
                    <x-icon name="virus" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Campaign Management</span>
                </a>
            @endif
        </nav>

        <p class="sidebar-label mt-8" :class="{ 'lg:hidden': sidebarCollapsed }">Administration</p>
        <nav class="space-y-1" aria-label="Administration">
            @can('viewAny', \App\Models\Role::class)
                <a href="{{ route('role.roles.index') }}" @click="sidebarOpen = false" @if (request()->routeIs('role.roles.*')) aria-current="page" @endif @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.roles.*')]) :title="sidebarCollapsed ? 'Roles' : null">
                    <x-icon name="shield" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Roles</span>
                </a>
            @endcan
            @can('viewAny', \App\Models\Permission::class)
                <a href="{{ route('role.permissions.index') }}" @click="sidebarOpen = false" @if (request()->routeIs('role.permissions.*')) aria-current="page" @endif @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.permissions.*')]) :title="sidebarCollapsed ? 'Permissions' : null">
                    <x-icon name="key-round" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Permissions</span>
                </a>
            @endcan
        </nav>

        @endif
    </div>

    <div class="sidebar-user border-t border-slate-800 p-3">
        <div class="flex items-center gap-3 rounded-lg px-2 py-2">
            @if (auth()->user()->profileImage())
                <img src="{{ route('profile.image', ['user' => auth()->user()]) }}" alt="" class="sidebar-user-photo h-8 w-8 shrink-0 rounded-full object-cover ring-2 ring-slate-800">
            @else
                <span class="sidebar-user-avatar flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-800 text-xs font-semibold text-slate-200">
                    {{ strtoupper(substr(auth()->user()->name ?: auth()->user()->email, 0, 1)) }}
                </span>
            @endif
            <div class="min-w-0 flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                <p class="sidebar-user-name truncate text-sm font-medium text-slate-100">{{ auth()->user()->name }}</p>
                <p class="sidebar-user-email truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
            </div>
        </div>
    </div>
</aside>
