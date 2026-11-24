@extends('layouts.app')

@section('title', 'Katalog Buku')

@section('content')
    @php($user = auth()->user())

    <x-page-header
        title="Katalog Perpustakaan"
        subtitle="Telusuri koleksi berdasarkan judul, pengarang, ISBN, kategori, dan ketersediaan."
    >
        <x-slot:breadcrumb>
            <span class="text-cream/80">Katalog</span>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Semua Koleksi</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <span class="badge badge-info">{{ number_format($books->total(), 0, ',', '.') }} buku ditemukan</span>
            @unless ($user->isAdmin())
                <span class="badge badge-muted">{{ $activeCount }} / {{ $user->borrowLimit() }} pinjaman aktif</span>
                <a href="{{ route('loans.create') }}" class="btn-primary">
                    <x-icon name="plus" class="h-4 w-4" /> Pinjam Banyak Buku
                </a>
            @endunless
            <button type="button" class="btn-ghost" data-modal-open="barcode-modal" title="Pindai barcode ISBN" aria-label="Pindai barcode ISBN">
                <x-icon name="scan-line" class="h-4 w-4" />
            </button>
        </x-slot:actions>
    </x-page-header>

    <section class="app-card mb-6 p-4">
        <form method="GET" action="{{ route('catalog.index') }}" class="grid gap-3 md:grid-cols-12">
            <input type="hidden" name="view" value="{{ $view }}">

            <div class="md:col-span-4">
                <label for="q" class="label">Pencarian</label>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted/60" />
                    <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Judul, pengarang, atau ISBN" class="input pl-10">
                </div>
            </div>

            <div class="md:col-span-3">
                <label for="category" class="label">Kategori</label>
                <select id="category" name="category" class="input">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="input">
                    <option value="">Semua status</option>
                    <option value="tersedia" @selected(($filters['status'] ?? '') === 'tersedia')>Tersedia</option>
                    <option value="dipinjam" @selected(($filters['status'] ?? '') === 'dipinjam')>Sedang dipinjam</option>
                    <option value="habis" @selected(($filters['status'] ?? '') === 'habis')>Stok habis</option>
                    <option value="hilang" @selected(($filters['status'] ?? '') === 'hilang')>Hilang</option>
                    <option value="nonaktif" @selected(($filters['status'] ?? '') === 'nonaktif')>Tidak aktif</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="sort" class="label">Urutkan</label>
                <select id="sort" name="sort" class="input">
                    <option value="terbaru" @selected(($filters['sort'] ?? 'terbaru') === 'terbaru')>Terbaru</option>
                    <option value="judul" @selected(($filters['sort'] ?? '') === 'judul')>Judul A–Z</option>
                    <option value="populer" @selected(($filters['sort'] ?? '') === 'populer')>Paling populer</option>
                </select>
            </div>

            <div class="flex items-end gap-2 md:col-span-1">
                <button type="submit" class="btn-primary h-[42px] w-full md:w-auto" aria-label="Terapkan filter">
                    <x-icon name="filter" class="h-4 w-4" />
                </button>
            </div>
        </form>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-white/5 pt-3">
            <div class="flex flex-wrap items-center gap-2 text-[11px] text-muted">
                @if (! empty($filters['q']))
                    <span class="badge badge-muted">Kata kunci: {{ $filters['q'] }}</span>
                @endif
                @if (! empty($filters['status']))
                    <span class="badge badge-muted">Status: {{ ucfirst($filters['status']) }}</span>
                @endif
                @if (! empty($filters['category']) || ! empty($filters['q']) || ! empty($filters['status']))
                    <a href="{{ route('catalog.index', ['view' => $view]) }}" class="text-rose hover:underline">Reset filter</a>
                @else
                    <span>Menampilkan seluruh koleksi aktif.</span>
                @endif
            </div>

            <div class="flex items-center gap-1 rounded-lg border border-white/10 bg-white/[0.03] p-1">
                <a href="{{ request()->fullUrlWithQuery(['view' => 'grid']) }}" class="inline-flex h-7 w-7 items-center justify-center rounded-md {{ $view === 'grid' ? 'bg-primary/70 text-cream' : 'text-muted hover:text-cream' }}" title="Tampilan grid" aria-label="Tampilan grid">
                    <x-icon name="grid" class="h-3.5 w-3.5" />
                </a>
                <a href="{{ request()->fullUrlWithQuery(['view' => 'list']) }}" class="inline-flex h-7 w-7 items-center justify-center rounded-md {{ $view === 'list' ? 'bg-primary/70 text-cream' : 'text-muted hover:text-cream' }}" title="Tampilan list" aria-label="Tampilan list">
                    <x-icon name="list" class="h-3.5 w-3.5" />
                </a>
            </div>
        </div>
    </section>

    @if ($books->isEmpty())
        <div class="app-card">
            <x-empty-state icon="search" title="Buku tidak ditemukan" text="Coba kata kunci lain, ubah kategori, atau reset filter pencarian.">
                <a href="{{ route('catalog.index') }}" class="btn-ghost">Reset pencarian</a>
            </x-empty-state>
        </div>
    @elseif ($view === 'grid')
        <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4">
            @foreach ($books as $book)
                <article class="app-card group flex flex-col overflow-hidden transition duration-300 hover:-translate-y-1 hover:border-accent/30 hover:shadow-glow">
                    <a href="{{ route('catalog.show', $book) }}" class="relative block">
                        <x-book-cover :book="$book" class="h-56 w-full rounded-none border-0" />
                        <span class="absolute left-2.5 top-2.5 badge {{ $book->availabilityClass() }} backdrop-blur">{{ $book->availabilityLabel() }}</span>
                    </a>
                    <div class="flex flex-1 flex-col p-4">
                        <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-rose/70">{{ $book->category->name }}</p>
                        <a href="{{ route('catalog.show', $book) }}" class="mt-1.5 line-clamp-2 text-sm font-semibold leading-snug text-cream transition group-hover:text-rose">{{ $book->title }}</a>
                        <p class="mt-1 truncate text-[11px] text-muted">{{ $book->author }}</p>

                        <div class="mt-3 flex items-center justify-between text-[11px]">
                            <span class="text-muted">Stok <span class="font-semibold text-cream">{{ $book->available_stock }}</span>/{{ $book->stock }}</span>
                            <x-money :value="$book->price" class="font-semibold text-cream" />
                        </div>

                        <div class="mt-4 flex items-center gap-2 border-t border-white/5 pt-3">
                            <a href="{{ route('catalog.show', $book) }}" class="btn-ghost btn-sm flex-1">Detail</a>
                            @if ($user->isAdmin())
                                <a href="{{ route('admin.books.edit', $book) }}" class="icon-btn !h-8 !w-8" title="Edit buku" aria-label="Edit buku">
                                    <x-icon name="pencil" class="h-3.5 w-3.5" />
                                </a>
                            @elseif (in_array($book->id, $heldBookIds, true))
                                <form method="POST" action="{{ route('reservations.store', $book) }}" class="flex-1" data-confirm="Reservasi “{{ $book->title }}”? Anda akan masuk antrean." data-confirm-title="Konfirmasi Reservasi">
                                    @csrf
                                    <button type="submit" class="btn-primary btn-sm w-full">Antre</button>
                                </form>
                            @elseif ($book->status === 'active' && $book->available_stock > 0 && (in_array($book->id, $myHeldBookIds, true) || $activeCount < $user->borrowLimit()))
                                <form method="POST" action="{{ route('loans.store') }}" class="flex-1" data-confirm="Pinjam “{{ $book->title }}”? Jatuh tempo 7 hari sejak hari ini." data-confirm-title="Konfirmasi peminjaman">
                                    @csrf
                                    <input type="hidden" name="book_id" value="{{ $book->id }}">
                                    <button type="submit" class="btn-primary btn-sm w-full">{{ in_array($book->id, $myHeldBookIds, true) ? 'Ambil Reservasi' : 'Pinjam' }}</button>
                                </form>
                            @elseif ($book->status === 'active' && $book->available_stock === 0)
                                <form method="POST" action="{{ route('reservations.store', $book) }}" class="flex-1" data-confirm="Reservasi “{{ $book->title }}”? Anda akan diberi tahu ketika tersedia." data-confirm-title="Konfirmasi Reservasi">
                                    @csrf
                                    <button type="submit" class="btn-primary btn-sm w-full">Reservasi</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="table-shell">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Buku</th>
                            <th>Kategori</th>
                            <th>ISBN</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($books as $book)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <x-book-cover :book="$book" class="h-14 w-10 shrink-0 rounded-md" />
                                        <div class="min-w-0">
                                            <a href="{{ route('catalog.show', $book) }}" class="block max-w-[260px] truncate font-medium text-cream hover:text-rose">{{ $book->title }}</a>
                                            <p class="text-[11px] text-muted">{{ $book->author }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $book->category->name }}</td>
                                <td class="font-mono text-[11px] text-muted">{{ $book->isbn ?? '-' }}</td>
                                <td><x-money :value="$book->price" /></td>
                                <td>{{ $book->available_stock }} / {{ $book->stock }}</td>
                                <td><span class="badge {{ $book->availabilityClass() }}">{{ $book->availabilityLabel() }}</span></td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('catalog.show', $book) }}" class="btn-ghost btn-sm">Detail</a>
                                        @if ($user->isAdmin())
                                            <a href="{{ route('admin.books.edit', $book) }}" class="icon-btn !h-8 !w-8" title="Edit" aria-label="Edit">
                                                <x-icon name="pencil" class="h-3.5 w-3.5" />
                                            </a>
                                        @elseif (in_array($book->id, $heldBookIds, true))
                                            <form method="POST" action="{{ route('reservations.store', $book) }}" data-confirm="Reservasi “{{ $book->title }}”? Anda akan masuk antrean." data-confirm-title="Konfirmasi Reservasi">
                                                @csrf
                                                <button type="submit" class="btn-primary btn-sm">Antre</button>
                                            </form>
                                        @elseif ($book->status === 'active' && $book->available_stock > 0 && (in_array($book->id, $myHeldBookIds, true) || $activeCount < $user->borrowLimit()))
                                            <form method="POST" action="{{ route('loans.store') }}" data-confirm="Pinjam “{{ $book->title }}”? Jatuh tempo 7 hari sejak hari ini." data-confirm-title="Konfirmasi peminjaman">
                                                @csrf
                                                <input type="hidden" name="book_id" value="{{ $book->id }}">
                                                <button type="submit" class="btn-primary btn-sm">{{ in_array($book->id, $myHeldBookIds, true) ? 'Ambil Reservasi' : 'Pinjam' }}</button>
                                            </form>
                                        @elseif ($book->status === 'active' && $book->available_stock === 0)
                                            <form method="POST" action="{{ route('reservations.store', $book) }}" data-confirm="Reservasi “{{ $book->title }}”? Anda akan diberi tahu ketika tersedia." data-confirm-title="Konfirmasi Reservasi">
                                                @csrf
                                                <button type="submit" class="btn-primary btn-sm">Reservasi</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="mt-5">{{ $books->links() }}</div>
@endsection
