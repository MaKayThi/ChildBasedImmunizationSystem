
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Home') - {{ config('app.name', 'CBIMS') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="icon" type="image/svg+xml" href="{{ asset('images/cbims/logo.svg') }}">
</head>

<body class="min-h-screen bg-white font-sans text-slate-800 antialiased">

    <div class="flex min-h-screen flex-col">
        @php
            $showParentPortal = auth()->check() && \App\Support\ParentPortalAccess::isParentGuardian(auth()->user());
            $activeParentMenuItem = $showParentPortal ? match (true) {
                request()->routeIs('child-registrations.*') => 'register-child',
                request()->routeIs('parent.children.*') => 'children',
                request()->routeIs('parent.vaccination-sessions.*') => 'vaccination-sessions',
                request()->routeIs('parent.notifications.*') => 'notifications',
                request()->routeIs('profile.*') => 'profile',
                default => null,
            } : null;
        @endphp

        {{-- Header / Navigation --}}
        <header class="sticky top-0 z-40 border-b border-slate-100 bg-white/95 shadow-sm shadow-slate-900/[0.03] backdrop-blur">

            <nav
                x-data="{
                    menuOpen: false,
                    isLandingPage: @js(request()->routeIs('home')),
                    activeSection: @js($activeParentMenuItem === 'vaccination-sessions' ? 'vaccination-sessions' : ($activeParentMenuItem !== null ? 'parent-account' : (request()->routeIs('health-education.show') ? 'health-education' : 'home'))),

                    init() {
                        // Set active menu based on URL hash
                        if (window.location.hash) {
                            this.activeSection = window.location.hash.substring(1);
                        }

                        // Homepage sections to observe
                        const sectionIds = [
                            'schedule',
                            'health-education',
                            'vaccines',
                            'about',
                            'contact'
                        ];

                        // Automatically update active navigation while scrolling
                        const observer = new IntersectionObserver((entries) => {
                            entries.forEach((entry) => {
                                if (entry.isIntersecting) {
                                    this.activeSection = entry.target.id;
                                }
                            });
                        }, {
                            rootMargin: '-100px 0px -60% 0px',
                            threshold: 0
                        });

                        sectionIds.forEach((id) => {
                            const section = document.getElementById(id);

                            if (section) {
                                observer.observe(section);
                            }
                        });

                        // Keep Health Education active while reading an article
window.addEventListener('scroll', () => {
    if (window.location.pathname.startsWith('/health-education/')) {
        this.activeSection = 'health-education';
        return;
    }

    if (!this.isLandingPage) return;

    // Home active when scrolling to the top
    if (window.scrollY < 150) {
        this.activeSection = 'home';
    }
});
                    }
                }"
                class="relative mx-auto flex min-h-[72px] w-full max-w-screen-2xl items-center justify-between gap-4 px-4 sm:px-6 xl:grid xl:grid-cols-[auto_minmax(0,1fr)_auto] xl:px-6"
                aria-label="Main navigation"
            >

                {{-- Left: Logo and System Name --}}
                <a
                    href="{{ route('home') }}"
                    @click="activeSection = 'home'"
                    class="flex shrink-0 items-center gap-2 xl:justify-self-start"
                >
                    <img
                        src="{{ asset('images/cbims/cbims_logo.png') }}"
                        alt="CBIMS Logo"
                        class="h-12 w-auto object-contain"
                    >

                    <span class="hidden sm:block">
                        <span class="block text-base font-extrabold leading-tight tracking-tight text-slate-800">
                            CBIMS
                        </span>

                        <span class="block text-[10px] leading-tight text-slate-500">
                            Child-Based Immunization<br>
                            Management System
                        </span>
                    </span>
                </a>


                <div class="ml-auto flex items-center gap-2 xl:hidden">
                    @if ($showParentPortal)
                        <a
                            href="{{ route('parent.notifications.index') }}"
                            aria-label="Notifications ({{ $publicNotificationCount }})"
                            title="Notifications"
                            @if ($activeParentMenuItem === 'notifications') aria-current="page" @endif
                            class="relative inline-flex h-10 w-10 items-center justify-center rounded-full {{ $activeParentMenuItem === 'notifications' ? 'bg-sky-50 text-sky-700' : 'text-slate-600' }} transition hover:bg-sky-50 hover:text-sky-700"
                        >
                            <x-icon name="bell" class="h-5 w-5" />
                            @if ($publicNotificationCount > 0)
                                <span class="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[9px] font-bold text-white">
                                    {{ $publicNotificationCount > 9 ? '9+' : $publicNotificationCount }}
                                </span>
                            @endif
                        </a>
                    @endif

                    {{-- Mobile Menu Button --}}
                    <button
                        type="button"
                        @click="menuOpen = !menuOpen"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-slate-600 transition hover:bg-sky-50 xl:hidden"
                        :aria-expanded="menuOpen"
                        aria-label="Toggle navigation"
                    >
                        <x-icon name="menu" class="h-6 w-6" />
                    </button>
                </div>


                {{-- Center: Desktop Navigation Links --}}
                <div class="hidden min-w-0 items-center justify-start gap-2 2xl:gap-5 xl:flex xl:justify-self-start">

                    {{-- Home --}}
                    <a
                        href="{{ route('home') }}"
                        @click="activeSection = 'home'"
                        :class="activeSection === 'home'
                            ? 'border-b-2 border-sky-500 text-sky-700'
                            : 'border-b-2 border-transparent text-slate-600 hover:text-sky-700'"
                        class="px-1 py-3 text-sm font-semibold transition 2xl:text-base"
                    >
                        Home
                    </a>

                    {{-- Immunization Schedule --}}
                    <a
                        href="{{ route('home') }}#schedule"
                        @click="activeSection = 'schedule'"
                        :class="activeSection === 'schedule'
                            ? 'border-b-2 border-sky-500 text-sky-700'
                            : 'border-b-2 border-transparent text-slate-600 hover:text-sky-700'"
                        class="whitespace-nowrap px-1 py-3 text-sm font-semibold transition 2xl:text-base"
                    >
                        Immunization Schedule
                    </a>

                    @if ($showParentPortal)
                        <a
                            href="{{ route('parent.vaccination-sessions.index') }}"
                            :class="activeSection === 'vaccination-sessions'
                                ? 'border-b-2 border-sky-500 text-sky-700'
                                : 'border-b-2 border-transparent text-slate-600 hover:text-sky-700'"
                            class="whitespace-nowrap px-1 py-3 text-sm font-semibold transition 2xl:text-base"
                        >
                            Vaccination Sessions
                        </a>
                    @endif

                    {{-- Health Education --}}
                    <a
                        href="{{ route('home') }}#health-education"
                        @click="activeSection = 'health-education'"
                        :class="activeSection === 'health-education'
                            ? 'border-b-2 border-sky-500 text-sky-700'
                            : 'border-b-2 border-transparent text-slate-600 hover:text-sky-700'"
                        class="whitespace-nowrap px-1 py-3 text-sm font-semibold transition 2xl:text-base"
                    >
                        Health Education
                    </a>

                    {{-- Vaccines --}}
                    <a
                        href="{{ route('home') }}#vaccines"
                        @click="activeSection = 'vaccines'"
                        :class="activeSection === 'vaccines'
                            ? 'border-b-2 border-sky-500 text-sky-700'
                            : 'border-b-2 border-transparent text-slate-600 hover:text-sky-700'"
                        class="px-1 py-3 text-sm font-semibold transition 2xl:text-base"
                    >
                        Vaccines
                    </a>

                    {{-- About Us --}}
                    <a
                        href="{{ route('home') }}#about"
                        @click="activeSection = 'about'"
                        :class="activeSection === 'about'
                            ? 'border-b-2 border-sky-500 text-sky-700'
                            : 'border-b-2 border-transparent text-slate-600 hover:text-sky-700'"
                        class="whitespace-nowrap px-1 py-3 text-sm font-semibold transition 2xl:text-base"
                    >
                        About Us
                    </a>

                    {{-- Contact --}}
                    <a
                        href="{{ route('home') }}#contact"
                        @click="activeSection = 'contact'"
                        :class="activeSection === 'contact'
                            ? 'border-b-2 border-sky-500 text-sky-700'
                            : 'border-b-2 border-transparent text-slate-600 hover:text-sky-700'"
                        class="px-1 py-3 text-sm font-semibold transition 2xl:text-base"
                    >
                        Contact
                    </a>

                </div>


                {{-- Right: Login and Register Buttons --}}
                <div class="hidden items-center justify-end gap-2 xl:flex xl:justify-self-end 2xl:gap-3">

                    @guest

                        <a
                            href="{{ route('login') }}"
                            class="rounded-full border border-sky-200 px-5 py-2.5 text-sm font-semibold text-sky-700 transition hover:bg-sky-50 2xl:px-6 2xl:py-3"
                        >
                            Login
                        </a>

                        <a
                            href="{{ route('register') }}"
                            class="rounded-full bg-sky-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-800 2xl:px-6 2xl:py-3"
                        >
                            Register
                        </a>

                    @else

                        @if ($showParentPortal)
                            <a
                                href="{{ route('parent.notifications.index') }}"
                                aria-label="Notifications ({{ $publicNotificationCount }})"
                                title="Notifications"
                                @if ($activeParentMenuItem === 'notifications') aria-current="page" @endif
                                class="relative inline-flex h-10 w-10 items-center justify-center rounded-full {{ $activeParentMenuItem === 'notifications' ? 'bg-sky-50 text-sky-700' : 'text-slate-500' }} transition hover:bg-sky-50 hover:text-sky-700"
                            >
                                <x-icon name="bell" class="h-5 w-5" />
                                @if ($publicNotificationCount > 0)
                                    <span class="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[9px] font-bold text-white">
                                        {{ $publicNotificationCount > 9 ? '9+' : $publicNotificationCount }}
                                    </span>
                                @endif
                            </a>

                            <div x-data="{ open: false }" class="relative">
                                <button
                                    type="button"
                                    @click="open = !open"
                                    @click.outside="open = false"
                                    :aria-expanded="open"
                                    aria-label="Open parent account menu"
                                    class="flex items-center gap-2 rounded-full border border-sky-100 px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-sky-50"
                                >
                                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-sky-100 text-xs font-bold text-sky-700">
                                        {{ strtoupper(substr(auth()->user()->first_name ?: auth()->user()->name, 0, 1)) }}
                                    </span>
                                    <span class="max-w-32 truncate">{{ auth()->user()->name }}</span>
                                    <x-icon name="chevron-down" class="h-4 w-4 text-slate-400" />
                                </button>
                                <div x-cloak x-show="open" x-transition.origin.top.right class="absolute right-0 mt-2 w-60 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg">
                                    <a href="{{ route('child-registrations.create') }}" class="menu-link" @if ($activeParentMenuItem === 'register-child') aria-current="page" @endif>Register New Child</a>
                                    <a href="{{ route('parent.children.index') }}" class="menu-link" @if ($activeParentMenuItem === 'children') aria-current="page" @endif>My Children</a>
                                    <a href="{{ route('profile.edit') }}" class="menu-link" @if ($activeParentMenuItem === 'profile') aria-current="page" @endif>My Profile</a>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="menu-link w-full text-left">Sign out</button>
                                    </form>
                                </div>
                            </div>
                        @else
                            <a
                                href="{{ route('profile.edit') }}"
                                class="rounded-full border border-sky-200 px-5 py-2.5 text-sm font-semibold text-sky-700 transition hover:bg-sky-50 2xl:px-6 2xl:py-3"
                            >
                                {{ auth()->user()->name }}
                            </a>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="rounded-full bg-sky-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-800 2xl:px-6 2xl:py-3"
                                >
                                    Sign out
                                </button>
                            </form>
                        @endif

                    @endguest

                </div>


                {{-- Mobile Dropdown Menu --}}
                <div
                    x-cloak
                    x-show="menuOpen"
                    x-transition
                    class="absolute left-0 right-0 top-full border-b border-sky-100 bg-white px-4 py-4 shadow-lg xl:hidden"
                >

                    <div class="mx-auto flex max-w-screen-2xl flex-col gap-1">

                        {{-- Home --}}
                        <a
                            @click="menuOpen = false; activeSection = 'home'"
                            href="{{ route('home') }}"
                            :class="activeSection === 'home'
                                ? 'bg-sky-50 text-sky-700 font-semibold'
                                : 'text-slate-700'"
                            class="rounded-lg px-3 py-3 text-base font-medium hover:bg-sky-50"
                        >
                            Home
                        </a>

                        {{-- Immunization Schedule --}}
                        <a
                            @click="menuOpen = false; activeSection = 'schedule'"
                            href="{{ route('home') }}#schedule"
                            :class="activeSection === 'schedule'
                                ? 'bg-sky-50 text-sky-700 font-semibold'
                                : 'text-slate-700'"
                            class="rounded-lg px-3 py-3 text-base font-medium hover:bg-sky-50"
                        >
                            Immunization Schedule
                        </a>

                        @if ($showParentPortal)
                            <a
                                @click="menuOpen = false; activeSection = 'vaccination-sessions'"
                                href="{{ route('parent.vaccination-sessions.index') }}"
                                :class="activeSection === 'vaccination-sessions'
                                    ? 'bg-sky-50 text-sky-700 font-semibold'
                                    : 'text-slate-700'"
                                class="rounded-lg px-3 py-3 text-base font-medium hover:bg-sky-50"
                            >
                                Vaccination Sessions
                            </a>
                        @endif

                        {{-- Health Education --}}
                        <a
                            @click="menuOpen = false; activeSection = 'health-education'"
                            href="{{ route('home') }}#health-education"
                            :class="activeSection === 'health-education'
                                ? 'bg-sky-50 text-sky-700 font-semibold'
                                : 'text-slate-700'"
                            class="rounded-lg px-3 py-3 text-base font-medium hover:bg-sky-50"
                        >
                            Health Education
                        </a>

                        {{-- Vaccines --}}
                        <a
                            @click="menuOpen = false; activeSection = 'vaccines'"
                            href="{{ route('home') }}#vaccines"
                            :class="activeSection === 'vaccines'
                                ? 'bg-sky-50 text-sky-700 font-semibold'
                                : 'text-slate-700'"
                            class="rounded-lg px-3 py-3 text-base font-medium hover:bg-sky-50"
                        >
                            Vaccines
                        </a>

                        {{-- About Us --}}
                        <a
                            @click="menuOpen = false; activeSection = 'about'"
                            href="{{ route('home') }}#about"
                            :class="activeSection === 'about'
                                ? 'bg-sky-50 text-sky-700 font-semibold'
                                : 'text-slate-700'"
                            class="rounded-lg px-3 py-3 text-base font-medium hover:bg-sky-50"
                        >
                            About Us
                        </a>

                        {{-- Contact --}}
                        <a
                            @click="menuOpen = false; activeSection = 'contact'"
                            href="{{ route('home') }}#contact"
                            :class="activeSection === 'contact'
                                ? 'bg-sky-50 text-sky-700 font-semibold'
                                : 'text-slate-700'"
                            class="rounded-lg px-3 py-3 text-base font-medium hover:bg-sky-50"
                        >
                            Contact
                        </a>


                        @guest

                            <div class="mt-2 flex gap-3 border-t border-slate-100 pt-4">

                                <a
                                    href="{{ route('login') }}"
                                    class="flex-1 rounded-full border border-sky-200 px-4 py-3 text-center text-sm font-semibold text-sky-700"
                                >
                                    Login
                                </a>

                                <a
                                    href="{{ route('register') }}"
                                    class="flex-1 rounded-full bg-sky-700 px-4 py-3 text-center text-sm font-semibold text-white"
                                >
                                    Register
                                </a>

                            </div>

                        @else

                            @if ($showParentPortal)
                                <div class="mt-2 space-y-1 border-t border-slate-100 pt-3">
                                    <p class="px-3 py-2 text-xs font-semibold uppercase tracking-wide text-slate-500">My Account</p>
                                    <a href="{{ route('child-registrations.create') }}" class="menu-link" @if ($activeParentMenuItem === 'register-child') aria-current="page" @endif>Register New Child</a>
                                    <a href="{{ route('parent.children.index') }}" class="menu-link" @if ($activeParentMenuItem === 'children') aria-current="page" @endif>My Children</a>
                                    <a href="{{ route('profile.edit') }}" class="menu-link" @if ($activeParentMenuItem === 'profile') aria-current="page" @endif>My Profile</a>
                                </div>
                            @else
                                <a
                                    href="{{ route('profile.edit') }}"
                                    class="mt-2 rounded-full bg-sky-700 px-4 py-3 text-center text-sm font-semibold text-white"
                                >
                                    {{ auth()->user()->name }}
                                </a>
                            @endif

                            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                                @csrf
                                <button
                                    type="submit"
                                    class="w-full rounded-full border border-sky-200 px-4 py-3 text-center text-sm font-semibold text-sky-700 hover:bg-sky-50"
                                >
                                    Sign out
                                </button>
                            </form>

                        @endguest

                    </div>
                </div>

            </nav>

        </header>


        {{-- Main Content --}}
        <main class="flex-1">

            @if (session('success'))
                <div role="status" class="mx-auto mt-4 max-w-7xl px-4 sm:px-6 lg:px-8">
                    <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('success') }}
                    </p>
                </div>
            @endif

            @if (session('status') === 'profile-updated')
                <div role="status" class="mx-auto mt-4 max-w-7xl px-4 sm:px-6 lg:px-8">
                    <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        Your profile was updated.
                    </p>
                </div>
            @endif

            @yield('content')

        </main>


        {{-- Footer --}}
        <footer id="contact" class="border-t border-sky-900/20 bg-[#07518b] text-white">

            <div class="mx-auto flex max-w-7xl flex-col gap-5 px-4 py-7 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8">

                {{-- Footer Logo --}}
                <a href="{{ route('home') }}" class="flex items-center gap-3">

                    <img
                        src="{{ asset('images/cbims/cbims_logo.png') }}"
                        alt="CBIMS Logo"
                        class="h-12 w-auto object-contain"
                    >

                    <span>
                        <span class="block text-base font-bold">
                            CBIMS
                        </span>

                        <span class="block max-w-xs text-[10px] leading-4 text-sky-100">
                            Child-Based Immunization Management System
                        </span>
                    </span>

                </a>


                {{-- Footer Links --}}
                <div class="flex flex-wrap gap-x-5 gap-y-2 text-sm text-sky-100">

                    <a href="{{ route('home') }}" class="hover:text-white">Home</a>

                    <a href="{{ route('home') }}#schedule" class="hover:text-white">
                        Immunization Schedule
                    </a>

                    <a href="{{ route('home') }}#health-education" class="hover:text-white">
                        Health Education
                    </a>

                    <a href="{{ route('home') }}#vaccines" class="hover:text-white">
                        Vaccines
                    </a>

                    <a href="{{ route('home') }}#about" class="hover:text-white">
                        About Us
                    </a>

                    <a href="{{ route('home') }}#contact" class="hover:text-white">
                        Contact
                    </a>

                </div>


                {{-- Copyright --}}
                <p class="text-xs text-sky-100">
                    © {{ now()->year }} CBIMS. All rights reserved.
                </p>

            </div>

        </footer>

    </div>

</body>
</html>
