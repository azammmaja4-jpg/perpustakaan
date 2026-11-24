@props(['label', 'value', 'icon' => 'book-open', 'hint' => null, 'accent' => 'text-rose', 'href' => null])

@php
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'stat-card block']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-muted">{{ $label }}</p>
            <p class="mt-2.5 font-display text-[26px] font-semibold leading-none tracking-tight text-cream">{{ $value }}</p>
            @if ($hint)
                <p class="mt-2 truncate text-[11px] text-muted/70">{{ $hint }}</p>
            @endif
        </div>
        <div class="stat-icon {{ $accent }}">
            <x-icon :name="$icon" class="h-5 w-5" />
        </div>
    </div>
</{{ $tag }}>
