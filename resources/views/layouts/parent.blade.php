<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Parent Portal') - {{ config('app.name', 'CBIMS') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/cbims/logo.svg') }}">
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
    <div class="flex min-h-screen flex-col">
        <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 shadow-sm shadow-slate-900/[0.03] backdrop-blur">
            <div class="mx-auto flex min-h-[76px] max-w-7xl items-center justify-between gap-5 px-4 sm:px-6 lg:px-8">
                <a href="{{ route('parent.dashboard') }}" class="flex shrink-0 items-center gap-2">
                    <img src="{{ asset('images/cbims/cbims_logo.png') }}" alt="CBIMS" class="h-11 w-auto object-contain">
                    <span class="hidden sm:block">
                        <span class="block text-base font-extrabold leading-tight tracking-tight text-slate-800">CBIMS</span>
                        <span class="block text-[10px] leading-tight text-slate-500">Parent Portal</span>
                    </span>
                </a>

                <nav aria-label="Parent portal navigation" class="flex min-w-0 flex-1 items-center justify-center gap-1 overflow-x-auto sm:gap-3">
                    @foreach ([
                        ['route' => 'parent.dashboard', 'label' => 'Dashboard', 'active' => request()->routeIs('parent.dashboard')],
                        ['route' => 'parent.children.index', 'label' => 'My Children', 'active' => request()->routeIs('parent.children.*')],
                        ['route' => 'parent.schedules.index', 'label' => 'Vaccination Schedule', 'active' => request()->routeIs('parent.schedules.*')],
                        ['route' => 'parent.history.index', 'label' => 'History', 'active' => request()->routeIs('parent.history.*')],
                    ] as $item)
                        <a href="{{ route($item['route']) }}"
                            @class([
                                'whitespace-nowrap rounded-lg px-3 py-2 text-sm font-semibold transition',
                                'bg-sky-50 text-sky-700' => $item['active'],
                                'text-slate-600 hover:bg-slate-50 hover:text-sky-700' => ! $item['active'],
                            ])>
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                    <a href="{{ route('parent.notifications.index') }}" aria-label="Notifications"
                        class="relative flex h-10 w-10 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-100 hover:text-sky-700">
                        <x-icon name="mail" class="h-5 w-5" />
                        @if (($notificationCount ?? 0) > 0)
                            <span class="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[9px] font-bold text-white">{{ $notificationCount > 9 ? '9+' : $notificationCount }}</span>
                        @endif
                    </a>
                    <div class="hidden h-8 border-l border-slate-200 sm:block"></div>
                    <div x-data="{ open: false }" class="relative">
                        <button type="button" @click="open = !open" @click.outside="open = false"
                            class="flex items-center gap-2 rounded-full p-1.5 transition hover:bg-slate-100"
                            :aria-expanded="open" aria-label="Open account menu">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-sky-100 text-sm font-bold text-sky-700">
                                {{ strtoupper(substr(auth()->user()->first_name ?: auth()->user()->name, 0, 1)) }}
                            </span>
                            <span class="hidden max-w-32 truncate text-sm font-semibold text-slate-700 sm:block">{{ auth()->user()->name }}</span>
                            <x-icon name="chevron-down" class="hidden h-4 w-4 text-slate-400 sm:block" />
                        </button>
                        <div x-cloak x-show="open" x-transition.origin.top.right class="absolute right-0 mt-2 w-48 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg">
                            <a href="{{ route('profile.edit') }}" class="menu-link">
                                <x-icon name="user-round" class="h-4 w-4" /> My Profile
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="menu-link w-full text-left">
                                    <x-icon name="log-out" class="h-4 w-4" /> Sign out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
            @if (session('success'))
                <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
            @endif
            @yield('content')
        </main>

        <footer class="border-t border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-1 px-4 py-5 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <span>CBIMS Parent Portal</span>
                <span>Child-Based Immunization Management System</span>
            </div>
        </footer>
    </div>
</body>
</html>
