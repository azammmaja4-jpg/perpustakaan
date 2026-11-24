@extends('layouts.app')

@section('title', 'Manajemen Buku')

@section('content')
    <x-page-header
        title="Manajemen Buku"
        subtitle="Kelola seluruh koleksi, stok, harga, sampul, dan status buku perpustakaan."
    >
        <x-slot:breadcrumb>
            <a href="{{ route('dashboard') }}" class="breadcrumb-link">Dashboard</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Manajemen Buku</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <a href="{{ route('admin.categories.index') }}" class="btn-ghost">
                <x-icon name="tags" class="h-4 w-4" /> Kategori
            </a>
            <a href="{{ route('admin.books.create') }}" class="btn-primary">
                <x-icon name="plus" class="h-4 w-4" /> Tambah Buku
            </a>
            <a href="{{ route('admin.books.import-view') }}" class="btn-ghost">
                <x-icon name="upload" class="h-4 w-4" /> Impor CSV
            </a>
        </x-slot:actions>
    </x-page-header>

    <section class="app-card mb-5 p-4">
        <form method="GET" action="{{ route('admin.books.index') }}" class="grid gap-3 md:grid-cols-12">
            <div class="md:col-span-4">
                <label for="q" class="label">Pencarian</label>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted/60" />
                    <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Judul, pengarang, atau ISBN" class="input pl-10">
                </div>
            </div>

            <div class="md:col-span-3">
                <label for="category" class="label">Kategori</label>
                <select id="category" name="category" class="input">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="input">
                    <option value="">Semua status</option>
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Tidak aktif</option>
                    <option value="lost" @selected(request('status') === 'lost')>Hilang</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="availability" class="label">Stok</label>
                <select id="availability" name="availability" class="input">
                    <option value="">Semua</option>
                    <option value="tersedia" @selected(request('availability') === 'tersedia')>Tersedia</option>
                    <option value="habis" @selected(request('availability') === 'habis')>Habis</option>
                </select>
            </div>

            <div class="flex items-end gap-2 md:col-span-1">
                <button type="submit" class="btn-primary h-[42px] w-full" aria-label="Terapkan filter">
                    <x-icon name="filter" class="h-4 w-4" />
                </button>
                @if (request()->hasAny(['q', 'category', 'status', 'availability']))
                    <a href="{{ route('admin.books.index') }}" class="btn-ghost h-[42px]" aria-label="Reset filter">
                        <x-icon name="refresh" class="h-4 w-4" />
                    </a>
                @endif
            </div>
        </form>
    </section>

    <section class="table-shell">
        @if ($books->isEmpty())
            <x-empty-state icon="library" title="Belum ada buku" text="Tambahkan buku pertama atau ubah filter pencarian Anda.">
                <a href="{{ route('admin.books.create') }}" class="btn-primary">
                    <x-icon name="plus" class="h-4 w-4" /> Tambah Buku
                </a>
            </x-empty-state>
        @else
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
                                            <a href="{{ route('admin.books.show', $book) }}" class="block max-w-[260px] truncate font-medium text-cream hover:text-rose">{{ $book->title }}</a>
                                            <p class="max-w-[260px] truncate text-[11px] text-muted">{{ $book->author }}</p>
                                            <p class="text-[10px] text-muted/70">{{ $book->publish_year ?? '—' }} · {{ $book->loan_items_count }} transaksi</p>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $book->category->name }}</td>
                                <td class="font-mono text-[11px] text-muted">{{ $book->isbn ?? '—' }}</td>
                                <td><x-money :value="$book->price" /></td>
                                <td>
                                    <span class="font-semibold text-cream">{{ $book->available_stock }}</span>
                                    <span class="text-muted">/ {{ $book->stock }}</span>
                                </td>
                                <td><span class="badge {{ $book->availabilityClass() }}">{{ $book->availabilityLabel() }}</span></td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.books.show', $book) }}" class="icon-btn !h-8 !w-8" title="Detail" aria-label="Detail buku">
                                            <x-icon name="eye" class="h-3.5 w-3.5" />
                                        </a>
                                        <a href="{{ route('admin.books.edit', $book) }}" class="icon-btn !h-8 !w-8" title="Edit" aria-label="Edit buku">
                                            <x-icon name="pencil" class="h-3.5 w-3.5" />
                                        </a>
                                        <form method="POST" action="{{ route('admin.books.destroy', $book) }}" data-confirm="Hapus buku “{{ $book->title }}”? Buku dengan transaksi aktif tidak dapat dihapus." data-confirm-title="Hapus buku">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="icon-btn !h-8 !w-8 hover:!border-danger/40 hover:!text-danger" title="Hapus" aria-label="Hapus buku">
                                                <x-icon name="trash" class="h-3.5 w-3.5" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="px-4">{{ $books->links() }}</div>
    </section>
@endsection
