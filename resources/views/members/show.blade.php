@extends('layouts.app')

@section('title', 'Profil '.$member->name)

@section('content')
    <x-page-header :title="$member->name" :subtitle="'@'.$member->username.' · '.$member->email">
        <x-slot:breadcrumb>
            <a href="{{ route('admin.members.index') }}" class="breadcrumb-link">Anggota</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="max-w-[220px] truncate">{{ $member->name }}</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <a href="{{ route('admin.members.index') }}" class="btn-ghost">
                <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
            </a>
            <a href="{{ route('admin.members.edit', $member) }}" class="btn-primary">
                <x-icon name="pencil" class="h-4 w-4" /> Edit Anggota
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[320px_1fr]">
        <aside class="space-y-5">
            <section class="app-card p-5">
                <div class="flex flex-col items-center text-center">
                    <x-avatar :user="$member" size="h-20 w-20" text="text-2xl" />
                    <h2 class="mt-3 font-display text-xl font-semibold text-cream">{{ $member->name }}</h2>
                    <p class="mt-0.5 text-[11px] text-muted">@ {{ $member->username }}</p>
                    <div class="mt-3 flex flex-wrap justify-center gap-2">
                        <x-role-badge :role="$member->role" />
                        <span class="badge {{ $member->status === 'active' ? 'badge-success' : 'badge-muted' }}">{{ $member->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                </div>

                <div class="mt-5 space-y-2.5 border-t border-white/5 pt-4 text-[11px]">
                    <div class="flex items-start justify-between gap-3">
                        <span class="text-muted">Email</span>
                        <span class="max-w-[170px] break-all text-right font-medium text-cream">{{ $member->email }}</span>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <span class="text-muted">Telepon</span>
                        <span class="text-right font-medium text-cream">{{ $member->phone ?? '—' }}</span>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <span class="text-muted">Alamat</span>
                        <span class="max-w-[170px] text-right font-medium text-cream">{{ $member->address ?? '—' }}</span>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <span class="text-muted">Bergabung</span>
                        <span class="text-right font-medium text-cream">{{ $member->created_at->format('d M Y') }}</span>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <span class="text-muted">Login terakhir</span>
                        <span class="text-right font-medium text-cream">{{ $member->last_login_at?->format('d M Y H:i') ?? 'Belum pernah' }}</span>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <span class="text-muted">Kuota pinjam</span>
                        <span class="text-right font-medium text-cream">{{ $member->borrowLimit() }} buku</span>
                    </div>
                </div>
            </section>

            <section class="app-card p-5">
                <h2 class="font-display text-lg font-semibold text-cream">Status Keuangan</h2>
                <div class="mt-3 space-y-3">
                    <div class="flex items-center justify-between rounded-lg border border-white/5 bg-white/[0.02] px-3 py-2.5">
                        <span class="text-[11px] text-muted">Total denda</span>
                        <span class="text-sm font-semibold text-cream"><x-money :value="$stats['total_fines']" /></span>
                    </div>
                    <div class="flex items-center justify-between rounded-lg border border-danger/15 bg-danger/[0.04] px-3 py-2.5">
                        <span class="text-[11px] text-muted">Belum dibayar</span>
                        <span class="text-sm font-semibold text-[#ffb3bd]"><x-money :value="$stats['unpaid_fines']" /></span>
                    </div>
                    <div class="flex items-center justify-between rounded-lg border border-warning/15 bg-warning/[0.04] px-3 py-2.5">
                        <span class="text-[11px] text-muted">Pembayaran menunggu</span>
                        <span class="text-sm font-semibold text-[#f0cd8b]">{{ $stats['pending_payments'] }}</span>
                    </div>
                </div>

                @if ($member->id !== auth()->id())
                    <form method="POST" action="{{ route('admin.members.destroy', $member) }}" class="mt-4" data-confirm="Hapus akun {{ $member->username }}? Anggota dengan riwayat transaksi tidak dapat dihapus." data-confirm-title="Hapus anggota">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger btn-sm w-full">
                            <x-icon name="trash" class="h-3.5 w-3.5" /> Hapus Akun
                        </button>
                    </form>
                @endif
            </section>
        </aside>

        <div class="space-y-6">
            <div class="grid gap-3.5 sm:grid-cols-3">
                <x-stat-card label="Pinjaman Aktif" :value="$stats['active']" icon="book-open" accent="text-warning" hint="Buku belum dikembalikan" />
                <x-stat-card label="Total Dikembalikan" :value="$stats['returned']" icon="circle-check" accent="text-success" hint="Transaksi selesai" />
                <x-stat-card label="Total Pinjaman" :value="$member->loans_count" icon="arrow-left-right" hint="Seluruh riwayat" />
            </div>

            <section class="table-shell">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 px-5 py-4">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-cream">Riwayat Peminjaman</h2>
                        <p class="mt-1 text-xs text-muted">Sepuluh transaksi terakhir anggota ini.</p>
                    </div>
                    <a href="{{ route('admin.loans.index', ['q' => $member->username]) }}" class="btn-ghost btn-sm">Lihat semua</a>
                </div>

                @if ($member->loans->isEmpty())
                    <x-empty-state icon="arrow-left-right" title="Belum ada peminjaman" text="Anggota ini belum pernah meminjam buku." />
                @else
                    <div class="table-scroll">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Buku</th>
                                    <th>Pinjam</th>
                                    <th>Jatuh Tempo</th>
                                    <th>Status</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($member->loans as $loan)
                                    <tr>
                                        <td class="font-mono text-[11px] text-muted">{{ $loan->code }}</td>
                                        <td class="max-w-[240px] truncate text-xs">{{ $loan->items->pluck('title_snapshot')->implode(', ') }}</td>
                                        <td>{{ $loan->borrowed_at->format('d M Y') }}</td>
                                        <td>{{ $loan->due_at->format('d M Y') }}</td>
                                        <td><span class="badge {{ $loan->statusClass() }}">{{ $loan->statusLabel() }}</span></td>
                                        <td class="text-right">
                                            <a href="{{ route('admin.loans.show', $loan) }}" class="btn-ghost btn-sm">Detail</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="table-shell">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 px-5 py-4">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-cream">Denda Anggota</h2>
                        <p class="mt-1 text-xs text-muted">Denda keterlambatan dan ganti rugi yang tercatat.</p>
                    </div>
                    <a href="{{ route('admin.fines.index', ['q' => $member->username]) }}" class="btn-ghost btn-sm">Lihat semua</a>
                </div>

                @if ($member->fines->isEmpty())
                    <x-empty-state icon="receipt" title="Tidak ada denda" text="Anggota ini tidak memiliki denda tercatat." class="!py-10" />
                @else
                    <div class="table-scroll">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Jenis</th>
                                    <th>Buku</th>
                                    <th>Nominal</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($member->fines as $fine)
                                    <tr>
                                        <td>{{ $fine->type === 'lost' ? 'Ganti rugi' : 'Terlambat' }}</td>
                                        <td class="max-w-[220px] truncate">{{ $fine->loanItem?->title_snapshot ?? '—' }}</td>
                                        <td class="font-semibold text-cream"><x-money :value="$fine->amount" /></td>
                                        <td><span class="badge {{ $fine->statusClass() }}">{{ $fine->statusLabel() }}</span></td>
                                        <td class="text-[11px] text-muted">{{ $fine->created_at->format('d M Y') }}</td>
                                        <td class="text-right">
                                            <a href="{{ route('admin.fines.show', $fine) }}" class="btn-ghost btn-sm">Detail</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="table-shell">
                <div class="border-b border-white/10 px-5 py-4">
                    <h2 class="font-display text-lg font-semibold text-cream">Riwayat Pembayaran</h2>
                    <p class="mt-1 text-xs text-muted">Pengajuan pembayaran denda oleh anggota.</p>
                </div>

                @if ($member->finePayments->isEmpty())
                    <x-empty-state icon="wallet" title="Belum ada pembayaran" text="Riwayat pembayaran denda akan tampil di sini." class="!py-10" />
                @else
                    <div class="table-scroll">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Denda</th>
                                    <th>Nominal</th>
                                    <th>Metode</th>
                                    <th>Status</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($member->finePayments as $payment)
                                    <tr>
                                        <td class="text-[11px] text-muted">{{ $payment->created_at->format('d M Y H:i') }}</td>
                                        <td>#{{ $payment->fine_id }} · {{ $payment->fine?->typeLabel() }}</td>
                                        <td class="font-semibold text-cream"><x-money :value="$payment->amount" /></td>
                                        <td>{{ $payment->method === 'transfer' ? 'Transfer' : 'Tunai' }}</td>
                                        <td><span class="badge {{ $payment->statusClass() }}">{{ $payment->statusLabel() }}</span></td>
                                        <td class="text-right">
                                            @if ($payment->fine)
                                                <a href="{{ route('admin.fines.show', $payment->fine) }}" class="btn-ghost btn-sm">Detail</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
