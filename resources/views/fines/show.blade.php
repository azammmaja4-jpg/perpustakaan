@extends('layouts.app')

@section('title', 'Detail Denda')

@section('content')
    @php($user = auth()->user())
    @php($isAdmin = $user->isAdmin())
    @php($isOwner = $fine->user_id === $user->id)
    @php($pendingPayment = $fine->payments->firstWhere('status', 'pending'))

    <x-page-header title="Detail Denda" :subtitle="$fine->typeLabel()">
        <x-slot:breadcrumb>
            <a href="{{ $isAdmin ? route('admin.fines.index') : route('fines.index') }}" class="breadcrumb-link">Denda</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>#{{ $fine->id }}</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <a href="{{ $isAdmin ? route('admin.fines.index') : route('fines.index') }}" class="btn-ghost">
                <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
            </a>
            <span class="badge {{ $fine->statusClass() }}">{{ $fine->statusLabel() }}</span>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-6">
            <section class="app-card p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">Nominal Denda</p>
                        <p class="mt-1 font-display text-4xl font-semibold tracking-tight text-cream"><x-money :value="$fine->amount" /></p>
                        <p class="mt-1.5 text-xs text-muted">{{ $fine->typeLabel() }}</p>
                    </div>
                    <span class="badge {{ $fine->statusClass() }}">{{ $fine->statusLabel() }}</span>
                </div>

                <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Jenis Denda</p>
                        <p class="mt-1 text-sm text-cream">{{ $fine->typeLabel() }}</p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Hari Terlambat</p>
                        <p class="mt-1 text-sm text-cream">{{ $fine->days_late }} hari</p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Tanggal Dibuat</p>
                        <p class="mt-1 text-sm text-cream">{{ $fine->created_at->format('d M Y H:i') }}</p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Transaksi</p>
                        <p class="mt-1 font-mono text-[11px] text-cream">{{ $fine->loan?->code ?? '—' }}</p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Buku</p>
                        <p class="mt-1 truncate text-sm text-cream">{{ $fine->loanItem?->title_snapshot ?? '—' }}</p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Diverifikasi Oleh</p>
                        <p class="mt-1 text-sm text-cream">{{ $fine->verifier?->name ?? '—' }}</p>
                    </div>
                </div>

                @if ($fine->notes)
                    <div class="mt-4 rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Catatan</p>
                        <p class="mt-1 text-xs leading-relaxed text-cream/80">{{ $fine->notes }}</p>
                    </div>
                @endif
            </section>

            <section class="table-shell">
                <div class="border-b border-white/10 px-5 py-4">
                    <h2 class="font-display text-lg font-semibold text-cream">Riwayat Pembayaran</h2>
                    <p class="mt-1 text-xs text-muted">Setiap pengajuan pembayaran dan hasil verifikasinya.</p>
                </div>

                @if ($fine->payments->isEmpty())
                    <x-empty-state icon="wallet" title="Belum ada pembayaran" text="Pengajuan pembayaran akan muncul di sini." />
                @else
                    <div class="table-scroll">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Metode</th>
                                    <th>Nominal</th>
                                    <th>Bukti</th>
                                    <th>Status</th>
                                    <th>Verifikator</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($fine->payments as $payment)
                                    <tr>
                                        <td class="text-[11px] text-muted">{{ $payment->created_at->format('d M Y H:i') }}</td>
                                        <td>{{ $payment->methodLabel() }}</td>
                                        <td class="font-semibold text-cream"><x-money :value="$payment->amount" /></td>
                                        <td>
                                            @if ($payment->proof_path)
                                                <a href="{{ asset('storage/'.$payment->proof_path) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-[11px] font-medium text-rose hover:underline">
                                                    <x-icon name="external-link" class="h-3 w-3" /> Lihat
                                                </a>
                                            @elseif ($payment->reference)
                                                <span class="font-mono text-[10px] text-muted">{{ $payment->reference }}</span>
                                            @else
                                                <span class="text-[11px] text-muted">—</span>
                                            @endif
                                        </td>
                                        <td><span class="badge {{ $payment->statusClass() }}">{{ $payment->statusLabel() }}</span></td>
                                        <td class="text-[11px] text-muted">{{ $payment->verifier?->name ?? '—' }}</td>
                                    </tr>
                                    @if ($payment->notes)
                                        <tr>
                                            <td colspan="6" class="!border-t-0 !pt-0">
                                                <p class="rounded-lg bg-white/[0.02] px-3 py-2 text-[11px] text-muted">{{ $payment->notes }}</p>
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <aside class="space-y-5">
            <section class="app-card p-5">
                <h2 class="font-display text-lg font-semibold text-cream">Anggota</h2>
                <div class="mt-4 flex items-center gap-3">
                    <x-avatar :user="$fine->user" size="h-11 w-11" text="text-sm" />
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-cream">{{ $fine->user?->name }}</p>
                        <p class="truncate text-[11px] text-muted">{{ $fine->user?->email }}</p>
                    </div>
                </div>
                <div class="mt-3"><x-role-badge :role="$fine->user?->role ?? 'pengguna'" /></div>
                @if ($isAdmin)
                    <a href="{{ route('admin.members.show', $fine->user) }}" class="btn-ghost btn-sm mt-4 w-full">Lihat Anggota</a>
                @endif
            </section>

            @if ($isAdmin && $pendingPayment)
                <section class="app-card p-5">
                    <h2 class="font-display text-lg font-semibold text-cream">Verifikasi Pembayaran</h2>
                    <p class="mt-1 text-[11px] leading-relaxed text-muted">Pembayaran diajukan {{ $pendingPayment->created_at->diffForHumans() }} sebesar <x-money :value="$pendingPayment->amount" class="font-semibold text-cream" />.</p>

                    @if ($pendingPayment->proof_path)
                        <a href="{{ asset('storage/'.$pendingPayment->proof_path) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm mt-3 w-full">
                            <x-icon name="external-link" class="h-3.5 w-3.5" /> Buka Bukti Pembayaran
                        </a>
                    @endif

                    <form method="POST" action="{{ route('admin.payments.verify', $pendingPayment) }}" class="mt-3 space-y-3" data-confirm="Setujui pembayaran ini dan tandai denda lunas?" data-confirm-title="Verifikasi pembayaran">
                        @csrf
                        <input type="hidden" name="action" value="verified">
                        <div>
                            <label for="verify_notes" class="label">Catatan Verifikasi</label>
                            <textarea id="verify_notes" name="notes" rows="2" maxlength="500" class="input" placeholder="Opsional..."></textarea>
                        </div>
                        <button type="submit" class="btn-primary w-full"><x-icon name="check" class="h-4 w-4" /> Setujui & Lunas</button>
                    </form>

                    <form method="POST" action="{{ route('admin.payments.verify', $pendingPayment) }}" class="mt-2 space-y-2" data-confirm="Tolak pembayaran ini? Denda kembali berstatus belum dibayar." data-confirm-title="Tolak pembayaran">
                        @csrf
                        <input type="hidden" name="action" value="rejected">
                        <div>
                            <label for="reject_notes" class="label">Alasan Penolakan</label>
                            <textarea id="reject_notes" name="notes" rows="2" maxlength="500" class="input" placeholder="Jelaskan alasan penolakan..."></textarea>
                        </div>
                        <button type="submit" class="btn-danger w-full"><x-icon name="x" class="h-4 w-4" /> Tolak Pembayaran</button>
                    </form>
                </section>
            @elseif ($isOwner && $fine->status === 'unpaid')
                @if (config('payments.driver') !== 'manual')
                    <section class="app-card p-5">
                        <div class="flex items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-accent/25 bg-primary/30 text-rose">
                                <x-icon name="credit-card" class="h-4 w-4" />
                            </div>
                            <div>
                                <h2 class="font-display text-lg font-semibold text-cream">Bayar Online</h2>
                                <p class="mt-1 text-[11px] leading-relaxed text-muted">Selesaikan denda melalui gateway. Status lunas diperbarui otomatis setelah pembayaran dikonfirmasi.</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('fines.pay-online', $fine) }}" class="mt-4" data-confirm="Lanjut ke gateway pembayaran untuk denda ini?" data-confirm-title="Pembayaran online">
                            @csrf
                            <button type="submit" class="btn-primary w-full">
                                <x-icon name="wallet" class="h-4 w-4" /> Bayar <x-money :value="$fine->amount" />
                            </button>
                        </form>
                        <p class="mt-2 text-center text-[10px] text-muted">Mode sandbox: tidak ada uang yang ditagihkan.</p>
                    </section>
                @endif

                <section class="app-card p-5">
                    <h2 class="font-display text-lg font-semibold text-cream">Ajukan Pembayaran Manual</h2>
                    <p class="mt-1 text-[11px] leading-relaxed text-muted">Unggah bukti transfer atau pilih tunai jika membayar langsung di meja petugas.</p>

                    <form method="POST" action="{{ route('fines.pay', $fine) }}" enctype="multipart/form-data" class="mt-4 space-y-3" data-loading>
                        @csrf

                        <div>
                            <label for="method" class="label">Metode <span class="text-danger">*</span></label>
                            <select id="method" name="method" required class="input @error('method') input-error @enderror">
                                <option value="transfer" @selected(old('method', 'transfer') === 'transfer')>Transfer bank</option>
                                <option value="cash" @selected(old('method') === 'cash')>Tunai di petugas</option>
                            </select>
                            @error('method')<p class="field-error">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="proof" class="label">Bukti Transfer</label>
                            <input id="proof" name="proof" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" class="input file:mr-3 file:rounded-md file:border-0 file:bg-primary file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-cream @error('proof') input-error @enderror">
                            @error('proof')<p class="field-error">{{ $message }}</p>@enderror
                            <p class="hint">Wajib untuk transfer. JPG, PNG, WEBP, atau PDF maksimal 2 MB.</p>
                        </div>

                        <div>
                            <label for="pay_notes" class="label">Catatan</label>
                            <textarea id="pay_notes" name="notes" rows="2" maxlength="500" class="input" placeholder="Nomor referensi atau keterangan...">{{ old('notes') }}</textarea>
                            @error('notes')<p class="field-error">{{ $message }}</p>@enderror
                        </div>

                        <button type="submit" class="btn-primary w-full" data-submit-button>
                            <x-icon name="upload" class="h-4 w-4" /> Kirim Pengajuan
                        </button>
                    </form>
                </section>
            @elseif ($isOwner && $fine->status === 'pending')
                <section class="app-card p-5">
                    <div class="flex items-start gap-3 rounded-xl border border-warning/20 bg-warning/[0.06] p-3.5">
                        <x-icon name="clock" class="mt-0.5 h-4 w-4 shrink-0 text-warning" />
                        <div>
                            <p class="text-xs font-semibold text-cream">Menunggu verifikasi</p>
                            <p class="mt-1 text-[11px] leading-relaxed text-muted">Pembayaran Anda sedang diperiksa admin. Anda akan melihat perubahan status di halaman ini.</p>
                            @if ($pendingPayment?->reference && $pendingPayment?->gateway)
                                <a href="{{ route('payments.checkout', $pendingPayment) }}" class="btn-primary btn-sm mt-3 w-full">Lanjutkan Pembayaran Online</a>
                            @endif
                        </div>
                    </div>
                </section>
            @elseif ($isOwner && $fine->status === 'paid')
                <section class="app-card p-5">
                    <div class="flex items-start gap-3 rounded-xl border border-success/20 bg-success/[0.06] p-3.5">
                        <x-icon name="circle-check" class="mt-0.5 h-4 w-4 shrink-0 text-success" />
                        <div>
                            <p class="text-xs font-semibold text-cream">Denda lunas</p>
                            <p class="mt-1 text-[11px] leading-relaxed text-muted">Pembayaran telah diverifikasi pada {{ $fine->paid_at?->format('d M Y H:i') ?? '—' }}. Terima kasih.</p>
                        </div>
                    </div>
                </section>
            @endif
        </aside>
    </div>
@endsection
