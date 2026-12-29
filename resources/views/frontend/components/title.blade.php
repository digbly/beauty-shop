{{-- Centred serif heading with a small botanical flourish underneath. --}}
<div class="mb-9 text-center">
    <{{ $tag ?? 'h2' }} class="font-serif text-2xl uppercase tracking-wider text-ink sm:text-[1.7rem]">{{ $title }}</{{ $tag ?? 'h2' }}>
    <svg class="mx-auto mt-3 h-5 w-24 text-brand" viewBox="0 0 96 20" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true">
        <path d="M4 6c16 0 30 3 44 11C62 9 76 6 92 6" />
        <path d="M22 8c2-4 6-5 10-4-2 4-6 5-10 4Zm14 4c2-4 6-5 9-3-2 3-5 4-9 3Zm38-4c-2-4-6-5-10-4 2 4 6 5 10 4Zm-14 4c-2-4-6-5-9-3 2 3 5 4 9 3Z" />
    </svg>
    @if (! empty($subtitle))
        <p class="mx-auto mt-3 max-w-2xl text-sm leading-6 text-slate-500">{{ $subtitle }}</p>
    @endif
</div>
