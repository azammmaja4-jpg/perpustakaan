@php
    $toasts = collect([
        'success' => ['class' => 'toast-success', 'icon' => 'circle-check'],
        'error' => ['class' => 'toast-error', 'icon' => 'alert-triangle'],
        'info' => ['class' => 'toast-info', 'icon' => 'info'],
    ])->filter(fn ($config, $key) => session()->has($key));
@endphp

@if ($toasts->isNotEmpty())
    <div class="pointer-events-none fixed right-4 top-4 z-[80] flex w-[min(92vw,390px)] flex-col gap-2">
        @foreach ($toasts as $key => $config)
            <div class="toast {{ $config['class'] }}" data-toast data-dismiss-after="6000" role="status">
                <x-icon :name="$config['icon']" class="mt-0.5 h-4 w-4 shrink-0" />
                <p class="flex-1 leading-relaxed">{{ session($key) }}</p>
                <button type="button" class="shrink-0 rounded p-1 opacity-70 transition hover:opacity-100" data-toast-close aria-label="Tutup notifikasi">
                    <x-icon name="x" class="h-3.5 w-3.5" />
                </button>
            </div>
        @endforeach
    </div>
@endif
