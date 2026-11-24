<div id="confirm-modal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="confirm-title">
    <div class="modal-panel">
        <div class="mb-4 flex h-11 w-11 items-center justify-center rounded-xl border border-danger/25 bg-danger/10 text-danger">
            <x-icon name="alert-triangle" class="h-5 w-5" />
        </div>
        <h3 id="confirm-title" class="font-display text-xl font-semibold text-cream" data-confirm-title>Konfirmasi tindakan</h3>
        <p class="mt-2 text-sm leading-relaxed text-muted" data-confirm-text>Apakah Anda yakin ingin melanjutkan?</p>
        <div class="mt-6 flex justify-end gap-2">
            <button type="button" class="btn-ghost" data-confirm-cancel>Batal</button>
            <button type="button" class="btn-danger" data-confirm-accept>Ya, lanjutkan</button>
        </div>
    </div>
</div>
