@props(['book', 'class' => ''])
@php($cover = $book->coverUrl())

<div {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-xl border border-white/10 bg-gradient-to-br from-primary/60 via-surface-light to-ink '.$class]) }}>
    @if ($cover)
        <img
            src="{{ $cover }}"
            alt="Sampul {{ $book->title }}"
            loading="lazy"
            class="h-full w-full object-cover"
            onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
        >
        <div class="hidden absolute inset-0 flex-col items-center justify-center gap-2 p-3 text-center">
            <x-icon name="book-open" class="h-8 w-8 text-rose/60" />
            <span class="line-clamp-3 text-[11px] font-medium text-muted">{{ $book->title }}</span>
        </div>
    @else
        <div class="absolute inset-0 flex flex-col items-center justify-center gap-2 p-3 text-center">
            <x-icon name="book-open" class="h-8 w-8 text-rose/60" />
            <span class="line-clamp-3 text-[11px] font-medium text-muted">{{ $book->title }}</span>
        </div>
    @endif
</div>
