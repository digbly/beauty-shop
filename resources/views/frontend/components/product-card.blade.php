@php
    $messages = $messages ?? trans('frontend');
    $product = $product ?? [];
    $imageUrl = $product['image']['url'] ?? '';
    $imageAlt = ($product['image']['alt'] ?? null) ?: ($product['name'] ?? '');
    $inStock = (bool) ($product['in_stock'] ?? false);
    $singleVariant = $inStock
        && (int) ($product['variants_count'] ?? 0) === 1
        && ! empty($product['default_variant_id'])
        && ($product['default_variant_in_stock'] ?? true);
    $productName = $product['name'] ?? '';
    $productUrl = $product['url'] ?? '#';
    $quickView = (string) theme_setting('quick_view') !== '0';
    $plus = 'absolute bottom-0 left-0 flex h-9 w-10 items-center justify-center bg-brand text-2xl leading-none text-white transition-colors hover:bg-brand-dark';
    $quick = [
        'name' => $productName,
        'url' => $productUrl,
        'images' => array_values(array_map(fn (array $image) => $image['url'], $product['gallery'] ?? [])),
        'price' => $product['price_formatted'] ?? '',
        'compare' => $product['compare_price_formatted'] ?? null,
        'description' => $product['short_description'] ?? '',
        'variant' => $singleVariant ? $product['default_variant_id'] : null,
        'inStock' => $inStock,
    ];
@endphp
<article class="group flex h-full flex-col text-center">
    <div class="relative overflow-hidden border border-slate-200 bg-white">
        <a href="{{ $productUrl }}" class="block aspect-square" aria-label="{{ $productName }}">
            @if ($imageUrl !== '')
                <img src="{{ $imageUrl }}" alt="{{ $imageAlt }}" width="600" height="600" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
            @endif
        </a>

        @if (! empty($product['on_sale']) && (int) ($product['discount_percent'] ?? 0) > 0)
            <span class="pointer-events-none absolute right-1.5 top-1.5 flex h-11 w-11 items-center justify-center rounded-full bg-accent text-xs font-semibold text-white">-{{ (int) $product['discount_percent'] }}%</span>
        @endif
        @if (! $inStock)
            <span class="pointer-events-none absolute left-2 top-2 bg-ink px-2 py-1 text-[11px] font-bold uppercase text-white">{{ $messages['out_of_stock'] }}</span>
        @endif

        @if ($singleVariant)
            <form action="{{ home_url('cart/items') }}" method="POST">
                @csrf
                <input type="hidden" name="variant_id" value="{{ $product['default_variant_id'] }}">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" aria-label="{{ $messages['add_to_cart'].' - '.$productName }}" class="{{ $plus }}">+</button>
            </form>
        @elseif ($inStock)
            <a href="{{ $productUrl }}" aria-label="{{ $messages['choose_options'].' - '.$productName }}" class="{{ $plus }}">+</a>
        @endif

        @if ($quickView)
            <button type="button" x-data @click="$dispatch('quick-view', {{ \Illuminate\Support\Js::from($quick) }})" class="absolute bottom-0 right-0 flex h-9 items-center bg-white/95 px-3 text-xs font-semibold text-ink ring-1 ring-slate-200 transition hover:text-brand md:opacity-0 md:group-hover:opacity-100 md:focus:opacity-100" aria-label="{{ $messages['quick_view'].' - '.$productName }}">
                <svg class="h-4 w-4 sm:mr-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                <span class="hidden sm:inline">{{ $messages['quick_view'] }}</span>
            </button>
        @endif
    </div>

    <h3 class="mt-3 px-1 text-sm text-slate-600"><a href="{{ $productUrl }}" class="block truncate py-0.5 hover:text-brand" title="{{ $productName }}">{{ $productName }}</a></h3>
    <p class="mt-1.5 flex flex-wrap items-baseline justify-center gap-x-2 text-sm">
        @if (! empty($product['compare_price_formatted']))
            <s class="text-slate-600">{{ $product['compare_price_formatted'] }}</s>
            <span class="text-slate-600" aria-hidden="true">/</span>
        @endif
        <span class="font-bold text-brand">{{ $product['price_formatted'] ?? '' }}</span>
    </p>
</article>
