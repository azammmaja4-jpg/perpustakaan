@extends('layouts.app')

@section('title', 'Peminjaman')

@section('content')
    @php
        $user = auth()->user();
    @endphp

    <x-page-header
        :title="$user->isAdmin() ? 'Manajemen Peminjaman' : 'Peminjaman Saya'"
        :subtitle="$user->isAdmin() ? 'Pantau seluruh transaksi sirkulasi, catat pengembalian, dan tangani buku hilang.' : 'Lihat status pinjaman aktif, jatuh tempo, dan riwayat pengembalian Anda.'"
    >
        <x-slot:breadcrumb>
            <a href="{{ route('dashboard') }}" class="breadcrumb-link">Dashboard</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Peminjaman</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            @if ($user->isAdmin())
                <a href="{{ route('admin.loans.create') }}" class="btn-primary">
                    <x-icon name="plus" class="h-4 w-4" /> Catat Peminjaman
                </a>
            @else
                <a href="{{ route('loans.create') }}" class="btn-primary">
                    <x-icon name="book-open" class="h-4 w-4" /> Pinjam Buku Baru
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <section class="app-card mb-5 p-4">
        <form method="GET" action="{{ $user->isAdmin() ? route('admin.loans.index') : route('loans.index') }}" class="grid gap-3 sm:grid-cols-12">
            @if ($user->isAdmin())
                <div class="sm:col-span-6">
                    <label for="q" class="label">Pencarian</label>
                    <div class="relative">
                        <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted/60" />
                        <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Kode, anggota, atau judul buku" class="input pl-10">
                    </div>
                </div>
            @endif

            <div class="{{ $user->isAdmin() ? 'sm:col-span-4' : 'sm:col-span-8' }}">
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="input">
                    <option value="">Semua status</option>
                    <option value="active" @selected(request('status') === 'active')>Sedang dipinjam</option>
                    <option value="overdue" @selected(request('status') === 'overdue')>Terlambat</option>
                    <option value="returned" @selected(request('status') === 'returned')>Dikembalikan</option>
                    <option value="lost" @selected(request('status') === 'lost')>Hilang</option>
                </select>
            </div>

            <div class="flex items-end gap-2 {{ $user->isAdmin() ? 'sm:col-span-2' : 'sm:col-span-4' }}">
                <button type="submit" class="btn-primary h-[42px] w-full">
                    <x-icon name="filter" class="h-4 w-4" /> Filter
                </button>
                @if (request()->hasAny(['q', 'status']))
                    <a href="{{ $user->isAdmin() ? route('admin.loans.index') : route('loans.index') }}" class="btn-ghost h-[42px]" aria-label="Reset filter">
                        <x-icon name="refresh" class="h-4 w-4" />
                    </a>
                @endif
            </div>
        </form>
    </section>

    <section class="table-shell">
        @if ($loans->isEmpty())
            <x-empty-state icon="arrow-left-right" title="Belum ada transaksi" :text="$user->isAdmin() ? 'Transaksi peminjaman akan tampil setelah anggota meminjam buku.' : 'Mulai jelajahi katalog dan pinjam buku pertama Anda.'">
                @if ($user->isAdmin())
                    <a href="{{ route('admin.loans.create') }}" class="btn-primary">Catat Peminjaman</a>
                @else
                    <a href="{{ route('catalog.index') }}" class="btn-primary">Jelajahi Katalog</a>
                @endif
            </x-empty-state>
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            @if ($user->isAdmin())
                                <th>Anggota</th>
                            @endif
                            <th>Buku</th>
                            <th>Pinjam</th>
                            <th>Jatuh Tempo</th>
                            <th>Status</th>
                            <th>Denda</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($loans as $loan)
                            @php
                                $overdueFine = $loan->status === 'active' ? app(\App\Services\FineCalculationService::class)->calculateLateFine($loan) : null;
                                $persistedFine = (float) $loan->fines->sum('amount');
                            @endphp
                            <tr>
                                <td class="font-mono text-[11px] text-muted">{{ $loan->code }}</td>
                                @if ($user->isAdmin())
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <x-avatar :user="$loan->user" size="h-8 w-8" text="text-[10px]" />
                                            <div class="min-w-0">
                                                <p class="truncate text-xs font-medium text-cream">{{ $loan->user?->name ?? '—' }}</p>
                                                <p class="truncate text-[10px] text-muted">{{ $loan->user?->username }}</p>
                                            </div>
                                        </div>
                                    </td>
                                @endif
                                <td>
                                    <p class="max-w-[240px] truncate text-xs font-medium text-cream">{{ $loan->items->pluck('title_snapshot')->implode(', ') }}</p>
                                    <p class="text-[10px] text-muted">{{ $loan->items->count() }} buku</p>
                                </td>
                                <td>{{ $loan->borrowed_at->format('d M Y') }}</td>
                                <td>
                                    <p class="{{ $loan->isOverdue() ? 'font-medium text-danger' : 'text-cream' }}">{{ $loan->due_at->format('d M Y') }}</p>
                                    @if ($loan->status === 'active')
                                        <p class="text-[10px] {{ $loan->isOverdue() ? 'text-danger' : 'text-muted' }}">
                                            @if ($loan->isOverdue())
                                                Terlambat {{ $loan->lateDays() }} hari
                                            @elseif ($loan->due_at->isToday())
                                                Jatuh tempo hari ini
                                            @else
                                                {{ today()->diffInDays($loan->due_at) }} hari lagi
                                            @endif
                                        </p>
                                    @endif
                                </td>
                                <td><span class="badge {{ $loan->statusClass() }}">{{ $loan->statusLabel() }}</span></td>
                                <td>
                                    @if ($persistedFine > 0)
                                        <x-money :value="$persistedFine" class="font-semibold text-cream" />
                                    @elseif ($overdueFine && $overdueFine['days'] > 0)
                                        <span class="badge {{ $overdueFine['waived'] ? 'badge-gold' : 'badge-danger' }}">
                                            {{ $overdueFine['waived'] ? 'Dibebaskan' : 'Berjalan' }}
                                        </span>
                                        @unless ($overdueFine['waived'])
                                            <p class="mt-1 text-[10px] text-muted">± <x-money :value="$overdueFine['amount']" :prefix="true" /></p>
                                        @endunless
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ $user->isAdmin() ? route('admin.loans.show', $loan) : route('loans.show', $loan) }}" class="btn-ghost btn-sm">Detail</a>
                                        @if ($user->isAdmin() && $loan->status === 'active')
                                            <form method="POST" action="{{ route('admin.loans.return', $loan) }}" data-confirm="Catat pengembalian untuk {{ $loan->code }}?" data-confirm-title="Konfirmasi pengembalian">
                                                @csrf
                                                <button type="submit" class="btn-primary btn-sm">Kembali</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="px-4">{{ $loans->links() }}</div>
    </section>
@endsection
