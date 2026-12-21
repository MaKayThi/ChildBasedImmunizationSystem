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
    <link rel="icon" type="image/png" href="{{ asset('images/cbims/cbims_logo.png') }}?v=2">
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    @if (request()->routeIs('login') || request()->routeIs('register'))
        <header class="sticky top-0 z-40 border-b border-slate-100 bg-white/95 shadow-sm shadow-slate-900/[0.03] backdrop-blur">
            <nav x-data="{ menuOpen: false, activeSection: 'home' }"
                class="relative mx-auto flex min-h-[72px] w-full max-w-screen-2xl items-center justify-between gap-4 px-4 sm:px-6 xl:grid xl:grid-cols-[auto_minmax(0,1fr)_auto] xl:px-6"
                aria-label="Main navigation">
                <a href="{{ route('home') }}" @click="activeSection = 'home'"
                    class="flex shrink-0 items-center gap-2 xl:justify-self-start">
                    <img src="{{ asset('images/cbims/cbims_logo.png') }}" alt="CBIMS Logo" class="h-12 w-auto object-contain">
                    <span class="hidden sm:block">
                        <span class="block text-base font-extrabold leading-tight tracking-tight text-slate-800">CBIMS</span>
                        <span class="block text-[10px] leading-tight text-slate-500">Child-Based Immunization<br>Management System</span>
                    </span>
                </a>

                <div class="ml-auto flex items-center xl:hidden">
                    <button type="button" @click="menuOpen = !menuOpen"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-slate-600 transition hover:bg-sky-50"
                        :aria-expanded="menuOpen" aria-label="Toggle navigation">
                        <x-icon name="menu" class="h-6 w-6" />
                    </button>
                </div>

                <div class="hidden min-w-0 items-center justify-start gap-2 xl:flex xl:justify-self-start 2xl:gap-5">
                    <a href="{{ route('home') }}" @click="activeSection = 'home'"
                        :class="activeSection === 'home' ? 'border-sky-500 text-sky-700' : 'border-transparent text-slate-600 hover:text-sky-700'"
                        class="border-b-2 px-1 py-3 text-sm font-semibold transition 2xl:text-base">Home</a>
                    <a href="{{ route('home') }}#schedule" @click="activeSection = 'schedule'"
                        :class="activeSection === 'schedule' ? 'border-sky-500 text-sky-700' : 'border-transparent text-slate-600 hover:text-sky-700'"
                        class="whitespace-nowrap border-b-2 px-1 py-3 text-sm font-semibold transition 2xl:text-base">Immunization Schedule</a>
                    <a href="{{ route('home') }}#health-education" @click="activeSection = 'health-education'"
                        :class="activeSection === 'health-education' ? 'border-sky-500 text-sky-700' : 'border-transparent text-slate-600 hover:text-sky-700'"
                        class="whitespace-nowrap border-b-2 px-1 py-3 text-sm font-semibold transition 2xl:text-base">Health Education</a>
                    <a href="{{ route('home') }}#vaccines" @click="activeSection = 'vaccines'"
                        :class="activeSection === 'vaccines' ? 'border-sky-500 text-sky-700' : 'border-transparent text-slate-600 hover:text-sky-700'"
                        class="border-b-2 px-1 py-3 text-sm font-semibold transition 2xl:text-base">Vaccines</a>
                    <a href="{{ route('home') }}#about" @click="activeSection = 'about'"
                        :class="activeSection === 'about' ? 'border-sky-500 text-sky-700' : 'border-transparent text-slate-600 hover:text-sky-700'"
                        class="whitespace-nowrap border-b-2 px-1 py-3 text-sm font-semibold transition 2xl:text-base">About Us</a>
                    <a href="{{ route('home') }}#contact" @click="activeSection = 'contact'"
                        :class="activeSection === 'contact' ? 'border-sky-500 text-sky-700' : 'border-transparent text-slate-600 hover:text-sky-700'"
                        class="border-b-2 px-1 py-3 text-sm font-semibold transition 2xl:text-base">Contact</a>
                </div>

                <div class="hidden items-center justify-end gap-2 xl:flex xl:justify-self-end 2xl:gap-3">
                    <a href="{{ route('login') }}"
                        @if (request()->routeIs('login')) aria-current="page" @endif
                        class="rounded-full border border-sky-200 px-5 py-2.5 text-sm font-semibold text-sky-700 transition hover:bg-sky-50 2xl:px-6 2xl:py-3">Login</a>
                    <a href="{{ route('register') }}"
                        @if (request()->routeIs('register')) aria-current="page" @endif
                        class="rounded-full bg-sky-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-800 2xl:px-6 2xl:py-3">Register</a>
                </div>

                <div x-cloak x-show="menuOpen" x-transition
                    class="absolute left-0 right-0 top-full border-b border-sky-100 bg-white px-4 py-4 shadow-lg xl:hidden">
                    <div class="mx-auto flex max-w-screen-2xl flex-col gap-1">
                        <a @click="menuOpen = false; activeSection = 'home'" href="{{ route('home') }}"
                            class="rounded-lg px-3 py-3 text-base font-medium text-slate-700 hover:bg-sky-50">Home</a>
                        <a @click="menuOpen = false; activeSection = 'schedule'" href="{{ route('home') }}#schedule"
                            class="rounded-lg px-3 py-3 text-base font-medium text-slate-700 hover:bg-sky-50">Immunization Schedule</a>
                        <a @click="menuOpen = false; activeSection = 'health-education'" href="{{ route('home') }}#health-education"
                            class="rounded-lg px-3 py-3 text-base font-medium text-slate-700 hover:bg-sky-50">Health Education</a>
                        <a @click="menuOpen = false; activeSection = 'vaccines'" href="{{ route('home') }}#vaccines"
                            class="rounded-lg px-3 py-3 text-base font-medium text-slate-700 hover:bg-sky-50">Vaccines</a>
                        <a @click="menuOpen = false; activeSection = 'about'" href="{{ route('home') }}#about"
                            class="rounded-lg px-3 py-3 text-base font-medium text-slate-700 hover:bg-sky-50">About Us</a>
                        <a @click="menuOpen = false; activeSection = 'contact'" href="{{ route('home') }}#contact"
                            class="rounded-lg px-3 py-3 text-base font-medium text-slate-700 hover:bg-sky-50">Contact</a>
                        <div class="mt-2 flex gap-3 border-t border-slate-100 pt-4">
                            <a href="{{ route('login') }}"
                                class="flex-1 rounded-full border border-sky-200 px-4 py-3 text-center text-sm font-semibold text-sky-700">Login</a>
                            <a href="{{ route('register') }}"
                                class="flex-1 rounded-full bg-sky-700 px-4 py-3 text-center text-sm font-semibold text-white">Register</a>
                        </div>
                    </div>
                </div>
            </nav>
        </header>

        <main class="grid min-h-[calc(100vh-4.5rem)] bg-[#e7f2ff] lg:grid-cols-[54%_46%]">
            <section class="relative flex min-h-[450px] flex-col overflow-hidden bg-gradient-to-br from-[#f7fbff] via-[#eaf4ff] to-[#dcecff] px-6 pt-8 sm:px-10 lg:h-[calc(100vh-4.5rem)] lg:min-h-[calc(100vh-4.5rem)] lg:px-12 lg:pt-9 xl:px-16">
                <div class="pointer-events-none absolute -left-28 -top-32 h-72 w-72 rounded-full bg-white/70"></div>
                <div class="pointer-events-none absolute -right-28 top-0 h-96 w-96 rounded-full bg-blue-100/60"></div>
                <div class="pointer-events-none absolute right-[-8rem] top-44 h-[27rem] w-[27rem] rounded-full border-[3rem] border-white/35"></div>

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

            <section class="relative flex min-h-[calc(100vh-4.5rem)] items-center justify-center px-5 py-10 sm:px-8">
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
            <section @class([
                'relative hidden overflow-hidden p-10 lg:flex lg:flex-col lg:justify-between xl:p-14',
                'bg-gradient-to-br from-[#f7fbff] via-[#eaf4ff] to-[#dcecff] text-slate-900' => request()->routeIs('password.request'),
                'bg-slate-950 text-white' => ! request()->routeIs('password.request'),
            ])>
                @if (request()->routeIs('password.request'))
                    <div class="absolute -right-36 -top-32 h-[28rem] w-[28rem] rounded-full border border-white/[0.06]"></div>
                    <div class="absolute -right-20 -top-16 h-[22rem] w-[22rem] rounded-full border border-white/[0.08]"></div>
                    <a href="{{ route('home') }}" class="relative z-10 inline-flex w-fit items-center gap-3 rounded-xl bg-white/90 px-3 py-2 shadow-sm">
                        <img src="{{ asset('images/cbims/cbims_logo.png') }}" alt="CBIMS Logo" class="h-12 w-auto object-contain">
                        <span>
                            <span class="block text-base font-extrabold leading-tight tracking-tight text-slate-800">CBIMS</span>
                            <span class="block text-[10px] leading-tight text-slate-500">Child-Based Immunization<br>Management System</span>
                        </span>
                    </a>
                    <div class="relative z-10 flex flex-1 items-center justify-center py-8">
                        <img
                            src="{{ asset('images/cbims/hero-vaccination.png') }}"
                            alt="A healthcare worker vaccinates a child with her mother nearby"
                            class="max-h-[68vh] w-full max-w-[760px] object-contain drop-shadow-2xl"
                        >
                    </div>
                    <p class="relative z-10 text-xs text-slate-400">Protecting children through timely immunization</p>
                @else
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
                @endif
            </section>

            <section class="flex min-h-screen flex-col items-center justify-center px-5 py-10 sm:px-8">
                @if (request()->routeIs('password.request'))
                    <a href="{{ route('home') }}" class="mb-8 inline-flex items-center gap-3 rounded-xl bg-white/90 px-3 py-2 shadow-sm lg:hidden">
                        <img src="{{ asset('images/cbims/cbims_logo.png') }}" alt="CBIMS Logo" class="h-10 w-auto object-contain">
                        <span>
                            <span class="block text-sm font-extrabold leading-tight tracking-tight text-slate-800">CBIMS</span>
                            <span class="block text-[10px] leading-tight text-slate-500">Child-Based Immunization<br>Management System</span>
                        </span>
                    </a>
                @else
                    <a href="{{ route('home') }}" class="mb-8 inline-flex items-center gap-2.5 lg:hidden">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white">
                            <x-icon name="layers" class="h-[18px] w-[18px]" />
                        </span>
                        <span class="text-sm font-semibold">{{ config('app.name', 'Workspace') }}</span>
                    </a>
                @endif
                <div class="w-full max-w-[25rem]">
                    {{ $slot }}
                </div>
                <p class="mt-8 text-center text-xs text-slate-400">Protected access - {{ config('app.name', 'Workspace') }}</p>
            </section>
        </main>
    @endif
    @if (\App\Support\ReCaptcha::enabled())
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
                    if (!window.grecaptcha || typeof window.grecaptcha.ready !== 'function') {
                        throw new Error('reCAPTCHA is not available');
                    }

                    const token = await new Promise((resolve, reject) => {
                        window.grecaptcha.ready(async () => {
                            try {
                                resolve(await window.grecaptcha.execute(recaptchaSiteKey, {
                                    action: form.dataset.recaptchaAction
                                }));
                            } catch (error) {
                                reject(error);
                            }
                        });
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
