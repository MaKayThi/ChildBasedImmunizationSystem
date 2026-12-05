<x-guest-layout>
    <div class="mb-5 text-center">
        <span class="mx-auto mb-3 flex h-16 w-16 items-center justify-center rounded-full bg-[#e6f2ff] text-[#0865c5]">
            <svg class="h-9 w-9" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0 2c-4.42 0-8 2.24-8 5v2h11.1a5.9 5.9 0 0 1-.1-1 6 6 0 0 1 3.2-5.3A11.8 11.8 0 0 0 12 14Zm8-1v3h-3v2h3v3h2v-3h3v-2h-3v-3h-2Z"/>
            </svg>
        </span>
        <h1 class="text-3xl font-bold tracking-tight text-[#15345f]">{{ __('Create An Account') }}</h1>
        <p class="mt-1 text-base text-[#29476e]">{{ __("Join CBIMS to manage your child's immunization records") }}</p>
    </div>

    <form method="POST" action="{{ route('register') }}" data-recaptcha-action="register">
        @csrf
        <input type="hidden" name="recaptcha_token" value="">

        <div class="mb-3">
            <x-input-label for="name" :value="__('Full name')" :required="true" class="sr-only" />
            <div class="relative">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-[#173b71]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0 2c-4.42 0-8 2.24-8 5v2h16v-2c0-2.76-3.58-5-8-5Z"/>
                </svg>
                <x-text-input id="name" class="w-full rounded-xl border-slate-300 py-3 pl-11 pr-4 text-sm placeholder:text-slate-400 focus:border-blue-500 focus:ring-blue-500/20"
                    type="text" name="name" :value="old('name')" autocomplete="name" placeholder="{{ __('Full name') }}" />
            </div>
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div class="mb-3">
            <x-input-label for="email" :value="__('Email address')" :required="true" class="sr-only" />
            <div class="relative">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-[#173b71]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M3 5.5A1.5 1.5 0 0 1 4.5 4h15A1.5 1.5 0 0 1 21 5.5v13a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 18.5v-13Zm1.7.1 7.3 5.7 7.3-5.7H4.7Zm14.8 1.9-7.1 5.6a.7.7 0 0 1-.8 0L4.5 7.5v11h15v-11Z"/>
                </svg>
                <x-text-input id="email" class="w-full rounded-xl border-slate-300 py-3 pl-11 pr-4 text-sm placeholder:text-slate-400 focus:border-blue-500 focus:ring-blue-500/20"
                    type="email" name="email" :value="old('email')" autocomplete="username" placeholder="{{ __('Email address') }}" />
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mb-3">
            <x-input-label for="password" :value="__('Password')" :required="true" class="sr-only" />
            <div x-data="{ showPassword: false }" class="relative">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-[#173b71]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M7 3a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2a2 2 0 0 1 1 1.73v14.54A2.73 2.73 0 0 1 15.27 24H8.73A2.73 2.73 0 0 1 6 21.27V6.73A2 2 0 0 1 7 5V3Zm2 0v2h6V3H9Zm3 8a2 2 0 0 0-1 3.73V18h2v-3.27A2 2 0 0 0 12 11Z"/>
                </svg>
                <x-text-input id="password" class="w-full rounded-xl border-slate-300 py-3 pl-11 pr-12 text-sm placeholder:text-slate-400 focus:border-blue-500 focus:ring-blue-500/20"
                    x-bind:type="showPassword ? 'text' : 'password'" name="password" autocomplete="new-password" placeholder="{{ __('Password (at least 8 characters)') }}" />
                <button type="button" @click="showPassword = !showPassword" aria-label="{{ __('Toggle password visibility') }}" title="{{ __('Show or hide password') }}"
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

        <div class="mb-4">
            <x-input-label for="password_confirmation" :value="__('Confirm password')" :required="true" class="sr-only" />
            <div x-data="{ showPassword: false }" class="relative">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-[#173b71]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M7 3a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2a2 2 0 0 1 1 1.73v14.54A2.73 2.73 0 0 1 15.27 24H8.73A2.73 2.73 0 0 1 6 21.27V6.73A2 2 0 0 1 7 5V3Zm2 0v2h6V3H9Zm3 8a2 2 0 0 0-1 3.73V18h2v-3.27A2 2 0 0 0 12 11Z"/>
                </svg>
                <x-text-input id="password_confirmation" class="w-full rounded-xl border-slate-300 py-3 pl-11 pr-12 text-sm placeholder:text-slate-400 focus:border-blue-500 focus:ring-blue-500/20"
                    x-bind:type="showPassword ? 'text' : 'password'" name="password_confirmation" autocomplete="new-password" placeholder="{{ __('Confirm password') }}" />
                <button type="button" @click="showPassword = !showPassword" aria-label="{{ __('Toggle password visibility') }}" title="{{ __('Show or hide password') }}"
                    class="absolute right-3 top-1/2 -translate-y-1/2 rounded p-1 text-[#173b71] hover:text-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <svg x-show="!showPassword" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg x-show="showPassword" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m3 3 18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9"/><path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6"/>
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="mb-5">
            <label for="terms" class="flex cursor-pointer items-start gap-2 text-sm text-[#29476e]">
                <input id="terms" type="checkbox" name="terms" value="1" @checked(old('terms'))
                    class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <span>
                    {{ __('I agree to the') }}
                    <span class="font-semibold text-[#0865c5]">{{ __('Terms and Conditions') }}</span>.
                    <span class="text-rose-600" aria-hidden="true">*</span>
                </span>
            </label>
            <x-input-error :messages="$errors->get('terms')" class="mt-2" />
        </div>

        <x-primary-button class="min-h-[3.1rem] w-full rounded-xl bg-gradient-to-r from-[#0875e1] to-[#0752b6] text-base font-semibold shadow-md shadow-blue-700/20 transition hover:brightness-105">
            {{ __('Create Account') }}
        </x-primary-button>
        <x-input-error :messages="$errors->get('recaptcha_token')" class="mt-3" />
    </form>

    <p class="mt-5 border-t border-slate-100 pt-4 text-center text-sm text-slate-500">
        {{ __('Already have an account?') }}
        <a href="{{ route('login') }}" class="font-semibold text-[#0865c5] hover:text-[#064e9c]">{{ __('Sign in') }}</a>
    </p>
</x-guest-layout>
