<x-guest-layout>
    <div class="mb-6 text-center">
        <span class="mx-auto mb-3 flex h-20 w-20 items-center justify-center rounded-full bg-[#e6f2ff] text-[#0865c5]">
            <svg class="h-11 w-11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="4" y="10" width="16" height="12" rx="2"/>
                <path d="M8 10V7a4 4 0 1 1 8 0v3"/>
                <circle cx="12" cy="15" r="1"/>
                <path d="M12 16v2"/>
            </svg>
        </span>
        <h1 class="text-3xl font-bold tracking-tight text-[#15345f]">{{ __('Welcome Back!') }}</h1>
        <p class="mt-1 text-base text-[#29476e]">{{ __('Sign in to access CBIMS') }}</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if ($errors->has('oauth'))
        <div role="alert" class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-3 text-sm text-rose-800">
            {{ $errors->first('oauth') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" data-recaptcha-action="login">
        @csrf
        <input type="hidden" name="recaptcha_token" value="">

        <div class="mb-3">
            <x-input-label for="email" :value="__('Email address')" :required="true" class="sr-only" />
            <div class="relative">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-[#173b71]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M3 5.5A1.5 1.5 0 0 1 4.5 4h15A1.5 1.5 0 0 1 21 5.5v13a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 18.5v-13Zm1.7.1 7.3 5.7 7.3-5.7H4.7Zm14.8 1.9-7.1 5.6a.7.7 0 0 1-.8 0L4.5 7.5v11h15v-11Z"/>
                </svg>
                <x-text-input id="email" class="w-full rounded-xl border-slate-300 py-3 pl-11 pr-4 text-sm placeholder:text-slate-400 focus:border-blue-500 focus:ring-blue-500/20"
                    type="email" name="email" :value="old('email')" autofocus autocomplete="username" placeholder="{{ __('Email address') }}" />
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mb-4">
            <x-input-label for="password" :value="__('Password')" :required="true" class="sr-only" />
            <div x-data="{ showPassword: false }" class="relative">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-[#173b71]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M7 3a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2a2 2 0 0 1 1 1.73v14.54A2.73 2.73 0 0 1 15.27 24H8.73A2.73 2.73 0 0 1 6 21.27V6.73A2 2 0 0 1 7 5V3Zm2 0v2h6V3H9Zm3 8a2 2 0 0 0-1 3.73V18h2v-3.27A2 2 0 0 0 12 11Z"/>
                </svg>
                <x-text-input id="password" class="w-full rounded-xl border-slate-300 py-3 pl-11 pr-12 text-sm placeholder:text-slate-400 focus:border-blue-500 focus:ring-blue-500/20"
                    x-bind:type="showPassword ? 'text' : 'password'" name="password" autocomplete="current-password" placeholder="{{ __('Password') }}" />

                <button type="button" @click="showPassword = !showPassword"
                    aria-label="{{ __('Toggle password visibility') }}" title="{{ __('Show or hide password') }}"
                    class="absolute right-3 top-1/2 -translate-y-1/2 rounded p-1 text-[#173b71] hover:text-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <svg x-show="!showPassword" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg x-show="showPassword" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m3 3 18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9"/><path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6"/>
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mb-5 flex items-center justify-between">
            <label for="remember_me" class="inline-flex cursor-pointer items-center gap-2 text-sm text-[#29476e]">
                <input id="remember_me" type="checkbox"
                    class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500" name="remember">
                <span>{{ __('Remember me') }}</span>
            </label>
            @if (Route::has('password.request'))
                <a class="text-sm font-medium text-[#0865c5] hover:text-[#064e9c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                    href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
            @endif
        </div>

        <x-primary-button class="min-h-[3.1rem] w-full rounded-xl bg-gradient-to-r from-[#0875e1] to-[#0752b6] text-base font-semibold shadow-md shadow-blue-700/20 transition hover:brightness-105">
            {{ __('Login') }}
        </x-primary-button>
        <x-input-error :messages="$errors->get('recaptcha_token')" class="mt-3" />
    </form>

    <div class="my-5 flex items-center gap-3">
        <span class="h-px flex-1 bg-slate-300"></span>
        <span class="text-xs font-medium text-slate-500">{{ __('Or continue with') }}</span>
        <span class="h-px flex-1 bg-slate-300"></span>
    </div>

    <div>
        <a href="{{ route('google') }}"
            class="inline-flex min-h-[3.25rem] w-full items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-900 shadow-sm transition hover:border-blue-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
            <svg class="h-6 w-6 shrink-0" viewBox="0 0 48 48" aria-hidden="true">
                <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z"/>
                <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.76 7.18l7.73 6C44.42 37.98 46.98 31.86 46.98 24.55Z"/>
                <path fill="#FBBC05" d="M10.53 28.59a14.4 14.4 0 0 1 0-9.18l-7.98-6.19a24 24 0 0 0 0 21.56l7.98-6.19Z"/>
                <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.91-5.8l-7.73-6c-2.14 1.45-4.88 2.3-8.18 2.3-6.26 0-11.57-4.22-13.46-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z"/>
            </svg>
            <span>Google</span>
        </a>

        <!-- <a href="{{ route('github') }}"
            class="inline-flex min-h-[2.75rem] items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-3 text-sm font-semibold text-slate-900 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
            <svg class="h-5 w-5 shrink-0 fill-slate-900" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M12 .9a11.1 11.1 0 0 0-3.51 21.63c.55.1.76-.24.76-.54v-2.08c-3.1.67-3.75-1.32-3.75-1.32-.5-1.29-1.23-1.63-1.23-1.63-1.01-.69.08-.68.08-.68 1.12.08 1.7 1.15 1.7 1.15.99 1.69 2.6 1.2 3.23.92.1-.72.39-1.2.7-1.48-2.47-.28-5.07-1.24-5.07-5.5 0-1.22.44-2.22 1.15-3-.12-.28-.5-1.42.11-2.96 0 0 .94-.3 3.05 1.14a10.6 10.6 0 0 1 5.55 0c2.12-1.44 3.05-1.14 3.05-1.14.61 1.54.23 2.68.12 2.96.72.78 1.14 1.78 1.14 3.01 0 4.27-2.6 5.21-5.08 5.49.4.35.75 1.02.75 2.06v3.06c0 .3.2.65.77.54A11.1 11.1 0 0 0 12 .9Z"/>
            </svg>
            <span>GitHub</span>
        </a> -->
    </div>

    @if (Route::has('register'))
        <div class="mt-6 flex items-start gap-3 rounded-xl bg-[#e4f1ff] px-4 py-3.5 text-[#17447f]">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-[#0875d1]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm1 15h-2v-6h2v6Zm0-8h-2V7h2v2Z"/>
            </svg>
            <p class="text-xs leading-5">
                {{ __("For parents and guardians, please register to manage your children's immunization records.") }}
                <a href="{{ route('register') }}" class="font-semibold underline underline-offset-2 hover:text-[#0b2f61]">{{ __('Register here') }}</a>
            </p>
        </div>
    @endif
</x-guest-layout>
