@extends('layouts.app')

@php
    $isAdminMode = $mode === 'admin';
@endphp

@section('title', $isAdminMode ? 'Catat Peminjaman' : 'Pinjam Buku')

@section('content')
    <x-page-header
        :title="$isAdminMode ? 'Catat Peminjaman' : 'Pinjam Buku'"
        :subtitle="$isAdminMode
            ? 'Buat satu transaksi berisi satu atau beberapa buku atas nama anggota. Sistem memvalidasi kuota, stok, dan duplikasi.'
            : 'Pilih satu atau beberapa buku sekaligus. Sistem memeriksa kuota, stok, dan duplikasi secara otomatis.'"
    >
        <x-slot:breadcrumb>
            <a href="{{ $isAdminMode ? route('admin.loans.index') : route('loans.index') }}" class="breadcrumb-link">Peminjaman</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Transaksi Baru</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <a href="{{ $isAdminMode ? route('admin.loans.index') : route('loans.index') }}" class="btn-ghost">
                <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>

    <form
        method="POST"
        action="{{ $action }}"
        class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]"
        data-loan-picker
        data-limit="{{ $limit ?? 5 }}"
        data-mode="{{ $mode }}"
        data-active-count="{{ $activeCount }}"
        data-confirm="Buat transaksi peminjaman untuk buku yang dipilih? Jatuh tempo 7 hari sejak hari ini."
        data-confirm-title="Konfirmasi peminjaman"
    >
        @csrf

        <div class="space-y-6">
            <section class="app-card p-5 sm:p-6">
                @if ($isAdminMode)
                    <div>
                        <label for="user_id" class="label">Anggota <span class="text-danger">*</span></label>
                        <select id="user_id" name="user_id" required class="input @error('user_id') input-error @enderror" data-member-select>
                            <option value="">Pilih anggota aktif</option>
                            @foreach ($members as $member)
                                <option
                                    value="{{ $member->id }}"
                                    data-limit="{{ $member->borrowLimit() }}"
                                    @selected((string) old('user_id') === (string) $member->id)
                                >
                                    {{ $member->name }} — {{ $member->username }} ({{ $member->roleLabel() }}, maks. {{ $member->borrowLimit() }} buku)
                                </option>
                            @endforeach
                        </select>
                        @error('user_id')<p class="field-error">{{ $message }}</p>@enderror
                        @if ($members->isEmpty())
                            <p class="hint text-warning">Belum ada anggota aktif. Tambahkan anggota terlebih dahulu.</p>
                        @endif
                    </div>
                @else
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">Kuota peminjaman</p>
                            <p class="mt-1 font-display text-2xl font-semibold text-cream">
                                {{ $activeCount }} <span class="text-sm font-normal text-muted">/ {{ $limit }} buku aktif</span>
                            </p>
                        </div>
                        <span class="badge {{ $activeCount >= $limit ? 'badge-danger' : 'badge-success' }}">
                            {{ $activeCount >= $limit ? 'Kuota penuh' : ($limit - $activeCount).' buku dapat dipinjam' }}
                        </span>
                    </div>

                    @if ($activeCount >= $limit)
                        <div class="mt-4 rounded-xl border border-danger/20 bg-danger/5 p-3 text-xs leading-relaxed text-danger">
                            Kuota peminjaman aktif Anda sudah penuh. Kembalikan salah satu buku terlebih dahulu untuk meminjam buku baru.
                        </div>
                    @endif
                @endif
            </section>

            <section class="app-card p-5 sm:p-6">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-cream">Pilih Buku</h2>
                        <p class="mt-1 text-xs text-muted">Centang satu atau beberapa buku. Hanya koleksi aktif dengan stok tersedia yang ditampilkan.</p>
                    </div>
                    <span class="badge badge-muted" data-quota-badge>
                        {{ $isAdminMode ? 'Maks. sesuai peran anggota' : 'Maks. '.$limit.' buku' }}
                    </span>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="book-filter" class="label">Cari buku</label>
                        <div class="relative">
                            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted/60" />
                            <input id="book-filter" type="search" placeholder="Judul, pengarang, atau ISBN" class="input pl-10" data-book-filter>
                        </div>
                    </div>
                    <div>
                        <label for="book-category" class="label">Kategori</label>
                        <select id="book-category" class="input" data-book-category>
                            <option value="">Semua kategori</option>
                            @foreach ($books->pluck('category.name', 'category.id')->sort()->unique() as $categoryId => $categoryName)
                                <option value="{{ $categoryId }}">{{ $categoryName }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @error('book')<div class="mt-4 rounded-xl border border-danger/25 bg-danger/5 p-3 text-xs text-danger">{{ $message }}</div>@enderror
                @error('book_ids')<div class="mt-4 rounded-xl border border-danger/25 bg-danger/5 p-3 text-xs text-danger">{{ $message }}</div>@enderror
                @error('book_ids.*')<div class="mt-4 rounded-xl border border-danger/25 bg-danger/5 p-3 text-xs text-danger">{{ $message }}</div>@enderror

                <div class="mt-4 max-h-[460px] space-y-2 overflow-y-auto pr-1" data-book-list>
                    @forelse ($books as $book)
                        <label
                            class="flex cursor-pointer items-center gap-3 rounded-xl border border-white/5 bg-white/[0.02] p-3 transition hover:border-accent/30"
                            data-book-row
                            data-search="{{ mb_strtolower($book->title.' '.$book->author.' '.($book->isbn ?? '')) }}"
                            data-category="{{ $book->category_id }}"
                        >
                            <input
                                type="checkbox"
                                name="book_ids[]"
                                value="{{ $book->id }}"
                                class="h-4 w-4 shrink-0 rounded border-white/20 bg-transparent text-accent focus:ring-accent"
                                data-book-option
                                @checked(in_array($book->id, (array) old('book_ids', [])))
                            >
                            <x-book-cover :book="$book" class="h-14 w-10 shrink-0 rounded-md" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-cream">{{ $book->title }}</p>
                                <p class="truncate text-[11px] text-muted">{{ $book->author }} · {{ $book->category->name }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-[10px] uppercase tracking-wider text-muted">Stok</p>
                                <p class="text-sm font-semibold text-cream">{{ $book->available_stock }}</p>
                            </div>
                        </label>
                    @empty
                        <x-empty-state icon="book-open" title="Tidak ada buku tersedia" text="Semua koleksi sedang dipinjam atau tidak aktif. Coba lagi nanti." />
                    @endforelse

                    <p class="hidden rounded-xl border border-white/5 bg-white/[0.02] p-4 text-center text-xs text-muted" data-book-empty>
                        Tidak ada buku yang cocok dengan filter.
                    </p>
                </div>
            </section>
        </div>

        <aside class="h-fit space-y-4 lg:sticky lg:top-24">
            <section class="app-card p-5">
                <h2 class="font-display text-lg font-semibold text-cream">Ringkasan</h2>

                <div class="mt-4 rounded-xl border border-white/5 bg-white/[0.02] p-4">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-muted">Buku dipilih</span>
                        <span class="font-display text-lg font-semibold text-cream"><span data-selected-count>0</span></span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs">
                        <span class="text-muted">Batas transaksi</span>
                        <span class="font-medium text-cream" data-limit-label>{{ $isAdminMode ? 'Sesuai peran' : $limit.' buku' }}</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs">
                        <span class="text-muted">Masa pinjam</span>
                        <span class="font-medium text-cream">7 hari</span>
                    </div>
                </div>

                <ul class="mt-4 space-y-2 text-[11px] leading-relaxed text-muted" data-selected-list></ul>

                <div class="mt-4 rounded-xl border border-warning/15 bg-warning/5 p-3 text-[11px] leading-relaxed text-warning/90">
                    Denda keterlambatan Rp3.000/hari untuk Pengguna. VVIP dibebaskan dari denda keterlambatan, tetapi tetap wajib ganti rugi buku hilang.
                </div>

                <div class="mt-5 space-y-2">
                    <button type="submit" class="btn-primary w-full" data-submit-button disabled>
                        <x-icon name="check" class="h-4 w-4" /> Simpan Peminjaman
                    </button>
                    <a href="{{ $isAdminMode ? route('admin.loans.index') : route('loans.index') }}" class="btn-ghost w-full">Batal</a>
                </div>
            </section>

            <section class="app-card p-5">
                <h2 class="font-display text-base font-semibold text-cream">Alur Peminjaman</h2>
                <ol class="mt-4 space-y-4">
                    @foreach ([
                        ['Pilih buku', 'Centang semua buku yang ingin dipinjam dalam satu transaksi.'],
                        ['Verifikasi sistem', 'Kuota, stok, dan duplikasi diperiksa di dalam transaksi database.'],
                        ['Serahkan buku', 'Petugas menyerahkan buku sesuai daftar transaksi.'],
                        ['Pengembalian', 'Catat pengembalian atau buku hilang dari halaman detail.'],
                    ] as $index => [$title, $text])
                        <li class="flex gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-accent/20 bg-primary/30 text-[11px] font-semibold text-rose">{{ $index + 1 }}</span>
                            <div>
                                <p class="text-xs font-semibold text-cream">{{ $title }}</p>
                                <p class="mt-0.5 text-[11px] leading-relaxed text-muted">{{ $text }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </aside>
    </form>
@endsection
