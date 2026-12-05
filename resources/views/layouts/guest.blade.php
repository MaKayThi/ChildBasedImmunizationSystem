<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Workspace') }} - Account</title>
    <script>
        (function () {
            const dark = localStorage.getItem('theme') === 'dark';
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            document.documentElement.classList.toggle('dark', dark);
        }());
    </script>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" type="image/png" href="{{ asset('rbac-logo.png') }}?v=1">
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    @if (request()->routeIs('login') || request()->routeIs('register'))
        <main class="grid min-h-screen bg-[#e7f2ff] lg:grid-cols-[54%_46%]">
            <section class="relative flex min-h-[450px] flex-col overflow-hidden bg-gradient-to-br from-[#f7fbff] via-[#eaf4ff] to-[#dcecff] px-6 pt-8 sm:px-10 lg:min-h-screen lg:px-12 lg:pt-9 xl:px-16">
                <div class="pointer-events-none absolute -left-28 -top-32 h-72 w-72 rounded-full bg-white/70"></div>
                <div class="pointer-events-none absolute -right-28 top-0 h-96 w-96 rounded-full bg-blue-100/60"></div>
                <div class="pointer-events-none absolute right-[-8rem] top-44 h-[27rem] w-[27rem] rounded-full border-[3rem] border-white/35"></div>

                <a href="{{ route('home') }}" class="relative z-10 flex w-fit items-center gap-4">
                    <img src="{{ asset('images/cbims/logo.svg') }}" alt="CBIMS logo" class="h-20 w-20 object-contain sm:h-24 sm:w-24">
                    <span>
                        <span class="block text-4xl font-extrabold tracking-tight text-[#123567] sm:text-5xl">CBIMS</span>
                        <span class="mt-2 block text-sm font-bold text-[#17447f] sm:text-base">Healthy Children, Healthier Tomorrow</span>
                    </span>
                </a>

                <div class="relative z-10 flex flex-1 items-end justify-center pt-8">
                    <img
                        src="{{ asset('images/cbims/hero-vaccination.png') }}"
                        alt="A healthcare worker vaccinates a child with her mother nearby"
                        class="w-full max-w-[760px] object-contain object-bottom lg:absolute lg:bottom-0 lg:left-1/2 lg:w-[110%] lg:max-w-none lg:-translate-x-1/2"
                    >
                </div>

                <div class="relative z-10 -mx-6 grid grid-cols-3 gap-2 bg-gradient-to-r from-[#063d8d] via-[#0759bd] to-[#0875df] px-4 py-5 text-white sm:-mx-10 sm:px-8 lg:-mx-12 lg:px-10 xl:-mx-16 xl:px-14">
                    <div class="flex items-center justify-center gap-2 border-r border-white/50 pr-2">
                        <svg class="h-8 w-8 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>
                        </svg>
                        <span class="text-[10px] font-medium leading-tight sm:text-xs">Secure &amp;<br>Reliable</span>
                    </div>
                    <div class="flex items-center justify-center gap-2 border-r border-white/50 px-1">
                        <svg class="h-8 w-8 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                        <span class="text-[10px] font-medium leading-tight sm:text-xs">Community<br>Focused</span>
                    </div>
                    <div class="flex items-center justify-center gap-2 pl-1">
                        <svg class="h-8 w-8 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/><path d="M3 12h5l2-3 3 6 2-3h6"/>
                        </svg>
                        <span class="text-[10px] font-medium leading-tight sm:text-xs">Better Health<br>for Children</span>
                    </div>
                </div>
            </section>

            <section class="relative flex min-h-screen items-center justify-center px-5 py-10 sm:px-8">
                <button type="button" class="icon-button fixed right-4 top-4 z-50 bg-white shadow-sm"
                    x-data="{ dark: document.documentElement.dataset.theme === 'dark' }"
                    @click="dark = !dark; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
                    :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'">
                    <x-icon name="sun" class="h-5 w-5" x-show="dark" />
                    <x-icon name="moon" class="h-5 w-5" x-show="!dark" />
                </button>
                <div class="w-full max-w-[27rem] rounded-2xl bg-white px-6 py-7 shadow-xl shadow-blue-900/10 sm:px-8 sm:py-8">
                    {{ $slot }}
                </div>
            </section>
        </main>
    @else
        <button type="button" class="icon-button fixed right-4 top-4 z-50 bg-white shadow-sm"
            x-data="{ dark: document.documentElement.dataset.theme === 'dark' }"
            @click="dark = !dark; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
            :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'">
            <x-icon name="sun" class="h-5 w-5" x-show="dark" />
            <x-icon name="moon" class="h-5 w-5" x-show="!dark" />
        </button>
        <main class="grid min-h-screen lg:grid-cols-[minmax(0,1fr)_minmax(24rem,0.82fr)]">
            <section class="relative hidden overflow-hidden bg-slate-950 p-10 text-white lg:flex lg:flex-col lg:justify-between xl:p-14">
                <div class="absolute -right-36 -top-32 h-[28rem] w-[28rem] rounded-full border border-white/[0.06]"></div>
                <div class="absolute -right-20 -top-16 h-[22rem] w-[22rem] rounded-full border border-white/[0.08]"></div>
                <a href="{{ route('home') }}" class="relative z-10 inline-flex w-fit items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-500">
                        <x-icon name="layers" class="h-5 w-5" />
                    </span>
                    <span class="text-sm font-semibold tracking-wide">{{ config('app.name', 'Workspace') }}</span>
                </a>
                <div class="relative z-10 max-w-xl">
                    <p class="mb-4 text-xs font-semibold uppercase tracking-[0.2em] text-indigo-300">Administration</p>
                    <h1 class="text-4xl font-semibold leading-tight tracking-tight xl:text-5xl">Everything in order.<br>Room to move faster.</h1>
                    <p class="mt-5 max-w-md text-base leading-7 text-slate-400">A clear, focused workspace for managing access and keeping your team moving.</p>
                </div>
                <p class="relative z-10 text-xs text-slate-500">Secure access to your workspace</p>
            </section>

            <section class="flex min-h-screen flex-col items-center justify-center px-5 py-10 sm:px-8">
                <a href="{{ route('home') }}" class="mb-8 inline-flex items-center gap-2.5 lg:hidden">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white">
                        <x-icon name="layers" class="h-[18px] w-[18px]" />
                    </span>
                    <span class="text-sm font-semibold">{{ config('app.name', 'Workspace') }}</span>
                </a>
                <div class="w-full max-w-[25rem]">
                    {{ $slot }}
                </div>
                <p class="mt-8 text-center text-xs text-slate-400">Protected access - {{ config('app.name', 'Workspace') }}</p>
            </section>
        </main>
    @endif
    @if (config('services.recaptcha.site_key'))
        <script src="https://www.google.com/recaptcha/api.js?render={{ config('services.recaptcha.site_key') }}"></script>
        <script data-recaptcha-site-key="{{ config('services.recaptcha.site_key') }}">
            const recaptchaSiteKey = document.currentScript.dataset.recaptchaSiteKey;
            document.addEventListener('submit', async function (event) {
                const form = event.target.closest('form[data-recaptcha-action]');
                if (!form) return;

                event.preventDefault();
                const button = form.querySelector('[type="submit"]');
                if (button) {
                    button.disabled = true;
                    button.setAttribute('aria-busy', 'true');
                }

                try {
                    const token = await grecaptcha.execute(recaptchaSiteKey, {
                        action: form.dataset.recaptchaAction
                    });
                    const input = form.querySelector('[name="recaptcha_token"]');
                    if (input) input.value = token;
                    form.submit();
                } catch (error) {
                    if (button) {
                        button.disabled = false;
                        button.removeAttribute('aria-busy');
                    }
                    alert('Security verification could not start. Please try again.');
                }
            }, true);
        </script>
    @endif
</body>
</html>
