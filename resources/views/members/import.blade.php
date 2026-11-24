@extends('layouts.app')

@section('title', 'Impor Anggota dari CSV')

@section('content')
    <x-page-header title="Impor Data Anggota" subtitle="Unggah file CSV untuk menambahkan banyak anggota sekaligus.">
        <x-slot:breadcrumb>
            <a href="{{ route('admin.members.index') }}" class="breadcrumb-link">Manajemen Anggota</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Impor CSV</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <a href="{{ route('admin.members.index') }}" class="btn-ghost">
                <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
            </a>
            <a href="{{ route('admin.members.export') }}" class="btn-primary">
                <x-icon name="download" class="h-4 w-4" /> Ekspor Anggota
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_400px]">
        <form method="POST" action="{{ route('admin.members.import') }}" enctype="multipart/form-data" class="app-card p-5 sm:p-6" data-loading>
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
                            <td class="py-2 font-mono text-[11px] text-rose">nama</td>
                            <td class="py-2 text-[11px] text-muted">Nama lengkap anggota (wajib).</td>
                        </tr>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-rose">username</td>
                            <td class="py-2 text-[11px] text-muted">Nama login unik, huruf/angka/strip/underscore (wajib).</td>
                        </tr>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-rose">email</td>
                            <td class="py-2 text-[11px] text-muted">Email unik (wajib).</td>
                        </tr>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-muted">password</td>
                            <td class="py-2 text-[11px] text-muted">Password minimal 8 karakter. Kosongkan untuk menggunakan default <code>Library#2026</code>.</td>
                        </tr>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-muted">role</td>
                            <td class="py-2 text-[11px] text-muted">admin, vvip, atau pengguna (default: pengguna).</td>
                        </tr>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-muted">status</td>
                            <td class="py-2 text-[11px] text-muted">active atau inactive (default: active).</td>
                        </tr>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-muted">telepon</td>
                            <td class="py-2 text-[11px] text-muted">Nomor telepon (opsional).</td>
                        </tr>
                        <tr class="border-b border-white/5">
                            <td class="py-2 font-mono text-[11px] text-muted">alamat</td>
                            <td class="py-2 text-[11px] text-muted">Alamat lengkap (opsional).</td>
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
                            <li>Username dan email harus unik; duplikasi akan dilewati.</li>
                            <li>Role <code>admin</code> hanya boleh diisi oleh administrator utama.</li>
                            <li>Anggota yang sudah memiliki transaksi tidak dapat dihapus, hanya dapat dinonaktifkan.</li>
                            <li>Ulas pesan peringatan setelah impor untuk mengetahui baris yang dilewati.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-2 border-t border-white/5 pt-4">
                <a href="{{ route('admin.members.index') }}" class="btn-ghost">Batal</a>
                <button type="submit" class="btn-primary" data-submit-button>
                    <x-icon name="upload" class="h-4 w-4" /> Impor Anggota
                </button>
            </div>
        </form>

        <aside class="h-fit space-y-4 lg:sticky lg:top-24">
            <section class="app-card p-5">
                <h2 class="font-display text-base font-semibold text-cream">Contoh Isi CSV</h2>
                <div class="mt-3 font-mono text-xs text-cream/80 bg-white/[0.02] rounded-xl p-3 overflow-x-auto">
nama,username,email,password,role,status,telepon,alamat<br>
"Andi Saputra","andi01","andi@example.com","Andi#2026","pengguna","active","08123456789","Jl. Merdeka No. 1, Jakarta"<br>
"Budi Vip","budi01","budi@example.com","Budi#2026","vvip","active","08123456788","Jl. Sudirman No. 2, Jakarta"
                </div>
                <a href="{{ route('admin.members.export') }}" class="btn-primary btn-sm mt-3 w-full">
                    <x-icon name="download" class="h-3.5 w-3.5" /> Unduh Template Ekspor
                </a>
            </section>
        </aside>
    </div>
@endsection
