@php
    $messages = $messages ?? trans('frontend');
    $siteName = $siteName ?? app(\App\Support\BrandData::class)->name();
    $paymentNames = $paymentNames ?? [];
    $hotline = (string) theme_setting('hotline');
    $email = (string) theme_setting('email');
    $text = fn (string $key): string => \App\Support\StoreContent::text($key);
    $contactForm = (string) theme_setting('contact_form') !== '0' && $email !== '';
    $socials = array_filter([
        'Facebook' => [(string) theme_setting('social_facebook'), 'f'],
        'Instagram' => [(string) theme_setting('social_instagram'), 'ig'],
        'YouTube' => [(string) theme_setting('social_youtube'), 'yt'],
    ], fn (array $social) => $social[0] !== '');
    $links = array_merge($footerSupportNav ?? [], $footerPolicyNav ?? []);
    $icon = 'mt-1 h-4 w-4 shrink-0 text-amber-accent';
    $contactErrors = $errors->getBag('contact');
@endphp
<footer id="contact" class="bg-sand text-sm text-slate-700">
    <div class="container-page grid gap-10 py-10 md:grid-cols-2">
        <div>
            <p class="font-serif text-3xl italic text-ink">{{ $siteName }}</p>
            <address class="mt-5 space-y-4 not-italic">
                <p class="flex gap-3">
                    <svg class="{{ $icon }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5 7 13 7 13s7-8 7-13a7 7 0 0 0-7-7Zm0 9.500A2.500 2.500 0 1 1 12 6.500a2.500 2.500 0 0 1 0 5Z" /></svg>
                    {{ $text('address') }}
                </p>
                @if ($hotline !== '')
                    <p class="flex gap-3">
                        <svg class="{{ $icon }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6.600 10.800a15 15 0 0 0 6.600 6.600l2.200-2.200 5.600 1.400V21A18 18 0 0 1 3 3h4.400l1.400 5.600-2.200 2.200Z" /></svg>
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $hotline) }}" class="inline-flex min-h-6 items-center hover:text-brand">{{ $hotline }}</a>
                    </p>
                @endif
                @if ($email !== '')
                    <p class="flex gap-3">
                        <svg class="{{ $icon }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M2 5h20v14H2V5Zm10 7.500L20 7H4l8 5.500Z" /></svg>
                        <a href="mailto:{{ $email }}" class="inline-flex min-h-6 items-center font-bold text-brand">{{ $email }}</a>
                    </p>
                @endif
            </address>
            @if ($links !== [])
                <ul class="mt-6 flex flex-wrap gap-x-5 gap-y-2">
                    @foreach ($links as $item)
                        <li>@include('frontend.components.nav-link', ['item' => $item, 'class' => 'inline-flex min-h-6 items-center hover:text-brand'])</li>
                    @endforeach
                </ul>
            @endif
            @if ($socials !== [])
                <ul class="mt-5 flex gap-3" aria-label="{{ $messages['follow_us'] }}">
                    @foreach ($socials as $label => [$url, $short])
                        <li><a href="{{ $url }}" target="_blank" rel="noreferrer" aria-label="{{ $label }}" class="flex h-9 w-9 items-center justify-center rounded-full bg-brand font-bold text-white hover:bg-brand-dark">{{ $short }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if ($contactForm)
            <form action="{{ home_url('contact') }}" method="post" class="grid gap-4 sm:grid-cols-2" aria-label="{{ $messages['contact_title'] }}">
                @csrf
                <h2 class="sr-only">{{ $messages['contact_title'] }}</h2>
                @if ($contactErrors->any())
                    <ul class="text-accent sm:col-span-2" role="alert">
                        @foreach ($contactErrors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
                <label class="block"><span class="sr-only">{{ $messages['name'] }}</span><input type="text" name="contact_name" value="{{ old('contact_name') }}" placeholder="{{ $messages['name'] }}" required maxlength="100" autocomplete="name" class="field"></label>
                <label class="block"><span class="sr-only">{{ $messages['email'] }}</span><input type="email" name="contact_email" value="{{ old('contact_email') }}" placeholder="{{ $messages['email'] }}" required maxlength="180" autocomplete="email" class="field"></label>
                <label class="block sm:col-span-2"><span class="sr-only">{{ $messages['message'] }}</span><textarea name="contact_message" rows="3" placeholder="{{ $messages['message'] }}" required maxlength="2000" class="field !rounded-3xl">{{ old('contact_message') }}</textarea></label>
                <input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" class="hidden">
                <button type="submit" class="btn-primary justify-self-end sm:col-span-2">{{ $text('contact_button') }}</button>
            </form>
        @endif
    </div>

    <div class="border-t border-slate-200 bg-white text-slate-600">
        <div class="container-page flex flex-col gap-2 py-4 text-xs sm:flex-row sm:justify-between">
            <p>&copy; {{ date('Y') }} {{ $siteName }}. {{ $text('footer_note') }} {{ $messages['credit'] }}.</p>
            @if ($paymentNames !== [])
                <p>{{ $messages['payment_methods'] }}: {{ implode(' · ', $paymentNames) }}</p>
            @endif
        </div>
    </div>
</footer>
