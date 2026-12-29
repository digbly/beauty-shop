@php
    $data = $block['data'] ?? [];
    $title = ($data['title'] ?? null) ?: __('frontend.hot_products');
@endphp
@if (! empty($data['products']))
    <section class="container-page pb-4 pt-14" aria-label="{{ $title }}">
        @include('frontend.components.title', ['title' => $title, 'subtitle' => $data['description'] ?? null])
        @include('frontend.components.carousel', ['items' => $data['products'], 'partial' => 'frontend.components.product-card', 'key' => 'product'])
    </section>
@endif
