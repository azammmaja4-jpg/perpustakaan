<div id="barcode-modal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="barcode-title" data-target-input="q">
    <div class="modal-panel max-w-md">
        <div class="mb-4 flex items-center gap-2">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-accent/20 bg-primary/30 text-rose">
                <x-icon name="scan-line" class="h-5 w-5" />
            </div>
            <h3 id="barcode-title" class="font-display text-lg font-semibold text-cream">Pindai Barcode ISBN</h3>
        </div>

        <p class="mb-4 text-sm leading-relaxed text-muted">
            Arahkan kamera ke barcode ISBN pada sampul belakang buku. Hasil pemindaian akan diisi ke pencarian katalog. Jika kamera tidak tersedia, masukkan angka ISBN secara manual.
        </p>

        <div class="relative group">
            <video id="barcode-video" class="w-full h-64 object-cover rounded-xl border border-white/10 bg-black"></video>
            <div class="absolute inset-0 rounded-xl border border-transparent group-hover:border-accent/40 pointer-events-none"></div>
        </div>

        <div class="mt-4 flex items-center gap-2">
            <button type="button" id="barcode-start" data-barcode-start class="btn-primary flex-1">
                <x-icon name="play" class="h-4 w-4" /> Mulai Pemindaian
            </button>
            <button type="button" id="barcode-stop" data-barcode-stop class="btn-ghost hidden">
                <x-icon name="x" class="h-4 w-4" /> Berhenti
            </button>
        </div>

        <p id="barcode-status" data-barcode-status class="mt-2 text-xs text-muted text-center"></p>

        <div class="mt-5 border-t border-white/10 pt-4">
            <form id="barcode-form" data-barcode-form class="grid gap-3" novalidate>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted/60" />
                    <input id="barcode-input" data-barcode-input type="search" placeholder="Masukkan angka ISBN..." class="input pl-10">
                </div>
                <button type="submit" class="btn-primary w-full">
                    <x-icon name="arrow-right" class="h-4 w-4" /> Gunakan Nomor Ini
                </button>
            </form>
        </div>
    </div>
</div>
