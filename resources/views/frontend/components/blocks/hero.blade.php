@php
    $data = $block['data'] ?? [];
    $text = fn (string $key): string => \App\Support\StoreContent::text($key);
    $slides = [];

    foreach ([1, 2, 3] as $number) {
        $slides[] = [
            'image' => \App\Support\ThemeMedia::setting("hero_image_{$number}", \App\Support\ThemeMedia::asset("slide-{$number}.jpg")),
            'script' => $text("hero_script_{$number}"),
            'title' => ($number === 1 ? ($data['title'] ?? null) : null) ?: $text("hero_title_{$number}"),
        ];
    }

    $url = \App\Support\StoreContent::link('hero_cta_url', '/collections/all');
@endphp
<section
    class="relative overflow-hidden bg-sand"
    aria-roledescription="carousel"
    aria-label="{{ __('frontend.page_block_hero') }}"
    x-data="{ active: 0, total: {{ count($slides) }}, paused: false }"
    x-init="if (! window.matchMedia('(prefers-reduced-motion: reduce)').matches) setInterval(() => { if (! paused) active = (active + 1) % total }, 6000)"
    @mouseenter="paused = true" @mouseleave="paused = false" @focusin="paused = true" @focusout="paused = false"
>
    <div class="relative h-64 sm:h-80 lg:h-[26rem]">
        @foreach ($slides as $index => $slide)
            <div class="absolute inset-0 transition-opacity duration-700" :class="active === {{ $index }} ? 'opacity-100' : 'pointer-events-none opacity-0'" :aria-hidden="(active !== {{ $index }}).toString()" :inert="active !== {{ $index }}" @if ($index > 0) x-cloak @endif>
                <img src="{{ $slide['image'] }}" alt="" width="1920" height="640" class="h-full w-full object-cover" @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif>
                <div class="absolute inset-0 flex items-center justify-center bg-white/35 px-4 pb-6 text-center">
                    <div class="rounded-3xl bg-white/80 px-5 py-4 sm:px-10 sm:py-6">
                        <p class="font-script text-2xl leading-tight text-brand sm:text-5xl lg:text-6xl">{{ $slide['script'] }}</p>
                        <p class="mt-1 font-serif text-xs uppercase sm:mt-2 tracking-[0.14em] text-ink sm:text-xl">{{ $slide['title'] }}</p>
                        <a href="{{ $url }}" class="btn-primary mt-3 !py-1.5 sm:mt-4 sm:!py-2">{{ $text('hero_cta_label') }}</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="absolute inset-x-0 bottom-10 flex justify-center gap-1">
        @foreach ($slides as $index => $slide)
            <button type="button" @click="active = {{ $index }}" class="flex h-6 w-6 items-center justify-center rounded-full" aria-label="{{ __('frontend.slide_number', ['number' => $index + 1]) }}" :aria-current="(active === {{ $index }}).toString()">
                <span class="h-2.5 w-2.5 rounded-full border border-brand" :class="active === {{ $index }} ? 'bg-brand' : 'bg-white'" aria-hidden="true"></span>
            </button>
        @endforeach
    </div>
</section>
