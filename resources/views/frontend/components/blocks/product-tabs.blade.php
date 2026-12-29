@php
    $data = $block['data'] ?? [];
    $title = ($data['title'] ?? null) ?: __('frontend.page_block_product_tabs');
    $tabs = $data['tabs'] ?? [];
@endphp
@if (! empty($tabs[0]['products']))
    <section class="container-page py-12" aria-label="{{ $title }}" x-data="{ tab: 'all' }">
        @include('frontend.components.title', ['title' => $title, 'subtitle' => $data['description'] ?? null])

        <div class="scrollbar-none -mx-4 mb-7 overflow-x-auto px-4">
            <div class="mx-auto flex w-max gap-2">
                @foreach ($tabs as $tab)
                    <button type="button" @click="tab = '{{ $tab['key'] }}'" :aria-pressed="(tab === '{{ $tab['key'] }}').toString()" class="whitespace-nowrap rounded-full px-5 py-2 text-sm font-bold uppercase transition-colors" :class="tab === '{{ $tab['key'] }}' ? 'bg-brand text-white' : 'text-ink hover:text-brand'">{{ $tab['name'] }}</button>
                @endforeach
            </div>
        </div>

        @foreach ($tabs as $index => $tab)
            <div x-show="tab === '{{ $tab['key'] }}'" @if ($index > 0) x-cloak @endif>
                @include('frontend.components.product-grid', ['products' => $tab['products'], 'gridClass' => 'grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 lg:grid-cols-5 lg:gap-x-8'])
                <p class="mt-10 text-center"><a href="{{ $tab['url'] }}" class="btn-outline">{{ \App\Support\StoreContent::text('view_more_label') }}</a></p>
            </div>
        @endforeach
    </section>
@endif
