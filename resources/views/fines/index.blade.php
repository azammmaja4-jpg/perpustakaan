@extends('layouts.app')

@section('title', 'Denda')

@section('content')
    @php($user = auth()->user())
    @php($isAdmin = $user->isAdmin())

    <x-page-header
        :title="$isAdmin ? 'Denda & Pembayaran' : 'Denda Saya'"
        :subtitle="$isAdmin ? 'Pantau denda keterlambatan, ganti rugi buku hilang, dan verifikasi bukti pembayaran anggota.' : 'Lihat denda berjalan, tagihan belum dibayar, dan ajukan bukti pembayaran.'"
    >
        <x-slot:breadcrumb>
            <a href="{{ route('dashboard') }}" class="breadcrumb-link">Dashboard</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Denda</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            @if ($isAdmin)
                <span class="badge badge-warning"><x-icon name="clock" class="h-3 w-3" /> Rp3.000 / hari</span>
                <a href="{{ route('admin.loans.index', ['status' => 'overdue']) }}" class="btn-ghost">
                    <x-icon name="arrow-left-right" class="h-4 w-4" /> Pinjaman Terlambat
                </a>
            @else
                <span class="badge {{ $user->isVvip() ? 'badge-gold' : 'badge-muted' }}">
                    <x-icon :name="$user->isVvip() ? 'crown' : 'receipt'" class="h-3 w-3" />
                    {{ $user->isVvip() ? 'VVIP bebas denda keterlambatan' : 'Denda Rp3.000 / hari' }}
                </span>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($isAdmin)
        <div class="grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Total Denda" :value="'Rp'.number_format($summary['total'], 0, ',', '.')" icon="wallet" hint="Seluruh denda tercatat" />
            <x-stat-card label="Belum Dibayar" :value="'Rp'.number_format($summary['unpaid'], 0, ',', '.')" icon="receipt" accent="text-danger" hint="Termasuk yang menunggu verifikasi" />
            <x-stat-card label="Menunggu Verifikasi" :value="'Rp'.number_format($summary['pending'], 0, ',', '.')" icon="clock" accent="text-warning" hint="Bukti pembayaran baru" />
            <x-stat-card label="Sudah Lunas" :value="'Rp'.number_format($summary['paid'], 0, ',', '.')" icon="circle-check" accent="text-success" hint="Terverifikasi admin" />
        </div>

        <section class="table-shell mt-6">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 px-5 py-4">
                <div>
                    <h2 class="font-display text-lg font-semibold text-cream">Antrean Verifikasi Pembayaran</h2>
                    <p class="mt-1 text-xs text-muted">Periksa bukti transfer sebelum menyetujui pembayaran.</p>
                </div>
                <span class="badge {{ $pendingPayments->isNotEmpty() ? 'badge-warning' : 'badge-muted' }}">{{ $pendingPayments->count() }} menunggu</span>
            </div>

            @if ($pendingPayments->isEmpty())
                <x-empty-state icon="circle-check" title="Tidak ada antrean" text="Semua bukti pembayaran telah diproses." class="!py-10" />
            @else
                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Anggota</th>
                                <th>Denda</th>
                                <th>Metode</th>
                                <th>Bukti</th>
                                <th>Diajukan</th>
                                <th class="text-right">Verifikasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pendingPayments as $payment)
                                <tr>
                                    <td>
                                        <p class="text-xs font-medium text-cream">{{ $payment->user?->name }}</p>
                                        <p class="text-[10px] text-muted">@ {{ $payment->user?->username }}</p>
                                    </td>
                                    <td>
                                        <p class="font-semibold text-cream"><x-money :value="$payment->amount" /></p>
                                        <p class="text-[10px] text-muted">{{ $payment->fine?->typeLabel() }}</p>
                                    </td>
                                    <td><span class="badge badge-muted">{{ $payment->method === 'transfer' ? 'Transfer' : 'Tunai' }}</span></td>
                                    <td>
                                        @if ($payment->proof_path)
                                            <a href="{{ asset('storage/'.$payment->proof_path) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-[11px] font-medium text-rose hover:underline">
                                                <x-icon name="external-link" class="h-3 w-3" /> Lihat bukti
                                            </a>
                                        @else
                                            <span class="text-[11px] text-muted">Tunai / tanpa berkas</span>
                                        @endif
                                    </td>
                                    <td class="text-[11px] text-muted">{{ $payment->created_at->format('d M Y H:i') }}</td>
                                    <td>
                                        <div class="flex items-center justify-end gap-1.5">
                                            <form method="POST" action="{{ route('admin.payments.verify', $payment) }}" data-confirm="Verifikasi pembayaran ini sebagai lunas?" data-confirm-title="Verifikasi pembayaran">
                                                @csrf
                                                <input type="hidden" name="action" value="verified">
                                                <button type="submit" class="btn-primary btn-sm">Setujui</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.payments.verify', $payment) }}" data-confirm="Tolak bukti pembayaran ini? Denda akan kembali berstatus belum dibayar." data-confirm-title="Tolak pembayaran">
                                                @csrf
                                                <input type="hidden" name="action" value="rejected">
                                                <button type="submit" class="btn-danger btn-sm">Tolak</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="app-card mt-6 mb-5 p-4">
            <form method="GET" action="{{ route('admin.fines.index') }}" class="grid gap-3 sm:grid-cols-12">
                <div class="sm:col-span-5">
                    <label for="q" class="label">Cari Anggota</label>
                    <div class="relative">
                        <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted/60" />
                        <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Nama atau username" class="input pl-10">
                    </div>
                </div>
                <div class="sm:col-span-3">
                    <label for="type" class="label">Jenis</label>
                    <select id="type" name="type" class="input">
                        <option value="">Semua jenis</option>
                        <option value="late" @selected(request('type') === 'late')>Keterlambatan</option>
                        <option value="lost" @selected(request('type') === 'lost')>Buku hilang</option>
                    </select>
                </div>
                <div class="sm:col-span-3">
                    <label for="status" class="label">Status</label>
                    <select id="status" name="status" class="input">
                        <option value="">Semua status</option>
                        <option value="unpaid" @selected(request('status') === 'unpaid')>Belum dibayar</option>
                        <option value="pending" @selected(request('status') === 'pending')>Menunggu verifikasi</option>
                        <option value="paid" @selected(request('status') === 'paid')>Lunas</option>
                    </select>
                </div>
                <div class="flex items-end sm:col-span-1">
                    <button type="submit" class="btn-primary h-[42px] w-full" aria-label="Filter"><x-icon name="filter" class="h-4 w-4" /></button>
                </div>
            </form>
        </section>
    @else
        <div class="grid gap-3.5 sm:grid-cols-3">
            <x-stat-card label="Denda Berjalan" :value="'Rp'.number_format($runningTotal, 0, ',', '.')" icon="clock" accent="text-warning" hint="Belum dipersistensi" />
            <x-stat-card label="Tagihan Belum Dibayar" :value="'Rp'.number_format($unpaidTotal, 0, ',', '.')" icon="receipt" accent="text-danger" hint="Termasuk menunggu verifikasi" />
            <x-stat-card label="Status Keanggotaan" :value="$user->roleLabel()" icon="user-round" :accent="$user->isVvip() ? 'text-gold' : 'text-rose'" :hint="$user->isVvip() ? 'Denda keterlambatan dibebaskan' : 'Denda Rp3.000 per hari'" />
        </div>

        @if ($running->isNotEmpty())
            <section class="app-card mt-6 p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-cream">Denda Berjalan</h2>
                        <p class="mt-1 text-xs text-muted">Dihitung otomatis dari pinjaman yang melewati jatuh tempo.</p>
                    </div>
                    <span class="badge badge-warning">{{ $running->count() }} pinjaman terlambat</span>
                </div>

                <div class="mt-4 grid gap-3 lg:grid-cols-2">
                    @foreach ($running as $row)
                        <div class="rounded-xl border border-danger/20 bg-danger/[0.04] p-3.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-semibold text-cream">{{ $row['loan']->items->pluck('title_snapshot')->implode(', ') }}</p>
                                    <p class="mt-0.5 text-[10px] text-muted">{{ $row['loan']->code }} · jatuh tempo {{ $row['loan']->due_at->format('d M Y') }}</p>
                                </div>
                                <span class="badge {{ $row['waived'] ? 'badge-gold' : 'badge-danger' }}">{{ $row['waived'] ? 'Dibebaskan' : $row['days'].' hari' }}</span>
                            </div>
                            <div class="mt-3 flex items-center justify-between border-t border-white/5 pt-2.5">
                                <span class="text-[11px] text-muted">Estimasi denda</span>
                                <span class="text-sm font-semibold text-cream">{{ $row['waived'] ? 'Rp0 (VVIP)' : 'Rp'.number_format($row['amount'], 0, ',', '.') }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="app-card mt-6 mb-5 p-4">
            <form method="GET" action="{{ route('fines.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="status" class="label">Status Tagihan</label>
                    <select id="status" name="status" class="input">
                        <option value="">Semua status</option>
                        <option value="unpaid" @selected(request('status') === 'unpaid')>Belum dibayar</option>
                        <option value="pending" @selected(request('status') === 'pending')>Menunggu verifikasi</option>
                        <option value="paid" @selected(request('status') === 'paid')>Lunas</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary h-[42px]"><x-icon name="filter" class="h-4 w-4" /> Filter</button>
                @if (request()->filled('status'))
                    <a href="{{ route('fines.index') }}" class="btn-ghost h-[42px]">Reset</a>
                @endif
            </form>
        </section>
    @endif

    <section class="table-shell">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 px-5 py-4">
            <div>
                <h2 class="font-display text-lg font-semibold text-cream">{{ $isAdmin ? 'Daftar Denda' : 'Tagihan Saya' }}</h2>
                <p class="mt-1 text-xs text-muted">{{ $isAdmin ? 'Seluruh denda yang tercatat di sistem.' : 'Ajukan pembayaran untuk tagihan berstatus belum dibayar.' }}</p>
            </div>
            <span class="badge badge-muted">{{ $fines->total() }} data</span>
        </div>

        @if ($fines->isEmpty())
            <x-empty-state icon="receipt" title="Tidak ada denda" :text="$isAdmin ? 'Belum ada denda yang perlu ditindaklanjuti.' : 'Anda tidak memiliki tagihan denda saat ini.'" />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            @if ($isAdmin)
                                <th>Anggota</th>
                            @endif
                            <th>Jenis</th>
                            <th>Buku</th>
                            <th>Terlambat</th>
                            <th>Nominal</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($fines as $fine)
                            <tr>
                                @if ($isAdmin)
                                    <td>
                                        <p class="text-xs font-medium text-cream">{{ $fine->user?->name ?? '—' }}</p>
                                        <p class="text-[10px] text-muted">@ {{ $fine->user?->username }}</p>
                                    </td>
                                @endif
                                <td>
                                    <span class="badge {{ $fine->type === 'lost' ? 'badge-danger' : 'badge-warning' }}">
                                        {{ $fine->type === 'lost' ? 'Hilang' : 'Terlambat' }}
                                    </span>
                                </td>
                                <td class="max-w-[220px] truncate">{{ $fine->loanItem?->title_snapshot ?? '—' }}</td>
                                <td>{{ $fine->days_late }} hari</td>
                                <td class="font-semibold text-cream"><x-money :value="$fine->amount" /></td>
                                <td><span class="badge {{ $fine->statusClass() }}">{{ $fine->statusLabel() }}</span></td>
                                <td class="text-[11px] text-muted">{{ $fine->created_at->format('d M Y') }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ $isAdmin ? route('admin.fines.show', $fine) : route('fines.show', $fine) }}" class="btn-ghost btn-sm">Detail</a>
                                        @unless ($isAdmin)
                                            @if ($fine->status === 'unpaid')
                                                <a href="{{ route('fines.show', $fine) }}" class="btn-primary btn-sm">Bayar</a>
                                            @endif
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="px-4">{{ $fines->links() }}</div>
    </section>
@endsection
