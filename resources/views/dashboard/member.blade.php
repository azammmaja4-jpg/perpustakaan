@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div data-live-dashboard="{{ route('dashboard.live') }}">
        <section class="relative overflow-hidden rounded-2xl border border-white/10 bg-gradient-to-br from-primary/70 via-secondary/40 to-[#160f12] p-6 shadow-soft sm:p-8">
            <div class="absolute -right-16 -top-24 h-64 w-64 rounded-full bg-accent/25 blur-[90px]"></div>
            <div class="absolute -bottom-24 left-1/3 h-52 w-52 rounded-full bg-rose/10 blur-[80px]"></div>

            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-role-badge :role="$user->role" />
                        @if ($user->isVvip())
                            <span class="badge badge-gold"><x-icon name="sparkles" class="h-3 w-3" /> Bebas denda keterlambatan</span>
                        @endif
                    </div>
                    <p class="mt-5 text-[11px] font-semibold uppercase tracking-[0.22em] text-rose/80">Selamat Datang Kembali</p>
                    <h1 class="mt-1.5 font-display text-3xl font-semibold tracking-tight text-cream sm:text-[38px]">{{ $user->username }}</h1>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-rose/75">
                        @if ($user->isVvip())
                            Nikmati prioritas peminjaman, hingga {{ $user->borrowLimit() }} buku aktif, dan fasilitas bebas denda keterlambatan.
                        @else
                            Temukan bacaan berikutnya, kelola pinjaman, dan pantau denda Anda dengan mudah.
                        @endif
                    </p>

                    <div class="mt-6 flex flex-wrap gap-2">
                        <a href="{{ route('catalog.index') }}" class="btn-primary">
                            <x-icon name="book-open" class="h-4 w-4" /> Jelajahi Katalog
                        </a>
                        <a href="{{ route('loans.index') }}" class="btn-ghost">
                            <x-icon name="arrow-left-right" class="h-4 w-4" /> Peminjaman Saya
                        </a>
                    </div>
                </div>

                <div class="relative rounded-xl border border-white/10 bg-black/20 px-4 py-3 backdrop-blur">
                    <p class="text-[10px] uppercase tracking-[0.18em] text-rose/60">Status Keanggotaan</p>
                    <div class="mt-1.5 flex items-center gap-2">
                        <x-icon :name="$user->isVvip() ? 'crown' : 'user-round'" class="h-4 w-4 {{ $user->isVvip() ? 'text-gold' : 'text-rose' }}" />
                        <span class="text-sm font-semibold text-cream">{{ $user->roleLabel() }}</span>
                        <span class="text-xs text-muted">· {{ $user->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                </div>
            </div>
        </section>

        <div class="mt-6 grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Sedang Dipinjam" :value="$stats['active_loans'].' / '.$stats['limit']" icon="book-open" hint="Batas peminjaman aktif" />
            <x-stat-card label="Denda Berjalan" value="Rp{{ number_format($stats['running_fines'], 0, ',', '.') }}" icon="clock" accent="text-warning" hint="Dihitung otomatis per hari" />
            <x-stat-card label="Denda Belum Dibayar" value="Rp{{ number_format($stats['unpaid_fines'], 0, ',', '.') }}" icon="receipt" accent="text-danger" :hint="$user->isVvip() ? 'Ganti rugi & denda tertunda' : 'Termasuk denda keterlambatan'" />
            <x-stat-card label="Total Dikembalikan" :value="$stats['returned_total']" icon="circle-check" accent="text-success" hint="Riwayat pengembalian" />
        </div>

        <div class="mt-6 flex items-center justify-between">
            <div>
                <h2 class="section-title">Buku yang Sedang Dipinjam</h2>
                <p class="mt-1 text-xs text-muted">Masa peminjaman 7 hari. Denda dihitung otomatis oleh sistem.</p>
            </div>
            <button type="button" class="icon-btn" data-live-refresh title="Perbarui data">
                <x-icon name="refresh" class="h-4 w-4" />
            </button>
        </div>

        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            @forelse ($activeLoans as $loan)
                @php
                    $running = $runningFines->get($loan->id);
                    $item = $loan->items->first();
                @endphp
                <article class="app-card p-4 sm:p-5" data-live-loan="{{ $loan->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-[10px] uppercase tracking-[0.16em] text-muted">{{ $loan->code }}</p>
                            <p class="mt-1 text-xs text-muted">Dipinjam {{ $loan->borrowed_at->format('d M Y') }}</p>
                        </div>
                        <span class="badge {{ $loan->statusClass() }}">{{ $loan->statusLabel() }}</span>
                    </div>

                    <div class="mt-4 flex gap-3.5">
                        <x-book-cover :book="$item->book" class="h-28 w-20 shrink-0" />
                        <div class="min-w-0 flex-1">
                            <p class="line-clamp-2 text-sm font-semibold leading-snug text-cream">{{ $item?->title_snapshot }}</p>
                            <p class="mt-1 text-[11px] text-muted">{{ $item?->book?->author ?? '-' }}</p>

                            <div class="mt-3 flex items-center gap-2 text-[11px]">
                                <x-icon name="calendar" class="h-3.5 w-3.5 text-rose/70" />
                                <span class="text-muted">Jatuh tempo</span>
                                <span class="font-semibold text-cream">{{ $loan->due_at->format('d M Y') }}</span>
                            </div>
                            <div class="mt-1 flex items-center gap-2 text-[11px]" data-due-date="{{ $loan->due_at->toDateString() }}">
                                <x-icon name="clock" class="h-3.5 w-3.5 text-rose/70" />
                                <span data-countdown class="font-medium text-muted">Menghitung...</span>
                            </div>

                            @if ($running)
                                <div class="mt-3 flex flex-wrap items-center gap-2 rounded-lg border border-danger/20 bg-danger/5 px-2.5 py-1.5 text-[11px]">
                                    <span class="text-muted">Terlambat <span data-live-days class="font-semibold text-danger">{{ $running['days'] }} hari</span></span>
                                    <span class="text-white/20">·</span>
                                    <span data-live-amount class="font-semibold text-[#ffb3bd]">
                                        @if ($user->isVvip())
                                            Dibebaskan (VVIP)
                                        @else
                                            Rp{{ number_format($running['amount'], 0, ',', '.') }}
                                        @endif
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-white/5 pt-3">
                        <span class="text-[11px] text-muted">Pinjaman #{{ $loan->id }}</span>
                        <a href="{{ route('loans.show', $loan) }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-rose hover:underline">
                            Detail <x-icon name="arrow-up-right" class="h-3 w-3" />
                        </a>
                    </div>
                </article>
            @empty
                <div class="app-card lg:col-span-2">
                    <x-empty-state icon="book-open" title="Belum ada buku yang dipinjam" text="Jelajahi katalog dan mulai petualangan literasi Anda hari ini.">
                        <a href="{{ route('catalog.index') }}" class="btn-primary">
                            <x-icon name="search" class="h-4 w-4" /> Cari Buku
                        </a>
                    </x-empty-state>
                </div>
            @endforelse
        </div>

        @if ($activeReservations->isNotEmpty())
            <section class="table-shell mt-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 px-5 py-4">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-cream">Reservasi Aktif</h2>
                        <p class="mt-1 text-xs text-muted">Buku yang Anda antre; Anda akan mendapat notifikasi saat tersedia.</p>
                    </div>
                </div>
                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Buku</th>
                                <th>Status</th>
                                <th>Kadaluarsa</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($activeReservations as $reservation)
                                <tr>
                                    <td>
                                        <div class="min-w-0">
                                            <a href="{{ route('catalog.show', $reservation->book) }}" class="text-sm font-semibold text-cream hover:text-rose">{{ $reservation->book->title }}</a>
                                            <p class="text-[11px] text-muted">{{ $reservation->book->author }} · {{ $reservation->book->category->name }}</p>
                                        </div>
                                    </td>
                                    <td><span class="badge {{ $reservation->statusClass() }}">{{ $reservation->statusLabel() }}</span></td>
                                    <td class="text-[11px] text-muted">{{ $reservation->expires_at?->format('d M Y') ?? '-' }}</td>
                                    <td class="text-right">
                                        <div class="flex justify-end gap-2">
                                            @if ($reservation->isFulfilled())
                                                <a href="{{ route('catalog.show', $reservation->book) }}" class="btn-primary btn-sm">Pinjam</a>
                                            @endif
                                            <form method="POST" action="{{ route('reservations.destroy', $reservation) }}" data-confirm="Batalkan reservasi untuk “{{ $reservation->book->title }}”?" data-confirm-title="Batalkan Reservasi">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-ghost btn-sm">Batalkan</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section class="table-shell mt-6">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 px-5 py-4">
                <div>
                    <h2 class="font-display text-lg font-semibold text-cream">Riwayat Peminjaman</h2>
                    <p class="mt-1 text-xs text-muted">Transaksi terakhir Anda.</p>
                </div>
                <a href="{{ route('loans.index') }}" class="btn-ghost btn-sm">Lihat semua</a>
            </div>

            @if ($history->isEmpty())
                <x-empty-state icon="activity" title="Riwayat masih kosong" text="Transaksi yang sudah selesai akan tampil di sini." />
            @else
                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Buku</th>
                                <th>Pinjam</th>
                                <th>Kembali</th>
                                <th>Status</th>
                                <th>Denda</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($history as $loan)
                                <tr>
                                    <td class="font-mono text-[11px] text-muted">{{ $loan->code }}</td>
                                    <td class="max-w-[240px] truncate">{{ $loan->items->pluck('title_snapshot')->implode(', ') }}</td>
                                    <td>{{ $loan->borrowed_at->format('d M Y') }}</td>
                                    <td>{{ $loan->returned_at?->format('d M Y') ?? '-' }}</td>
                                    <td><span class="badge {{ $loan->statusClass() }}">{{ $loan->statusLabel() }}</span></td>
                                    <td>
                                        @if ($loan->fines->sum('amount') > 0)
                                            <x-money :value="$loan->fines->sum('amount')" class="font-semibold text-cream" />
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="mt-6">
            <div class="mb-4 flex items-end justify-between">
                <div>
                    <h2 class="section-title">Rekomendasi untuk Anda</h2>
                    <p class="mt-1 text-xs text-muted">Buku tersedia yang mungkin menarik perhatian.</p>
                </div>
                <a href="{{ route('catalog.index') }}" class="text-[11px] text-rose hover:underline">Jelajahi katalog</a>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                @foreach ($recommendations as $book)
                    <a href="{{ route('catalog.show', $book) }}" class="app-card group overflow-hidden transition hover:-translate-y-0.5 hover:border-accent/30">
                        <x-book-cover :book="$book" class="h-48 w-full rounded-none border-0" />
                        <div class="p-3">
                            <p class="line-clamp-2 text-xs font-semibold leading-snug text-cream">{{ $book->title }}</p>
                            <p class="mt-1 truncate text-[10px] text-muted">{{ $book->author }}</p>
                            <div class="mt-2 flex items-center justify-between">
                                <span class="badge {{ $book->availabilityClass() }}">{{ $book->availabilityLabel() }}</span>
                                <x-icon name="arrow-up-right" class="h-3.5 w-3.5 text-muted transition group-hover:text-rose" />
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    </div>
@endsection
