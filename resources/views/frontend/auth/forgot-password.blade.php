@extends('frontend.layout')

@php
    $messages = $messages ?? trans('frontend');
    $title = $title ?? __('admin_auth.forgotPassword.title');
@endphp

@section('title'){{ $title }}@endsection

@section('breadcrumbs')
    @include('frontend.components.breadcrumbs', ['title' => $title])
@endsection

@section('content')
    <div class="mx-auto max-w-md">
        <div class="border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-center font-serif text-2xl uppercase tracking-wider text-ink">{{ $title }}</h1>
            <p class="mt-2 text-center text-sm leading-6 text-slate-600">{{ __('admin_auth.forgotPassword.subtitle') }}</p>

            <form method="POST" action="{{ home_url('forgot-password') }}" class="mt-6 space-y-5" novalidate>
                @csrf

                <div>
                    <label for="forgot-email" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('admin_auth.forgotPassword.emailLabel') }}</label>
                    <input
                        id="forgot-email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="{{ __('admin_auth.forgotPassword.emailPlaceholder') }}"
                        autocomplete="email"
                        required
                        class="field @error('email') border-accent @enderror"
                        @error('email') aria-invalid="true" aria-describedby="forgot-email-error" @enderror
                    >
                    @error('email')
                        <p id="forgot-email-error" class="mt-1.5 text-xs font-medium text-accent" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-primary w-full">{{ __('admin_auth.forgotPassword.submit') }}</button>
            </form>

            <div class="pt-5 text-center">
                <a href="{{ home_url('login') }}" class="inline-flex min-h-6 items-center gap-2 text-sm font-semibold text-brand hover:underline">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    {{ __('admin_auth.forgotPassword.backToLogin') }}
                </a>
            </div>
        </div>
    </div>
@endsection
