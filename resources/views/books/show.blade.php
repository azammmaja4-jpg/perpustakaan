@extends('layouts.app')

@section('title', $book->title)

@section('content')
    <x-page-header :title="$book->title" :subtitle="$book->author">
        <x-slot:breadcrumb>
            <a href="{{ route('admin.books.index') }}" class="breadcrumb-link">Manajemen Buku</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="max-w-[220px] truncate">{{ $book->title }}</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <a href="{{ route('admin.books.index') }}" class="btn-ghost">
                <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
            </a>
            <a href="{{ route('catalog.show', $book) }}" class="btn-ghost">
                <x-icon name="eye" class="h-4 w-4" /> Katalog
            </a>
            <a href="{{ route('admin.books.edit', $book) }}" class="btn-primary">
                <x-icon name="pencil" class="h-4 w-4" /> Edit Buku
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[280px_1fr]">
        <div class="space-y-4">
            <div class="app-card overflow-hidden p-3">
                <x-book-cover :book="$book" class="aspect-[2/3] w-full" />
            </div>

            <div class="app-card p-4">
                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">Ringkasan Stok</p>
                <div class="mt-3 grid grid-cols-2 gap-3">
                    <div class="rounded-lg border border-white/5 bg-white/[0.02] p-3">
                        <p class="text-[10px] uppercase tracking-wider text-muted">Tersedia</p>
                        <p class="mt-1 font-display text-xl font-semibold text-cream">{{ $book->available_stock }}</p>
                    </div>
                    <div class="rounded-lg border border-white/5 bg-white/[0.02] p-3">
                        <p class="text-[10px] uppercase tracking-wider text-muted">Total</p>
                        <p class="mt-1 font-display text-xl font-semibold text-cream">{{ $book->stock }}</p>
                    </div>
                </div>
                <div class="mt-3 flex flex-wrap gap-2">
                    <span class="badge {{ $book->availabilityClass() }}">{{ $book->availabilityLabel() }}</span>
                    <span class="badge badge-muted">{{ $book->category->name }}</span>
                </div>
            </div>

            @if ($book->reference_url)
                <a href="{{ $book->reference_url }}" target="_blank" rel="noopener noreferrer" class="btn-ghost w-full">
                    <x-icon name="external-link" class="h-4 w-4" /> Sumber Metadata
                </a>
            @endif
        </div>

        <div class="space-y-6">
            <section class="app-card p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-rose/70">{{ $book->category->name }}</p>
                        <h1 class="mt-1.5 font-display text-3xl font-semibold tracking-tight text-cream">{{ $book->title }}</h1>
                        <p class="mt-1.5 text-sm text-rose">{{ $book->author }}</p>
                    </div>
                    <span class="badge {{ $book->availabilityClass() }}">{{ $book->availabilityLabel() }}</span>
                </div>

                <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">ISBN</p>
                        <p class="mt-1 font-mono text-sm text-cream">{{ $book->isbn ?? '—' }}</p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Penerbit</p>
                        <p class="mt-1 text-sm text-cream">{{ $book->publisher ?? '—' }}</p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Tahun Terbit</p>
                        <p class="mt-1 text-sm text-cream">{{ $book->publish_year ?? '—' }}</p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Harga / Ganti Rugi</p>
                        <p class="mt-1 text-sm font-semibold text-cream"><x-money :value="$book->price" /></p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Status</p>
                        <p class="mt-1 text-sm text-cream">{{ $book->availabilityLabel() }}</p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Slug</p>
                        <p class="mt-1 truncate font-mono text-[11px] text-cream">{{ $book->slug }}</p>
                    </div>
                </div>

                <div class="mt-6">
                    <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-muted">Deskripsi</h2>
                    <p class="mt-2 text-sm leading-relaxed text-cream/80">{{ $book->description ?: 'Deskripsi belum tersedia.' }}</p>
                </div>
            </section>

            <section class="table-shell">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 px-5 py-4">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-cream">Riwayat Transaksi Buku</h2>
                        <p class="mt-1 text-xs text-muted">Sepuluh transaksi terakhir untuk buku ini.</p>
                    </div>
                    <a href="{{ route('admin.loans.index', ['q' => $book->title]) }}" class="btn-ghost btn-sm">Lihat semua</a>
                </div>

                @if ($book->loanItems->isEmpty())
                    <x-empty-state icon="arrow-left-right" title="Belum ada transaksi" text="Riwayat peminjaman buku ini akan muncul di sini." />
                @else
                    <div class="table-scroll">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Anggota</th>
                                    <th>Kode</th>
                                    <th>Pinjam</th>
                                    <th>Kembali</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($book->loanItems as $item)
                                    <tr>
                                        <td>
                                            <div class="flex items-center gap-2">
                                                <x-avatar :user="$item->loan?->user" size="h-7 w-7" text="text-[10px]" />
                                                <div class="min-w-0">
                                                    <p class="truncate text-xs font-medium text-cream">{{ $item->loan?->user?->name ?? '—' }}</p>
                                                    <p class="truncate text-[10px] text-muted">{{ $item->loan?->user?->username }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="font-mono text-[11px] text-muted">{{ $item->loan?->code }}</td>
                                        <td>{{ $item->loan?->borrowed_at?->format('d M Y') ?? '—' }}</td>
                                        <td>{{ $item->returned_at?->format('d M Y') ?? '—' }}</td>
                                        <td>
                                            <span class="badge {{ $item->status === 'active' ? 'badge-warning' : ($item->status === 'lost' ? 'badge-danger' : 'badge-success') }}">
                                                {{ $item->status === 'active' ? 'Dipinjam' : ($item->status === 'lost' ? 'Hilang' : 'Dikembalikan') }}
                                            </span>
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
