@extends('layouts.app')

@section('title', $book->title)

@section('content')
    @php($user = auth()->user())

    <x-page-header :title="$book->title" :subtitle="$book->author">
        <x-slot:breadcrumb>
            <a href="{{ route('catalog.index') }}" class="breadcrumb-link">Katalog</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <a href="{{ route('catalog.index', ['category' => $book->category_id]) }}" class="breadcrumb-link">{{ $book->category->name }}</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="max-w-[220px] truncate">{{ $book->title }}</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <a href="{{ route('catalog.index') }}" class="btn-ghost">
                <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
            </a>
            @if ($user->isAdmin())
                <a href="{{ route('admin.books.edit', $book) }}" class="btn-primary">
                    <x-icon name="pencil" class="h-4 w-4" /> Edit Buku
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[300px_1fr] xl:grid-cols-[340px_1fr]">
        <div>
            <div class="app-card overflow-hidden p-3">
                <x-book-cover :book="$book" class="aspect-[2/3] w-full" />
            </div>

            <div class="app-card mt-4 p-4">
                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">Status Koleksi</p>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <span class="badge {{ $book->availabilityClass() }}">{{ $book->availabilityLabel() }}</span>
                    <span class="badge badge-muted">{{ $book->category->name }}</span>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3 text-xs">
                    <div class="rounded-lg border border-white/5 bg-white/[0.02] p-3">
                        <p class="text-[10px] uppercase tracking-wider text-muted">Tersedia</p>
                        <p class="mt-1 font-display text-xl font-semibold text-cream">{{ $book->available_stock }}</p>
                    </div>
                    <div class="rounded-lg border border-white/5 bg-white/[0.02] p-3">
                        <p class="text-[10px] uppercase tracking-wider text-muted">Total Stok</p>
                        <p class="mt-1 font-display text-xl font-semibold text-cream">{{ $book->stock }}</p>
                    </div>
                </div>
            </div>

            <div class="app-card mt-4 p-4">
                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">Sumber Metadata</p>
                <p class="mt-2 text-[11px] leading-relaxed text-muted">Metadata dan sampul diambil dari Open Library. Sistem hanya menyediakan referensi, bukan salinan buku digital.</p>
                @if ($book->reference_url)
                    <a href="{{ $book->reference_url }}" target="_blank" rel="noopener noreferrer" class="btn-ghost btn-sm mt-3 w-full">
                        <x-icon name="external-link" class="h-3.5 w-3.5" /> Lihat Referensi Asli
                    </a>
                @endif
            </div>
        </div>

        <div class="space-y-6">
            <section class="app-card p-5 sm:p-6">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="badge badge-burgundy">{{ $book->category->name }}</span>
                    <span class="badge {{ $book->availabilityClass() }}">{{ $book->availabilityLabel() }}</span>
                    @if ($book->publish_year)
                        <span class="badge badge-muted">Terbit {{ $book->publish_year }}</span>
                    @endif
                </div>

                <h1 class="mt-4 font-display text-3xl font-semibold leading-tight tracking-tight text-cream sm:text-4xl">{{ $book->title }}</h1>
                <p class="mt-2 text-sm text-rose">{{ $book->author }}</p>

                <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">ISBN</p>
                        <p class="mt-1 font-mono text-sm text-cream">{{ $book->isbn ?? 'Tidak tersedia' }}</p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Penerbit</p>
                        <p class="mt-1 text-sm text-cream">{{ $book->publisher ?? '-' }}</p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Tahun Terbit</p>
                        <p class="mt-1 text-sm text-cream">{{ $book->publish_year ?? '-' }}</p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Harga Buku</p>
                        <p class="mt-1 text-sm font-semibold text-cream"><x-money :value="$book->price" /></p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Kategori</p>
                        <p class="mt-1 text-sm text-cream">{{ $book->category->name }}</p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Ketersediaan</p>
                        <p class="mt-1 text-sm text-cream">{{ $book->available_stock }} dari {{ $book->stock }} eksemplar</p>
                    </div>
                </div>

                <div class="mt-6">
                    <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-muted">Deskripsi</h2>
                    <p class="mt-2 text-sm leading-relaxed text-cream/80">{{ $book->description ?: 'Deskripsi belum tersedia untuk buku ini.' }}</p>
                </div>
            </section>

            @unless ($user->isAdmin())
                <section class="app-card p-5 sm:p-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="font-display text-lg font-semibold text-cream">Ajukan Peminjaman</h2>
                            <p class="mt-1 text-xs leading-relaxed text-muted">
                                Masa pinjam 7 hari. Batas aktif {{ $user->borrowLimit() }} buku.
                                @if ($user->isVvip())
                                    Anda bebas denda keterlambatan sebagai anggota VVIP.
                                @else
                                    Denda keterlambatan Rp3.000 per hari.
                                @endif
                            </p>
                        </div>

                        <div class="shrink-0">
                            @if ($alreadyBorrowed)
                                <span class="badge badge-warning"><x-icon name="clock" class="h-3 w-3" /> Sedang Anda pinjam</span>
                            @elseif ($activeReservation?->isFulfilled())
                                <div class="text-right">
                                    <span class="badge badge-success"><x-icon name="circle-check" class="h-3 w-3" /> Siap Diambil</span>
                                    @if ($activeCount < $user->borrowLimit())
                                        <form method="POST" action="{{ route('loans.store') }}" class="mt-2" data-confirm="Pinjam “{{ $book->title }}”? Reservasi Anda akan diklaim otomatis." data-confirm-title="Konfirmasi Peminjaman">
                                            @csrf
                                            <input type="hidden" name="book_id" value="{{ $book->id }}">
                                            <button type="submit" class="btn-primary btn-sm">
                                                <x-icon name="book-open" class="h-4 w-4" /> Pinjam Sekarang
                                            </button>
                                        </form>
                                    @else
                                        <p class="mt-1 text-[10px] text-muted">Kuota pinjaman penuh. Batalkan pinjaman lain untuk mengklaim reservasi.</p>
                                    @endif
                                    <form method="POST" action="{{ route('reservations.destroy', $activeReservation) }}" class="mt-2" data-confirm="Batalkan reservasi untuk “{{ $book->title }}”?" data-confirm-title="Batalkan Reservasi">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ghost btn-sm">Batalkan Reservasi</button>
                                    </form>
                                </div>
                            @elseif ($activeReservation)
                                <div class="text-right">
                                    <span class="badge badge-info"><x-icon name="clock" class="h-3 w-3" /> Reservasi Aktif</span>
                                    <form method="POST" action="{{ route('reservations.destroy', $activeReservation) }}" class="mt-2" data-confirm="Batalkan reservasi untuk “{{ $book->title }}”?" data-confirm-title="Batalkan Reservasi">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ghost btn-sm">Batalkan Reservasi</button>
                                    </form>
                                </div>
                            @elseif ($heldByOther)
                                <div class="text-right">
                                    <button type="button" class="btn-ghost" disabled>Direservasi anggota lain</button>
                                    <form method="POST" action="{{ route('reservations.store', $book) }}" class="mt-2" data-confirm="Reservasi “{{ $book->title }}”? Anda akan masuk antrean dan diberi tahu ketika tersedia." data-confirm-title="Konfirmasi Reservasi">
                                        @csrf
                                        <button type="submit" class="btn-primary btn-sm">
                                            <x-icon name="clock" class="h-4 w-4" /> Antre Reservasi
                                        </button>
                                    </form>
                                </div>
                            @elseif ($book->status !== 'active' || $book->available_stock < 1)
                                <form method="POST" action="{{ route('reservations.store', $book) }}" data-confirm="Reservasi “{{ $book->title }}”? Anda akan mendapat notifikasi ketika buku tersedia." data-confirm-title="Konfirmasi Reservasi">
                                    @csrf
                                    <button type="submit" class="btn-primary">
                                        <x-icon name="clock" class="h-4 w-4" /> Buat Reservasi
                                    </button>
                                </form>
                            @elseif ($activeCount >= $user->borrowLimit())
                                <div class="text-right">
                                    <button type="button" class="btn-ghost" disabled>Batas tercapai</button>
                                    <p class="mt-1 text-[10px] text-muted">{{ $activeCount }} / {{ $user->borrowLimit() }} aktif</p>
                                </div>
                            @else
                                <form method="POST" action="{{ route('loans.store') }}" data-confirm="Pinjam “{{ $book->title }}”? Jatuh tempo 7 hari sejak hari ini." data-confirm-title="Konfirmasi peminjaman">
                                    @csrf
                                    <input type="hidden" name="book_id" value="{{ $book->id }}">
                                    <button type="submit" class="btn-primary">
                                        <x-icon name="book-open" class="h-4 w-4" /> Pinjam Buku
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </section>
            @endunless

            <section>
                <div class="mb-4 flex items-end justify-between">
                    <h2 class="section-title">Buku Serupa</h2>
                    <a href="{{ route('catalog.index', ['category' => $book->category_id]) }}" class="text-[11px] text-rose hover:underline">Lihat kategori</a>
                </div>

                @if ($related->isEmpty())
                    <div class="app-card">
                        <x-empty-state icon="book-open" title="Belum ada buku serupa" text="Koleksi lain pada kategori ini belum tersedia." />
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                        @foreach ($related as $relatedBook)
                            <a href="{{ route('catalog.show', $relatedBook) }}" class="app-card group overflow-hidden transition hover:-translate-y-0.5 hover:border-accent/30">
                                <x-book-cover :book="$relatedBook" class="h-44 w-full rounded-none border-0" />
                                <div class="p-3">
                                    <p class="line-clamp-2 text-xs font-semibold text-cream">{{ $relatedBook->title }}</p>
                                    <p class="mt-1 truncate text-[10px] text-muted">{{ $relatedBook->author }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
