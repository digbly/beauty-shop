@php
    $siteName = $siteName ?? app(\App\Support\BrandData::class)->name();
    $siteLogo = $siteLogo ?? null;
    $messages = $messages ?? trans('frontend');
    $navMenu = $navMenu ?? [];
    $footerSupportNav = $footerSupportNav ?? [];
    $footerPolicyNav = $footerPolicyNav ?? [];
    $cart = $cart ?? ['count' => 0, 'items' => []];
    $flash = $flash ?? [];
    // Sidebar widgets belong to content pages, not the shopping journey or auth screens.
    $showSidebar = ! empty($sidebarWidgets)
        && ! request()->routeIs('*cart.*', '*checkout.*', '*orders.*', '*products.*', '*collections.*', '*login*', '*register*', '*password*')
        && ! (request()->routeIs('home', '*.home') && (string) theme_setting('home_widgets') === '0');
    $flashStyles = [
        'success' => 'border-brand bg-white text-brand',
        'error' => 'border-accent bg-white text-accent',
        'warning' => 'border-amber-600 bg-white text-amber-800',
    ];
    $metaText = trim(strip_tags((string) ($metaDescription ?? '')));
    if ($metaText === '') {
        $metaText = trim(strip_tags((string) setting('description', '')));
    }
    if ($metaText === '') {
        $metaText = (string) ($messages['meta_description_default'] ?? $siteName);
    }
    $metaText = \Illuminate\Support\Str::limit(trim((string) preg_replace('/\s+/u', ' ', $metaText)), 160);
    $canonicalUrl = $canonical ?? request()->url();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@hasSection('title')@yield('title') · {{ $siteName }}@else{{ $siteName }}@endif</title>
        <meta name="description" content="{{ $metaText }}">
        <link rel="canonical" href="{{ $canonicalUrl }}">
        <link rel="icon" href="{{ asset('images/beauty-shop/logo.svg') }}" type="image/svg+xml">

        {{-- Pages, including 404, must still render before the assets are built. --}}
        @if (is_file(public_path('hot')) || is_file(public_path('build/manifest.json')))
            @vite(['resources/js/frontend.js'])
        @endif

        @stack('head')
    </head>
    <body class="bg-paper font-sans text-slate-800 antialiased">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-[70] focus:bg-white focus:px-4 focus:py-2">{{ $messages['skip_to_content'] ?? 'Skip to content' }}</a>

        <div class="flex min-h-screen flex-col">
            @include('frontend.components.header')

            @if (! empty($flash['success']) || ! empty($flash['error']) || ! empty($flash['warning']))
                <div class="container-page pt-4" aria-live="polite">
                    @foreach ($flashStyles as $flashType => $flashClass)
                        @if (! empty($flash[$flashType]))
                            <div role="{{ $flashType === 'success' ? 'status' : 'alert' }}" class="mb-2 border-l-4 px-4 py-3 text-sm font-medium {{ $flashClass }}">
                                {{ $flash[$flashType] }}
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif

            <main id="main-content" class="min-w-0 flex-1">
                @yield('breadcrumbs')

                @hasSection('full')
                    @yield('full')
                @else
                    <div class="container-page py-10">
                        @yield('content')
                    </div>
                @endif

                @if ($showSidebar)
                    <div class="container-page border-t border-slate-200 py-10">
                        @include('frontend.components.sidebar', ['widgets' => $sidebarWidgets])
                    </div>
                @endif
            </main>

            @include('frontend.components.footer')
            @include('frontend.components.cart-drawer')
            @if ((string) theme_setting('quick_view') !== '0')
                @include('frontend.components.quick-view')
            @endif
            @if ((string) theme_setting('floating_cart') !== '0' && ! request()->routeIs('*cart.*', '*checkout.*', '*orders.*'))
                <div x-data class="fixed bottom-6 right-6 z-30 hidden lg:block">
                    <button type="button" @click="$dispatch('open-cart')" class="relative flex h-11 w-14 items-center justify-center bg-brand text-white shadow-lg hover:bg-brand-dark" aria-label="{{ $messages['cart_title'] }} ({{ (int) $cart['count'] }})">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 9h14l-1.500 10a2 2 0 0 1-2 1.700h-7a2 2 0 0 1-2-1.700L5 9Zm3 0 3-6m5 6-3-6M3 9h18" /></svg>
                        <span class="absolute right-1 top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-accent px-1 text-[10px] font-bold">{{ (int) $cart['count'] }}</span>
                    </button>
                </div>
            @endif
        </div>

        @stack('scripts')
    </body>
</html>
