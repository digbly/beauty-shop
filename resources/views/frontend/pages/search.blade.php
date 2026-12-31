@extends('frontend.layout')

@php
    $search = trim((string) ($search ?? ''));
    $productItems = $products['data'] ?? [];
    $postItems = $posts['data'] ?? [];
    $heading = $search !== '' ? __('frontend.search_results', ['query' => $search]) : __('frontend.search_products');
@endphp

@section('title'){{ __('frontend.search') }}@endsection

@section('breadcrumbs')
    @include('frontend.components.breadcrumbs', ['title' => __('frontend.search')])
@endsection

@section('content')
    @include('frontend.components.page-header', ['title' => $heading])

    <form action="{{ home_url('search') }}" method="GET" role="search" class="mx-auto -mt-4 mb-12 flex max-w-xl gap-2">
        <label for="search-q" class="sr-only">{{ __('frontend.search') }}</label>
        <input id="search-q" type="search" name="q" value="{{ $search }}" placeholder="{{ __('frontend.search_placeholder') }}" class="min-w-0 flex-1 border border-slate-300 bg-white px-4 py-3 text-sm focus:border-ink focus:outline-none">
        <button type="submit" class="btn-primary">{{ __('frontend.search') }}</button>
    </form>

    @if ($productItems !== [])
        <section class="mb-16">
            @include('frontend.components.section-heading', ['title' => __('frontend.products'), 'subtitle' => trans_choice('frontend.products_found', (int) $products['total'], ['count' => $products['total']])])
            @include('frontend.components.product-grid', ['products' => $productItems])
            @include('frontend.components.pagination', ['paginator' => $products])
        </section>
    @endif

    @if ($postItems !== [])
        <section>
            @include('frontend.components.section-heading', ['title' => __('frontend.latest_posts')])
            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($postItems as $post)
                    @include('frontend.components.post-card', ['post' => $post])
                @endforeach
            </div>
            @include('frontend.components.pagination', ['paginator' => $posts])
        </section>
    @endif

    @if ($productItems === [] && $postItems === [])
        @php
            $categories = $categories ?? [];
            $locale = app()->getLocale();
        @endphp
        <section class="mx-auto max-w-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <p class="text-base font-medium text-slate-700" role="status">{{ $search !== '' ? __('frontend.no_results') : __('frontend.search_products') }}</p>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a href="{{ home_url('collections/all', $locale) }}" class="btn-primary">{{ __('frontend.browse_all_products') }}</a>
                @if ($search !== '')
                    <a href="{{ home_url('search', $locale) }}" class="btn-outline">{{ __('frontend.clear_search') }}</a>
                @endif
            </div>
            @if (! empty($categories))
                <div class="mt-8 border-t border-slate-100 pt-6 text-left">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('frontend.popular_categories') }}</p>
                    <ul class="mt-3 flex flex-wrap gap-2">
                        @foreach ($categories as $category)
                            <li>
                                <a href="{{ $category['url'] }}" class="inline-flex min-h-6 items-center border border-slate-200 px-3 py-1.5 text-sm text-slate-700 transition-colors hover:border-brand hover:text-brand">{{ $category['name'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    @endif
@endsection
