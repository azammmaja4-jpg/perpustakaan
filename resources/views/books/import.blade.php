@extends('layouts.app')

@section('title', 'Impor Buku dari CSV')

@section('content')
    <x-page-header title="Impor Katalog Buku" subtitle="Unggah file CSV untuk menambahkan banyak buku sekaligus ke koleksi perpustakaan.">
        <x-slot:breadcrumb>
            <a href="{{ route('admin.books.index') }}" class="breadcrumb-link">Manajemen Buku</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Impor CSV</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <a href="{{ route('admin.books.index') }}" class="btn-ghost">
                <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
            </a>
            <a href="{{ route('admin.books.export') }}" class="btn-primary">
                <x-icon name="download" class="h-4 w-4" /> Ekspor Katalog
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_400px]">
        <form method="POST" action="{{ route('admin.books.import') }}" enctype="multipart/form-data" class="app-card p-5 sm:p-6" data-loading>
            @csrf

            <div>
                <label for="file" class="label">File CSV <span class="text-danger">*</span></label>
                <input id="file" name="file" type="file" accept=".csv,.txt" required class="input @error('file') input-error @enderror">
                @error('file')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="mt-5 rounded-xl border border-white/5 bg-white/[0.02] p-4">
                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">Format Kolom CSV</p>
                <table class="mt-2 w-full text-sm text-cream border-collapse">
                    <thead>
                        <tr class="border-b border-white/5">
                            <th class="text-left pb-2 text-muted">Kolom</th>
                            <th class="text-left pb-2 text-muted">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-rose">kategori</td>
                            <td class="py-2 text-[11px] text-muted">Nama kategori yang sudah ada (wajib).</td>
                        </tr>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-rose">judul</td>
                            <td class="py-2 text-[11px] text-muted">Judul buku (wajib).</td>
                        </tr>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-muted">pengarang</td>
                            <td class="py-2 text-[11px] text-muted">Nama pengarang.</td>
                        </tr>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-muted">isbn</td>
                            <td class="py-2 text-[11px] text-muted">ISBN-10 atau ISBN-13 (opsional, harus unik).</td>
                        </tr>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-muted">penerbit</td>
                            <td class="py-2 text-[11px] text-muted">Nama penerbit.</td>
                        </tr>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-muted">tahun_terbit</td>
                            <td class="py-2 text-[11px] text-muted">Tahun terbit buku.</td>
                        </tr>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-muted">harga</td>
                            <td class="py-2 text-[11px] text-muted">Harga buku untuk dasar ganti rugi.</td>
                        </tr>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-muted">stok</td>
                            <td class="py-2 text-[11px] text-muted">Total jumlah eksemplar.</td>
                        </tr>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-muted">stok_tersedia</td>
                            <td class="py-2 text-[11px] text-muted">Eksemplar yang tersedia untuk dipinjam.</td>
                        </tr>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-muted">deskripsi</td>
                            <td class="py-2 text-[11px] text-muted">Deskripsi singkat buku.</td>
                        </tr>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-muted">url_referensi</td>
                            <td class="py-2 text-[11px] text-muted">URL referensi Open Library atau sumber lain.</td>
                        </tr>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-muted">status</td>
                            <td class="py-2 text-[11px] text-muted">active, inactive, atau lost (default: active).</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-6 rounded-xl border border-warning/15 bg-warning/5 p-4 text-xs leading-relaxed text-warning">
                <div class="flex items-start gap-2">
                    <x-icon name="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                    <div>
                        <p class="font-semibold text-cream">Penting sebelum diimpor</p>
                        <ul class="mt-1 space-y-1">
                            <li>Pastikan nama kategori pada file sudah ada di manajemen kategori.</li>
                            <li>ISBN yang duplikasi akan menyebabkan baris dilewati.</li>
                            <li>Ubah jumlah stok secara hati-hati; stok tidak boleh lebih kecil dari buku yang sedang dipinjam.</li>
                            <li>Ulas pesan peringatan setelah impor untuk mengetahui baris yang dilewati.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-2 border-t border-white/5 pt-4">
                <a href="{{ route('admin.books.index') }}" class="btn-ghost">Batal</a>
                <button type="submit" class="btn-primary" data-submit-button>
                    <x-icon name="upload" class="h-4 w-4" /> Impor Buku
                </button>
            </div>
        </form>

        <aside class="h-fit space-y-4 lg:sticky lg:top-24">
            <section class="app-card p-5">
                <h2 class="font-display text-base font-semibold text-cream">Contoh Isi CSV</h2>
                <div class="mt-3 font-mono text-xs text-cream/80 bg-white/[0.02] rounded-xl p-3 overflow-x-auto">
kategori,judul,pengarang,isbn,penerbit,tahun_terbit,harga,stok,stok_tersedia,deskripsi,url_referensi,status<br>
Fiksi,&quot;Laskar Pelangi&quot;,&quot;Andrea Hirata&quot;,&quot;9786028987001&quot;,&quot;Bentang Pustaka&quot;,2005,75000,5,5,&quot;Cerita kehidupan di Belitung&quot;,&quot;https://openlibrary.org/...&quot;,active<br>
Non-Fiksi,&quot;Sapiens&quot;,&quot;Yuval Noah Harari&quot;,&quot;9780062316097&quot;,&quot;Harper&quot;,2011,120000,3,2,&quot;Sejarah umat manusia&quot;,&quot;https://openlibrary.org/...&quot;,active
                </div>
                <a href="{{ route('admin.books.export') }}" class="btn-primary btn-sm mt-3 w-full">
                    <x-icon name="download" class="h-3.5 w-3.5" /> Unduh Template Ekspor
                </a>
            </section>
        </aside>
    </div>
@endsection
