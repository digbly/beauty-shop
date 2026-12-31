@php
    $messages = $messages ?? trans('frontend');
    $navMenu = $navMenu ?? [];
    $cartCount = (int) ($cart['count'] ?? 0);
    $announcement = trim((string) theme_setting('announcement'));
    $hotline = trim((string) theme_setting('hotline'));
    $navLink = 'inline-block py-7 text-sm uppercase text-ink transition-colors hover:text-brand';
    $dropLink = 'block whitespace-nowrap py-2 text-sm text-slate-700 hover:text-brand';
    $mobileLink = 'block border-b border-slate-200 py-3 text-sm uppercase text-ink';
    $basket = 'M5 9h14l-1.500 10a2 2 0 0 1-2 1.700h-7a2 2 0 0 1-2-1.700L5 9Zm3 0 3-6m5 6-3-6M3 9h18';
@endphp
<div x-data="{ menu: false, search: false }" @keydown.escape.window="menu = false; search = false" class="contents">
    @if ($announcement !== '')
        <p class="bg-brand px-4 py-1.5 text-center text-xs text-white">{{ $announcement }}</p>
    @endif

    <header class="sticky top-0 z-40 bg-white shadow-[0_2px_6px_rgba(0,0,0,0.08)]">
        <div class="container-page flex min-h-[4.5rem] items-center justify-between gap-3 lg:min-h-[5rem]">
            <button type="button" class="flex h-10 w-10 items-center justify-center lg:hidden" @click="menu = ! menu" :aria-expanded="menu.toString()" aria-controls="mobile-menu" aria-label="{{ $messages['toggle_menu'] }}">
                <svg class="h-6 w-6 text-brand" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.500" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" /></svg>
            </button>

            <a href="{{ home_url() }}" class="flex min-w-0 items-center gap-2">
                @if ($siteLogo)
                    <img src="{{ $siteLogo }}" alt="{{ $siteName }}" class="h-10 w-auto">
                @else
                    <img src="{{ asset('images/beauty-shop/logo.svg') }}" alt="" width="36" height="36" class="h-9 w-9">
                    <span class="truncate font-serif text-2xl italic text-ink sm:text-3xl">{{ $siteName }}</span>
                @endif
            </a>

            <div class="flex items-center gap-3 lg:gap-7">
                <nav class="hidden items-center gap-10 lg:flex" aria-label="{{ $messages['nav_primary'] }}">
                    @foreach ($navMenu as $item)
                        @if (! empty($item['children']))
                            @php $dropdownId = 'primary-nav-submenu-'.$loop->index; @endphp
                            <div class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" @focusin="open = true" @focusout="if (! $el.contains($event.relatedTarget)) open = false" @keydown.escape="open = false">
                                @include('frontend.components.nav-link', [
                                    'item' => $item,
                                    'class' => $navLink,
                                    'linkAttrs' => [
                                        'aria-haspopup' => 'true',
                                        'aria-controls' => $dropdownId,
                                        'aria-expanded' => 'false',
                                        ':aria-expanded' => 'open.toString()',
                                    ],
                                ])
                                <span class="text-[10px]" aria-hidden="true">&#9662;</span>
                                <div id="{{ $dropdownId }}" x-show="open" x-cloak class="absolute left-0 top-full z-50 min-w-56 border-t-2 border-brand bg-white px-5 py-3 shadow-xl">
                                    @include('frontend.components.nav-dropdown-items', ['items' => $item['children'], 'class' => $dropLink])
                                </div>
                            </div>
                        @else
                            @include('frontend.components.nav-link', ['item' => $item, 'class' => $navLink])
                        @endif
                    @endforeach
                </nav>

                @if ($hotline !== '')
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $hotline) }}" class="hidden min-h-6 items-center whitespace-nowrap text-sm font-bold uppercase text-brand xl:inline-flex">{{ \App\Support\StoreContent::text('hotline_label') }}: {{ $hotline }}</a>
                @endif

                <div class="hidden sm:block">@include('frontend.components.language-switcher')</div>

                <button type="button" class="flex h-10 w-10 items-center justify-center hover:text-brand" @click="search = ! search; if (search) $nextTick(() => $refs.query.focus())" :aria-expanded="search.toString()" aria-controls="header-search-panel" aria-label="{{ $messages['search'] }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.500-3.500" /></svg>
                </button>
                @if (Route::has('login'))
                    <a href="{{ home_url('login') }}" class="hidden h-10 w-10 items-center justify-center hover:text-brand sm:flex" aria-label="{{ $messages['login'] }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4" /><path d="M4 21c0-4 3.500-6 8-6s8 2 8 6" /></svg>
                    </a>
                @endif
                <button type="button" @click="$dispatch('open-cart')" class="flex min-h-10 items-center gap-2 text-sm uppercase hover:text-brand" aria-label="{{ $messages['cart_title'] }} ({{ $cartCount }})">
                    <span class="relative">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.800" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $basket }}" /></svg>
                        <span class="absolute -right-2 -top-2 flex h-4 min-w-4 items-center justify-center rounded-full bg-accent px-1 text-[10px] font-bold text-white">{{ $cartCount }}</span>
                    </span>
                    <span class="hidden xl:inline">{{ $messages['cart'] }}</span>
                </button>
            </div>
        </div>

        <div id="header-search-panel" x-show="search" x-cloak class="border-t border-slate-200">
            <form action="{{ home_url('search') }}" method="get" role="search" class="container-page flex gap-2 py-3">
                <label for="header-search" class="sr-only">{{ $messages['search'] }}</label>
                <input x-ref="query" id="header-search" type="search" name="q" value="{{ request()->query('q', '') }}" placeholder="{{ $messages['search_placeholder'] }}" class="field min-w-0 flex-1">
                <button type="submit" class="btn-primary !px-6">{{ $messages['search'] }}</button>
            </form>
        </div>

        <div id="mobile-menu" x-show="menu" x-cloak class="max-h-[75vh] overflow-y-auto border-t border-slate-200 lg:hidden">
            <nav class="container-page py-2" aria-label="{{ $messages['menu'] }}" @click="if ($event.target.closest('a')) menu = false">
                @forelse ($navMenu as $item)
                    @include('frontend.components.nav-link', ['item' => $item, 'class' => $mobileLink])
                    @if (! empty($item['children']))
                        <div class="pl-4">
                            @include('frontend.components.nav-dropdown-items', ['items' => $item['children'], 'class' => $mobileLink])
                        </div>
                    @endif
                @empty
                    <p class="py-3 text-sm">{{ $messages['no_menu_items'] }}</p>
                @endforelse
                @if (Route::has('login'))
                    <a href="{{ home_url('login') }}" class="flex items-center gap-2 border-b border-slate-200 py-3 text-sm font-semibold uppercase text-brand">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4" /><path d="M4 21c0-4 3.500-6 8-6s8 2 8 6" /></svg>
                        {{ $messages['login'] }}
                    </a>
                @endif
                @if ($hotline !== '')
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $hotline) }}" class="block py-3 text-sm font-bold text-brand">{{ \App\Support\StoreContent::text('hotline_label') }}: {{ $hotline }}</a>
                @endif
                <div class="pb-3">@include('frontend.components.language-switcher')</div>
            </nav>
        </div>
    </header>
</div>
