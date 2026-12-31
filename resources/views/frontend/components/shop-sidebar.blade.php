@php
    $heading = 'font-serif text-base uppercase tracking-wider text-ink';
    $rule = 'mt-2 block h-0.5 w-6 bg-brand';
@endphp
<aside class="space-y-10" aria-label="{{ __('frontend.categories') }}">
    <nav aria-label="{{ __('frontend.categories') }}">
        <h2 class="{{ $heading }}">{{ __('frontend.categories') }}</h2>
        <span class="{{ $rule }}" aria-hidden="true"></span>
        <ul class="mt-4 space-y-2.5 text-sm">
            @foreach ($sidebarRooms ?? [] as $category)
                <li><a href="{{ $category['url'] }}" class="flex min-h-6 items-center gap-3 py-0.5 hover:text-brand"><span aria-hidden="true">&rsaquo;</span>{{ $category['name'] }}</a></li>
            @endforeach
            <li><a href="{{ home_url('collections/all') }}" class="flex min-h-6 items-center gap-3 py-0.5 hover:text-brand"><span aria-hidden="true">&rsaquo;</span>{{ __('frontend.all_products') }}</a></li>
        </ul>
    </nav>

    @if (! empty($latestProducts))
        <section>
            <h2 class="{{ $heading }}">{{ __('frontend.latest_products') }}</h2>
            <span class="{{ $rule }}" aria-hidden="true"></span>
            <ul class="mt-4 space-y-4">
                @foreach ($latestProducts as $item)
                    <li>
                        <a href="{{ $item['url'] }}" class="group flex gap-3">
                            <img src="{{ $item['image']['url'] ?? '' }}" alt="" loading="lazy" width="64" height="64" class="h-16 w-16 shrink-0 border border-slate-200 object-cover">
                            <span class="min-w-0 text-sm">
                                <span class="block text-slate-600 group-hover:text-brand">{{ $item['name'] }}</span>
                                <span class="font-bold text-brand">{{ $item['price_formatted'] }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</aside>
