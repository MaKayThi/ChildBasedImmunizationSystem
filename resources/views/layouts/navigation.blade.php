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
    <div class="flex h-[4.5rem] items-center gap-3 border-b border-slate-800 px-5">
        <span class="relative h-8 w-8 shrink-0 overflow-hidden rounded-lg bg-white" aria-hidden="true">
            <img src="{{ asset('images/cbims/logo.svg') }}" alt="" class="absolute left-0 top-0 h-8 w-auto max-w-none">
        </span>
        <span class="truncate text-sm font-semibold tracking-wide text-white" :class="{ 'lg:hidden': sidebarCollapsed }">
            {{ config('app.name', 'Workspace') }}
        </span>
    </div>

    @php($isHealthWorker = ($activeRole ?? null) && \Illuminate\Support\Str::slug($activeRole->name) === 'health-worker')
    <div class="flex-1 overflow-y-auto px-3 py-5">
        @if ($isHealthWorker)
            @php($healthWorkerDashboardUrl = route('role.dashboard', ['roleSlug' => $roleSlugs[$activeRole->id]]))
            <p class="sidebar-label" :class="{ 'lg:hidden': sidebarCollapsed }">Health Worker</p>
            <nav class="space-y-1" aria-label="Health worker workspace">
                <a href="{{ $healthWorkerDashboardUrl }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.dashboard')])>
                    <x-icon name="layout-dashboard" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Dashboard</span>
                </a>
                <a href="{{ route('role.my-villages.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.my-villages.*')])>
                    <x-icon name="map-pin" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">My Villages</span>
                </a>
                <a href="{{ route('role.my-immunization-monitoring.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.my-immunization-monitoring.*')])>
                    <x-icon name="activity" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Immunization Monitoring</span>
                </a>
                <a href="{{ route('role.children.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.children.*')])>
                    <x-icon name="users-round" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Child Management</span>
                </a>
                <a href="{{ route('role.vaccination-records.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.vaccination-records.*')])>
                    <x-icon name="syringe" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Vaccination Records</span>
                </a>
                <a href="{{ route('role.my-vaccine-requests.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.my-vaccine-requests.*')])>
                    <x-icon name="clipboard-list" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Vaccine Request</span>
                </a>
                <a href="{{ route('role.my-vaccination-sessions.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.my-vaccination-sessions.*')])>
                    <x-icon name="calendar-check" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Vaccination Sessions</span>
                </a>
            </nav>

            <p class="sidebar-label mt-8" :class="{ 'lg:hidden': sidebarCollapsed }">Account</p>
            <nav class="space-y-1" aria-label="Health worker account">
                <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}" @click="sidebarOpen = false" class="sidebar-link">
                    <x-icon name="user-round" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Profile Settings</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="sidebar-link w-full text-left">
                        <x-icon name="log-out" class="h-[18px] w-[18px] shrink-0" />
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Logout</span>
                    </button>
                </form>
            </nav>
        @else
        @if (isset($availableRoles) && $availableRoles->count() > 1)
            <label for="active-role-switcher" class="sidebar-label">Active role</label>
            <form method="POST" action="{{ route('active-role.update') }}" class="mb-5">
                @csrf
                <select id="active-role-switcher" name="role_id" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-200 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-400/40"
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
                <a href="{{ ($activeRole ?? null) ? route('role.dashboard', ['roleSlug' => $roleSlugs[$activeRole->id]]) : route('dashboard') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('dashboard', 'role.dashboard')]) :title="sidebarCollapsed ? 'Dashboard' : null">
                    <x-icon name="layout-dashboard" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Dashboard Overview</span>
                </a>
            @endif
            @can('viewAny', \App\Models\User::class)
                <a href="{{ route('role.users.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.users.*')]) :title="sidebarCollapsed ? 'Users' : null">
                    <x-icon name="users" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">User Management</span>
                </a>
            @endcan
            @can('manage master data')
                <a href="{{ route('role.villages.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.villages.*')]) :title="sidebarCollapsed ? 'Village Management' : null">
                    <x-icon name="map-pin" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Village Management</span>
                </a>
            @endcan
            @can('manage master data')
                <a href="{{ route('role.health-workers.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.health-workers.*')]) :title="sidebarCollapsed ? 'Health Worker Assignment' : null">
                    <x-icon name="users-round" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Health Worker Assignment</span>
                </a>
            @endcan
            @can('manage master data')
                <a href="{{ route('role.vaccines.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.vaccines.*')]) :title="sidebarCollapsed ? 'Vaccine Management' : null">
                    <x-icon name="syringe" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Vaccine Management</span>
                </a>
            @endcan
            @can('manage master data')
                <a href="{{ route('role.vaccine-requests.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.vaccine-requests.*')]) :title="sidebarCollapsed ? 'Vaccine Requests' : null">
                    <x-icon name="clipboard-list" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Vaccine Requests</span>
                </a>
            @endcan
            @can('manage master data')
                <a href="{{ route('role.immunization-monitoring.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.immunization-monitoring.*')]) :title="sidebarCollapsed ? 'Immunization Monitoring' : null">
                    <x-icon name="calendar-check" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Immunization Monitoring</span>
                </a>
            @endcan
            @can('manage master data')
    <a href="{{ route('role.health-education.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.health-education.*')]) :title="sidebarCollapsed ? 'Health Education' : null">
        <x-icon name="book-open" class="h-[18px] w-[18px] shrink-0" />
        <span :class="{ 'lg:hidden': sidebarCollapsed }">Health Education</span>
    </a>
@endcan
        </nav>

        <p class="sidebar-label mt-8" :class="{ 'lg:hidden': sidebarCollapsed }">Administration</p>
        <nav class="space-y-1" aria-label="Administration">
            @can('viewAny', \App\Models\Role::class)
                <a href="{{ route('role.roles.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.roles.*')]) :title="sidebarCollapsed ? 'Roles' : null">
                    <x-icon name="shield" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Roles</span>
                </a>
            @endcan
            @can('viewAny', \App\Models\Permission::class)
                <a href="{{ route('role.permissions.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('role.permissions.*')]) :title="sidebarCollapsed ? 'Permissions' : null">
                    <x-icon name="key-round" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Permissions</span>
                </a>
            @endcan
        </nav>

        @can('manage master data')
            <p class="sidebar-label mt-8" :class="{ 'lg:hidden': sidebarCollapsed }">Master Data</p>
            <nav class="space-y-1" aria-label="Master Data">
                <a href="{{ route('master-data-categories.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('master-data-categories.*')]) :title="sidebarCollapsed ? 'Master Data Categories' : null">
                    <x-icon name="folder-tree" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Categories</span>
                </a>
                <a href="{{ route('master-data-items.index') }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('master-data-items.*')]) :title="sidebarCollapsed ? 'Master Data Items' : null">
                    <x-icon name="list" class="h-[18px] w-[18px] shrink-0" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Items</span>
                </a>
            </nav>
        @endcan

        <p class="sidebar-label mt-8" :class="{ 'lg:hidden': sidebarCollapsed }">Account</p>
        <nav class="space-y-1" aria-label="Account">
            <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}" @click="sidebarOpen = false" @class(['sidebar-link', 'sidebar-link-active' => request()->routeIs('profile.*', 'role.profile*')]) :title="sidebarCollapsed ? 'My profile' : null">
                <x-icon name="user-round" class="h-[18px] w-[18px] shrink-0" />
                <span :class="{ 'lg:hidden': sidebarCollapsed }">My profile</span>
            </a>
        </nav>
        @endif
    </div>

    <div class="border-t border-slate-800 p-3">
        <div class="flex items-center gap-3 rounded-lg px-2 py-2">
            @if (auth()->user()->profileImage())
                <img src="{{ route('profile.image', ['user' => auth()->user()]) }}" alt="" class="h-8 w-8 shrink-0 rounded-full object-cover ring-2 ring-slate-800">
            @else
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-800 text-xs font-semibold text-slate-200">
                    {{ strtoupper(substr(auth()->user()->name ?: auth()->user()->email, 0, 1)) }}
                </span>
            @endif
            <div class="min-w-0 flex-1" :class="{ 'lg:hidden': sidebarCollapsed }">
                <p class="truncate text-sm font-medium text-slate-100">{{ auth()->user()->name }}</p>
                <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
            </div>
        </div>
    </div>
</aside>
