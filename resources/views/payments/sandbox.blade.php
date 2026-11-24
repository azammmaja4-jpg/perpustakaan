@extends('layouts.app')

@section('title', 'Pembayaran Online')

@section('content')
    <x-page-header title="Pembayaran Online" subtitle="Halaman simulasi gateway pembayaran untuk menyelesaikan denda.">
        <x-slot:breadcrumb>
            <a href="{{ route('fines.index') }}" class="breadcrumb-link">Denda</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <a href="{{ route('fines.show', $payment->fine) }}" class="breadcrumb-link">#{{ $payment->fine_id }}</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Pembayaran</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <span class="badge badge-warning">Mode Sandbox</span>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
        <section class="app-card overflow-hidden">
            <div class="border-b border-white/10 bg-gradient-to-br from-primary/40 via-secondary/25 to-transparent px-6 py-8">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl border border-accent/30 bg-primary/50 text-rose">
                        <x-icon name="credit-card" class="h-5 w-5" />
                    </div>
                    <div>
                        <p class="font-display text-lg font-semibold text-cream">AzamPay Sandbox</p>
                        <p class="text-[11px] text-muted">Simulasi gateway tanpa transaksi uang nyata</p>
                    </div>
                </div>

                <p class="mt-6 text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">Total tagihan</p>
                <p class="mt-1 font-display text-4xl font-semibold tracking-tight text-cream"><x-money :value="$payment->amount" /></p>
                <p class="mt-2 font-mono text-[11px] text-muted">{{ $payment->reference }}</p>
            </div>

            <div class="p-6">
                <div class="rounded-xl border border-warning/20 bg-warning/5 p-4 text-xs leading-relaxed text-warning">
                    <div class="flex items-start gap-2">
                        <x-icon name="info" class="mt-0.5 h-4 w-4 shrink-0" />
                        <p>Ini adalah gateway <strong>sandbox</strong> untuk demonstrasi alur otomatis. Tidak ada kartu atau uang yang diproses. Pada produksi, ganti driver dengan penyedia pembayaran resmi menggunakan endpoint webhook bertanda tangan HMAC.</p>
                    </div>
                </div>

                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-wider text-muted">Denda</p>
                        <p class="mt-1 text-sm font-semibold text-cream">#{{ $payment->fine_id }} · {{ $payment->fine->typeLabel() }}</p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-wider text-muted">Status</p>
                        <p class="mt-1"><span class="badge {{ $payment->statusClass() }}">{{ $payment->statusLabel() }}</span></p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-wider text-muted">Metode</p>
                        <p class="mt-1 text-sm text-cream">{{ $payment->methodLabel() }}</p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-wider text-muted">Dibuat</p>
                        <p class="mt-1 text-sm text-cream">{{ $payment->created_at->format('d M Y H:i') }}</p>
                    </div>
                </div>

                <div class="mt-6 space-y-2 border-t border-white/5 pt-5">
                    <form method="POST" action="{{ route('payments.complete', $payment) }}" data-confirm="Simulasikan pembayaran berhasil? Denda akan langsung ditandai lunas." data-confirm-title="Konfirmasi pembayaran">
                        @csrf
                        <input type="hidden" name="result" value="success">
                        <button type="submit" class="btn-primary w-full">
                            <x-icon name="shield-check" class="h-4 w-4" /> Simulasikan Pembayaran Berhasil
                        </button>
                    </form>

                    <form method="POST" action="{{ route('payments.complete', $payment) }}">
                        @csrf
                        <input type="hidden" name="result" value="failure">
                        <button type="submit" class="btn-ghost w-full">
                            <x-icon name="x" class="h-4 w-4" /> Simulasikan Pembayaran Gagal
                        </button>
                    </form>
                </div>
            </div>
        </section>

        <aside class="space-y-4">
            <section class="app-card p-5">
                <h2 class="font-display text-base font-semibold text-cream">Ringkasan Tagihan</h2>
                <dl class="mt-4 space-y-3 text-xs">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Nominal</dt>
                        <dd class="font-semibold text-cream"><x-money :value="$payment->amount" /></dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Referensi</dt>
                        <dd class="font-mono text-[10px] text-cream">{{ $payment->reference }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Gateway</dt>
                        <dd class="text-cream">AzamPay Sandbox</dd>
                    </div>
                </dl>

                <a href="{{ route('fines.show', $payment->fine) }}" class="btn-ghost btn-sm mt-4 w-full">
                    <x-icon name="arrow-left" class="h-3.5 w-3.5" /> Kembali ke Denda
                </a>
            </section>

            <section class="app-card p-5">
                <h2 class="font-display text-base font-semibold text-cream">Alur Otomatis</h2>
                <ol class="mt-3 space-y-3 text-[11px] leading-relaxed text-muted">
                    <li class="flex gap-2"><span class="text-rose">1.</span> Sistem membuat referensi pembayaran unik.</li>
                    <li class="flex gap-2"><span class="text-rose">2.</span> Gateway mengirim konfirmasi bertanda tangan HMAC.</li>
                    <li class="flex gap-2"><span class="text-rose">3.</span> Denda otomatis menjadi lunas tanpa verifikasi manual.</li>
                </ol>
            </section>
        </aside>
    </div>
@endsection
