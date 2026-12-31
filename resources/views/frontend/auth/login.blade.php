@extends('frontend.layout')

@php
    $messages = $messages ?? trans('frontend');
    $title = $title ?? __('frontend.login');
@endphp

@section('title'){{ $title }}@endsection

@section('breadcrumbs')
    @include('frontend.components.breadcrumbs', ['title' => $title])
@endsection

@section('content')
    <div class="mx-auto max-w-md">
        <div class="border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-center font-serif text-2xl uppercase tracking-wider text-ink">{{ $title }}</h1>
            <p class="mt-2 text-center text-sm leading-6 text-slate-600">{{ __('frontend.auth_login_subtitle') }}</p>

            <form method="POST" action="{{ home_url('login') }}" class="mt-6 space-y-5" x-data="{ showPassword: false }" novalidate>
                @csrf
                <input type="hidden" name="redirect" value="{{ old('redirect', $redirect ?? '') }}">

                <div>
                    <label for="login-email" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('admin_auth.login.emailLabel') }}</label>
                    <input
                        id="login-email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="{{ __('admin_auth.login.emailPlaceholder') }}"
                        autocomplete="email"
                        required
                        class="field @error('email') border-accent @enderror"
                        @error('email') aria-invalid="true" aria-describedby="login-email-error" @enderror
                    >
                    @error('email')
                        <p id="login-email-error" class="mt-1.5 text-xs font-medium text-accent" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-3">
                        <label for="login-password" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('admin_auth.login.passwordLabel') }}</label>
                        <a href="{{ home_url('forgot-password') }}" class="inline-flex min-h-6 items-center text-xs font-semibold text-brand hover:underline">{{ __('admin_auth.login.forgotPassword') }}</a>
                    </div>
                    <div class="relative">
                        <input
                            id="login-password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                            class="field pr-12 @error('password') border-accent @enderror"
                            x-bind:type="showPassword ? 'text' : 'password'"
                            @error('password') aria-invalid="true" aria-describedby="login-password-error" @enderror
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
                    @error('password')
                        <p id="login-password-error" class="mt-1.5 text-xs font-medium text-accent" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <input type="hidden" name="remember" value="0">
                    <label for="login-remember" class="inline-flex min-h-6 cursor-pointer items-center gap-2 py-1 text-sm text-slate-700">
                        <input id="login-remember" type="checkbox" name="remember" value="1" @checked((string) old('remember', '1') === '1') class="h-6 w-6 accent-brand">
                        <span>{{ __('admin_auth.login.rememberMe') }}</span>
                    </label>
                </div>

                <button type="submit" class="btn-primary w-full">{{ __('admin_auth.login.submit') }}</button>
            </form>

            <p class="pt-5 text-center text-sm text-slate-600">
                {{ __('admin_auth.login.noAccount') }}
                <a href="{{ home_url('register') }}" class="inline-flex min-h-6 items-center font-semibold text-brand hover:underline">{{ __('admin_auth.login.createAccount') }}</a>
            </p>

            @if (! empty($providers))
                <div class="mt-6 border-t border-slate-100 pt-5">
                    <p class="mb-3 text-center text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('admin_auth.login.orContinueWith') }}</p>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach ($providers as $provider)
                            @php
                                $providerParams = ['driver' => $provider['value']];

                                if (! empty($redirect)) {
                                    $providerParams['redirect'] = $redirect;
                                }
                            @endphp
                            <a href="{{ route('social.redirect', $providerParams) }}" class="inline-flex justify-center rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-sand">
                                {{ $provider['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
