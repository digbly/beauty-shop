@php
    $data = $block['data'] ?? [];
    $text = fn (string $key): string => \App\Support\StoreContent::text($key);
    $icons = [
        1 => 'M2 6h12v10H2zM14 10h4l3 3v3h-7M6 19a2 2 0 1 0 0-.01M17 19a2 2 0 1 0 0-.01',
        2 => 'M4 9V5m0 4h4M4 9c2-4 10-6 14-1M20 15v4m0-4h-4m4 0c-2 4-10 6-14 1',
        3 => 'M2 6h20v12H2zM2 10h20M6 15h4',
        4 => 'M4 14v-2a8 8 0 0 1 16 0v2M4 14h3v5H4zM20 14h-3v5h3zM18 19c0 2-3 2-5 2',
    ];
@endphp
<section class="container-page relative z-10 -mt-9" aria-label="{{ ($data['title'] ?? null) ?: __('frontend.page_block_policies') }}">
    <ul class="grid grid-cols-2 gap-y-5 border border-slate-200 bg-white px-3 py-4 shadow-sm lg:grid-cols-4">
        @foreach ($icons as $number => $path)
            @php($custom = \App\Support\ThemeMedia::setting("policy_icon_{$number}"))
            <li class="flex flex-col items-center gap-2 text-center sm:flex-row sm:justify-center sm:gap-3 sm:text-left">
                @if ($custom)
                    <img src="{{ $custom }}" alt="" width="40" height="40" class="h-10 w-10 object-contain">
                @else
                    <svg class="h-10 w-10 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.300" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}" /></svg>
                @endif
                <span>
                    <span class="block text-sm font-bold uppercase text-ink sm:text-base">{{ $text("policy_title_{$number}") }}</span>
                    <span class="block text-xs text-slate-500">{{ $text("policy_text_{$number}") }}</span>
                </span>
            </li>
        @endforeach
    </ul>
</section>
