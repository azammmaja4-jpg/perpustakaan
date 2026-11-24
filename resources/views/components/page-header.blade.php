@props(['title', 'subtitle' => null])

<div {{ $attributes->merge(['class' => 'mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div>
        @if (isset($breadcrumb))
            <div class="mb-2 flex flex-wrap items-center gap-1.5 text-[11px] text-muted/80">
                {{ $breadcrumb }}
            </div>
        @endif
        <h1 class="font-display text-2xl font-semibold tracking-tight text-cream sm:text-[28px]">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-muted">{{ $subtitle }}</p>
        @endif
    </div>

    @if (isset($actions))
        <div class="flex flex-wrap items-center gap-2">
            {{ $actions }}
        </div>
    @endif
</div>
