@php
    $messages = $messages ?? trans('frontend');
@endphp
<div
    x-data="{ item: null, active: 0, opener: null }"
    @quick-view.window="opener = document.activeElement; item = $event.detail; active = 0; $nextTick(() => $refs.close.focus())"
    @keydown.escape.window="item = null; opener?.focus()"
>
    <template x-if="item">
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-night/60 p-4" @click.self="item = null; opener?.focus()">
            <div class="relative grid max-h-[90vh] w-full max-w-3xl gap-6 overflow-y-auto bg-white p-5 sm:grid-cols-2 sm:p-7" role="dialog" aria-modal="true" :aria-label="item.name">
                <button x-init="$el.focus()" x-ref="close" type="button" @click="item = null; opener?.focus()" class="absolute right-2 top-2 flex h-9 w-9 items-center justify-center rounded-full bg-white text-2xl leading-none shadow" aria-label="{{ $messages['close'] }}">&times;</button>
                <div>
                    <img :src="item.images[active]" :alt="item.name" class="aspect-square w-full border border-slate-200 object-cover">
                    <div class="mt-3 flex gap-2" x-show="item.images.length > 1">
                        <template x-for="(image, index) in item.images" :key="image">
                            <button type="button" @click="active = index" class="h-16 w-16 border" :class="active === index ? 'border-brand' : 'border-slate-200'" :aria-label="'{{ __('frontend.gallery_thumbnail', ['number' => '']) }}' + (index + 1)">
                                <img :src="image" alt="" class="h-full w-full object-cover">
                            </button>
                        </template>
                    </div>
                </div>
                <div class="flex flex-col">
                    <h2 class="pr-8 font-serif text-xl uppercase" x-text="item.name"></h2>
                    <p class="mt-3 flex items-baseline gap-3">
                        <span class="text-2xl font-bold text-brand" x-text="item.price"></span>
                        <s class="text-slate-400" x-show="item.compare" x-text="item.compare"></s>
                    </p>
                    <p class="mt-4 text-sm leading-6 text-slate-600" x-text="item.description"></p>
                    <form x-show="item.variant" action="{{ home_url('cart/items') }}" method="POST" class="mt-6 flex flex-wrap gap-3">
                        @csrf
                        <input type="hidden" name="variant_id" :value="item.variant">
                        <label class="sr-only" for="quick-quantity">{{ $messages['quantity'] }}</label>
                        <input id="quick-quantity" type="number" name="quantity" value="1" min="1" max="99" class="field !w-24">
                        <button type="submit" class="btn-primary">{{ $messages['add_to_cart'] }}</button>
                    </form>
                    <a x-show="! item.variant && item.inStock" :href="item.url" class="btn-primary mt-6 self-start">{{ $messages['choose_options'] }}</a>
                    <p x-show="! item.inStock" class="mt-6 font-semibold text-accent">{{ $messages['out_of_stock'] }}</p>
                    <a :href="item.url" class="link-underline mt-5 self-start">{{ $messages['view_details'] }}</a>
                </div>
            </div>
        </div>
    </template>
</div>
