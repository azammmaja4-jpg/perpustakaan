@extends('layouts.app')

@section('title', 'Manajemen Reservasi')

@section('content')
    <x-page-header title="Reservasi Buku" subtitle="Kelola antrian reservasi buku yang sedang dipinjam anggota.">
        <x-slot:breadcrumb>
            <a href="{{ route('dashboard') }}" class="breadcrumb-link">Dashboard</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Reservasi</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <form method="POST" action="{{ route('admin.reservations.expire-stale') }}" class="inline" data-confirm="Kedaluwarkan semua reservasi yang telah lewat batas waktu?" data-confirm-title="Kedaluwarkan Reservasi">
                @csrf
                <button type="submit" class="btn-ghost btn-sm">
                    <x-icon name="clock" class="h-3.5 w-3.5" /> Kedaluwarkan
                </button>
            </form>
            <a href="{{ route('dashboard') }}" class="btn-ghost">
                <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>

    <section class="app-card mb-5 p-4">
        <form method="GET" action="{{ route('admin.reservations.index') }}" class="grid gap-3 md:grid-cols-12">
            <div class="md:col-span-6">
                <label for="q" class="label">Pencarian</label>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted/60" />
                    <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Anggota atau judul buku" class="input pl-10">
                </div>
            </div>
            <div class="flex items-end gap-2 md:col-span-1">
                <button type="submit" class="btn-primary h-[42px] w-full" aria-label="Terapkan filter">
                    <x-icon name="filter" class="h-4 w-4" />
                </button>
            </div>
        </form>
    </section>

    @if ($reservations->isEmpty())
        <div class="app-card">
            <x-empty-state icon="clock" title="Belum ada reservasi aktif" text="Tidak ada antrian reservasi buku saat ini." />
        </div>
    @else
        <div class="table-shell">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Anggota</th>
                            <th>Buku</th>
                            <th>Status</th>
                            <th>Dipesan</th>
                            <th>Kadaluarsa</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reservations as $reservation)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <x-avatar :user="$reservation->user" size="h-8 w-8" text="text-[10px]" />
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold text-cream truncate">{{ $reservation->user->name }}</p>
                                            <p class="text-[11px] text-muted">{{ $reservation->user->username }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-cream truncate">{{ $reservation->book->title }}</p>
                                        <p class="text-[11px] text-muted">{{ $reservation->book->author }}</p>
                                    </div>
                                </td>
                                <td><span class="badge {{ $reservation->statusClass() }}">{{ $reservation->statusLabel() }}</span></td>
                                <td class="text-[11px] text-muted">{{ $reservation->reserved_at->format('d M Y') }}</td>
                                <td class="text-[11px] text-muted">{{ $reservation->expires_at?->format('d M Y') ?? '—' }}</td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('admin.reservations.cancel', $reservation) }}" data-confirm="Batalkan reservasi ini?" data-confirm-title="Batalkan Reservasi">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="icon-btn !h-8 !w-8 hover:!border-danger/40 hover:!text-danger" title="Batalkan" aria-label="Batalkan reservasi">
                                            <x-icon name="x" class="h-3.5 w-3.5" />
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="px-4">{{ $reservations->links() }}</div>
    @endif
@endsection
