@extends('layouts.app')

@section('title', 'Kategori Buku')

@section('content')
    <x-page-header title="Kategori Buku" subtitle="Kelola klasifikasi koleksi perpustakaan. Kategori yang masih digunakan tidak dapat dihapus.">
        <x-slot:breadcrumb>
            <a href="{{ route('dashboard') }}" class="breadcrumb-link">Dashboard</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Kategori</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <a href="{{ route('admin.categories.create') }}" class="btn-primary">
                <x-icon name="plus" class="h-4 w-4" /> Tambah Kategori
            </a>
        </x-slot:actions>
    </x-page-header>

    <section class="app-card mb-5 p-4">
        <form method="GET" action="{{ route('admin.categories.index') }}" class="flex flex-col gap-3 sm:flex-row">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted/60" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama kategori..." class="input pl-10">
            </div>
            <button type="submit" class="btn-primary">Cari</button>
            @if (request()->filled('q'))
                <a href="{{ route('admin.categories.index') }}" class="btn-ghost">Reset</a>
            @endif
        </form>
    </section>

    <section class="table-shell">
        @if ($categories->isEmpty())
            <x-empty-state icon="tags" :title="request()->filled('q') ? 'Kategori tidak ditemukan' : 'Belum ada kategori'" :text="request()->filled('q') ? 'Coba kata kunci lain.' : 'Tambahkan kategori pertama untuk mengelompokkan koleksi.'">
                <a href="{{ route('admin.categories.create') }}" class="btn-primary">Tambah Kategori</a>
            </x-empty-state>
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama Kategori</th>
                            <th>Slug</th>
                            <th>Deskripsi</th>
                            <th>Buku</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-lg border border-accent/20 bg-primary/30 text-rose">
                                            <x-icon name="tags" class="h-4 w-4" />
                                        </span>
                                        <span class="font-medium text-cream">{{ $category->name }}</span>
                                    </div>
                                </td>
                                <td class="font-mono text-[11px] text-muted">{{ $category->slug }}</td>
                                <td class="max-w-[340px]">
                                    <p class="line-clamp-2 text-[12px] text-muted">{{ $category->description ?: '—' }}</p>
                                </td>
                                <td>
                                    <span class="badge {{ $category->books_count > 0 ? 'badge-info' : 'badge-muted' }}">{{ $category->books_count }} buku</span>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.categories.edit', $category) }}" class="icon-btn !h-8 !w-8" title="Edit" aria-label="Edit kategori">
                                            <x-icon name="pencil" class="h-3.5 w-3.5" />
                                        </a>
                                        @if ($category->books_count > 0)
                                            <button type="button" class="icon-btn !h-8 !w-8 cursor-not-allowed opacity-40" disabled title="Masih digunakan oleh buku" aria-label="Tidak dapat dihapus">
                                                <x-icon name="ban" class="h-3.5 w-3.5" />
                                            </button>
                                        @else
                                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Hapus kategori “{{ $category->name }}”? Tindakan ini tidak dapat dibatalkan." data-confirm-title="Hapus kategori">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="icon-btn !h-8 !w-8 hover:!border-danger/40 hover:!text-danger" title="Hapus" aria-label="Hapus kategori">
                                                    <x-icon name="trash" class="h-3.5 w-3.5" />
                                                </button>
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

        <div class="px-4">{{ $categories->links() }}</div>
    </section>
@endsection
