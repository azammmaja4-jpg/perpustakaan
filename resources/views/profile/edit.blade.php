@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
    <x-page-header title="Profil Saya" subtitle="Perbarui identitas, kontak, foto profil, dan keamanan akun Anda.">
        <x-slot:breadcrumb>
            <a href="{{ route('dashboard') }}" class="breadcrumb-link">Dashboard</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Profil</span>
        </x-slot:breadcrumb>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[320px_1fr]">
        <aside class="space-y-5">
            <section class="app-card p-5">
                <div class="flex flex-col items-center text-center">
                    <x-avatar :user="$user" size="h-20 w-20" text="text-2xl" />
                    <h2 class="mt-3 font-display text-xl font-semibold text-cream">{{ $user->name }}</h2>
                    <p class="mt-0.5 text-[11px] text-muted">{{ $user->email }}</p>
                    <div class="mt-3"><x-role-badge :role="$user->role" /></div>
                </div>

                <div class="mt-5 space-y-2.5 border-t border-white/5 pt-4 text-[11px]">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-muted">Username</span>
                        <span class="font-medium text-cream">@ {{ $user->username }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-muted">Status</span>
                        <span class="badge {{ $user->status === 'active' ? 'badge-success' : 'badge-muted' }}">{{ $user->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-muted">Kuota pinjam</span>
                        <span class="font-medium text-cream">{{ $user->isAdmin() ? 'Kelola koleksi' : $user->borrowLimit().' buku' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-muted">Total pinjaman</span>
                        <span class="font-medium text-cream">{{ $user->loans_count }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-muted">Login terakhir</span>
                        <span class="text-right font-medium text-cream">{{ $user->last_login_at?->format('d M Y H:i') ?? '—' }}</span>
                    </div>
                </div>

                @unless ($user->isAdmin())
                    <a href="{{ route('fines.index') }}" class="btn-ghost btn-sm mt-4 w-full">
                        <x-icon name="receipt" class="h-3.5 w-3.5" /> Lihat Denda Saya
                    </a>
                @endunless
            </section>

            <section class="app-card p-5">
                <h2 class="font-display text-lg font-semibold text-cream">Keamanan</h2>
                <ul class="mt-3 space-y-2 text-[11px] leading-relaxed text-muted">
                    <li class="flex gap-2"><x-icon name="shield-check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-success" /> Password disimpan dengan hash bcrypt/Argon2.</li>
                    <li class="flex gap-2"><x-icon name="shield-check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-success" /> Sesi dilindungi CSRF dan rate limiting login.</li>
                    <li class="flex gap-2"><x-icon name="shield-check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-success" /> Gunakan minimal 8 karakter untuk password baru.</li>
                </ul>
            </section>
        </aside>

        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-6" data-loading>
            @csrf
            @method('PUT')

            <section class="app-card p-5 sm:p-6">
                <div class="mb-5 flex items-center gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg border border-accent/20 bg-primary/30 text-rose">
                        <x-icon name="user" class="h-4 w-4" />
                    </span>
                    <div>
                        <h2 class="font-display text-lg font-semibold text-cream">Data Diri</h2>
                        <p class="text-[11px] text-muted">Informasi yang tampil pada profil dan transaksi.</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="name" class="label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="255" class="input @error('name') input-error @enderror">
                        @error('name')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="username" class="label">Username <span class="text-danger">*</span></label>
                        <input id="username" name="username" type="text" value="{{ old('username', $user->username) }}" required minlength="3" maxlength="50" class="input @error('username') input-error @enderror">
                        @error('username')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="email" class="label">Email <span class="text-danger">*</span></label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" class="input @error('email') input-error @enderror">
                        @error('email')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="phone" class="label">Nomor Telepon</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}" maxlength="30" class="input @error('phone') input-error @enderror" placeholder="08xx">
                        @error('phone')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="avatar" class="label">Foto Profil</label>
                        <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="input file:mr-3 file:rounded-md file:border-0 file:bg-primary file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-cream @error('avatar') input-error @enderror">
                        @error('avatar')<p class="field-error">{{ $message }}</p>@enderror
                        <p class="hint">JPG, PNG, WEBP. Maks. 2 MB.</p>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="address" class="label">Alamat</label>
                        <textarea id="address" name="address" rows="2" maxlength="1000" class="input @error('address') input-error @enderror" placeholder="Alamat domisili...">{{ old('address', $user->address) }}</textarea>
                        @error('address')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="app-card p-5 sm:p-6">
                <div class="mb-5 flex items-center gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg border border-accent/20 bg-primary/30 text-rose">
                        <x-icon name="lock" class="h-4 w-4" />
                    </span>
                    <div>
                        <h2 class="font-display text-lg font-semibold text-cream">Ganti Password</h2>
                        <p class="text-[11px] text-muted">Kosongkan seluruh kolom jika tidak ingin mengganti password.</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="current_password" class="label">Password Saat Ini</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="input @error('current_password') input-error @enderror">
                        @error('current_password')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password" class="label">Password Baru</label>
                        <input id="password" name="password" type="password" autocomplete="new-password" class="input @error('password') input-error @enderror">
                        @error('password')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="label">Konfirmasi Password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="input">
                    </div>
                </div>
            </section>

            <div class="flex flex-wrap justify-end gap-2 border-t border-white/5 pt-4">
                <a href="{{ route('dashboard') }}" class="btn-ghost">Batal</a>
                <button type="submit" class="btn-primary" data-submit-button>
                    <x-icon name="check" class="h-4 w-4" /> Simpan Profil
                </button>
            </div>
        </form>
    </div>
@endsection
