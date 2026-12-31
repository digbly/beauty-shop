@extends('frontend.layout')

@php
    $messages = $messages ?? trans('frontend');
    $title = $title ?? __('frontend.register');
@endphp

@section('title'){{ $title }}@endsection

@section('breadcrumbs')
    @include('frontend.components.breadcrumbs', ['title' => $title])
@endsection

@section('content')
    <div class="mx-auto max-w-md">
        <div class="border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-center font-serif text-2xl uppercase tracking-wider text-ink">{{ $title }}</h1>
            <p class="mt-2 text-center text-sm leading-6 text-slate-600">{{ __('frontend.auth_register_subtitle') }}</p>

            <form method="POST" action="{{ home_url('register') }}" class="mt-6 space-y-5" x-data="{ showPassword: false }" novalidate>
                @csrf

                <div>
                    <label for="register-name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('admin_auth.register.nameLabel') }}</label>
                    <input
                        id="register-name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        placeholder="{{ __('admin_auth.register.namePlaceholder') }}"
                        autocomplete="name"
                        required
                        class="field @error('name') border-accent @enderror"
                        @error('name') aria-invalid="true" aria-describedby="register-name-error" @enderror
                    >
                    @error('name')
                        <p id="register-name-error" class="mt-1.5 text-xs font-medium text-accent" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="register-email" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('admin_auth.register.emailLabel') }}</label>
                    <input
                        id="register-email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="{{ __('admin_auth.register.emailPlaceholder') }}"
                        autocomplete="email"
                        required
                        class="field @error('email') border-accent @enderror"
                        @error('email') aria-invalid="true" aria-describedby="register-email-error" @enderror
                    >
                    @error('email')
                        <p id="register-email-error" class="mt-1.5 text-xs font-medium text-accent" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="register-password" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('admin_auth.register.passwordLabel') }}</label>
                    <div class="relative">
                        <input
                            id="register-password"
                            name="password"
                            type="password"
                            autocomplete="new-password"
                            required
                            minlength="8"
                            class="field pr-12 @error('password') border-accent @enderror"
                            x-bind:type="showPassword ? 'text' : 'password'"
                            aria-describedby="register-password-hint"
                            @error('password') aria-invalid="true" @enderror
                        >
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            :aria-label="showPassword ? '{{ __('frontend.hide_password') }}' : '{{ __('frontend.show_password') }}'"
                            :aria-pressed="showPassword.toString()"
                            class="absolute right-1.5 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full text-slate-600 transition-colors hover:bg-sand hover:text-brand"
                        >
                            <span x-show="!showPassword" aria-hidden="true">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            </span>
                            <span x-show="showPassword" x-cloak aria-hidden="true">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m2 2 20 20"/><path d="M6.7 6.7C4 8.4 2 12 2 12s4 7 10 7c2.1 0 4-.6 5.5-1.6M9.9 5.2C10.6 5.1 11.3 5 12 5c6 0 10 7 10 7s-1 1.8-2.7 3.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                            </span>
                        </button>
                    </div>
                    <p id="register-password-hint" class="mt-1.5 text-xs text-slate-600">{{ __('admin_auth.register.passwordPlaceholder') }}</p>
                    @error('password')
                        <p class="mt-1.5 text-xs font-medium text-accent" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="register-password-confirmation" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('admin_auth.register.confirmPasswordLabel') }}</label>
                    <input
                        id="register-password-confirmation"
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        required
                        class="field @error('password_confirmation') border-accent @enderror"
                        x-bind:type="showPassword ? 'text' : 'password'"
                        @error('password_confirmation') aria-invalid="true" aria-describedby="register-password-confirmation-error" @enderror
                    >
                    @error('password_confirmation')
                        <p id="register-password-confirmation-error" class="mt-1.5 text-xs font-medium text-accent" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-primary w-full">{{ __('frontend.register') }}</button>
            </form>

            <p class="pt-5 text-center text-sm text-slate-600">
                {{ __('admin_auth.register.hasAccount') }}
                <a href="{{ home_url('login') }}" class="inline-flex min-h-6 items-center font-semibold text-brand hover:underline">{{ __('admin_auth.register.signIn') }}</a>
            </p>
        </div>
    </div>
@endsection
