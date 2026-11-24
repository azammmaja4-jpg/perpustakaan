@php
    $member = $member ?? null;
    $isEdit = (bool) $member;
@endphp

<div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
    <div class="space-y-5">
        <section class="app-card p-5 sm:p-6">
            <div class="mb-5 flex items-center gap-2">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg border border-accent/20 bg-primary/30 text-rose">
                    <x-icon name="user" class="h-4 w-4" />
                </span>
                <div>
                    <h2 class="font-display text-lg font-semibold text-cream">Identitas Anggota</h2>
                    <p class="text-[11px] text-muted">Data utama untuk login dan profil.</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', $member?->name) }}" required maxlength="255" class="input @error('name') input-error @enderror" placeholder="Nama lengkap anggota">
                    @error('name')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="username" class="label">Username <span class="text-danger">*</span></label>
                    <input id="username" name="username" type="text" value="{{ old('username', $member?->username) }}" required minlength="3" maxlength="50" class="input @error('username') input-error @enderror" placeholder="huruf, angka, - atau _">
                    @error('username')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="email" class="label">Email <span class="text-danger">*</span></label>
                    <input id="email" name="email" type="email" value="{{ old('email', $member?->email) }}" required maxlength="255" class="input @error('email') input-error @enderror" placeholder="nama@email.com">
                    @error('email')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="role" class="label">Role <span class="text-danger">*</span></label>
                    <select id="role" name="role" required class="input @error('role') input-error @enderror">
                        @foreach (\App\Models\User::ROLES as $value => $label)
                            <option value="{{ $value }}" @selected(old('role', $member?->role ?? 'pengguna') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('role')<p class="field-error">{{ $message }}</p>@enderror
                    <p class="hint">VVIP: maks. 5 buku & bebas denda keterlambatan. Pengguna: maks. 2 buku.</p>
                </div>

                <div>
                    <label for="status" class="label">Status Akun <span class="text-danger">*</span></label>
                    <select id="status" name="status" required class="input @error('status') input-error @enderror">
                        <option value="active" @selected(old('status', $member?->status ?? 'active') === 'active')>Aktif</option>
                        <option value="inactive" @selected(old('status', $member?->status) === 'inactive')>Nonaktif</option>
                    </select>
                    @error('status')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="phone" class="label">Nomor Telepon</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone', $member?->phone) }}" maxlength="30" class="input @error('phone') input-error @enderror" placeholder="08xx">
                    @error('phone')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="address" class="label">Alamat</label>
                    <textarea id="address" name="address" rows="2" maxlength="1000" class="input @error('address') input-error @enderror" placeholder="Alamat domisili...">{{ old('address', $member?->address) }}</textarea>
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
                    <h2 class="font-display text-lg font-semibold text-cream">{{ $isEdit ? 'Ganti Password' : 'Password Akun' }}</h2>
                    <p class="text-[11px] text-muted">{{ $isEdit ? 'Biarkan kosong jika tidak ingin mengubah password.' : 'Minimal 8 karakter.' }}</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="password" class="label">Password {{ $isEdit ? '' : '*' }}</label>
                    <input id="password" name="password" type="password" {{ $isEdit ? '' : 'required' }} autocomplete="new-password" class="input @error('password') input-error @enderror" placeholder="{{ $isEdit ? 'Kosongkan jika tetap' : 'Minimal 8 karakter' }}">
                    @error('password')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password_confirmation" class="label">Konfirmasi Password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="input" placeholder="Ulangi password">
                </div>
            </div>
        </section>
    </div>

    <div class="space-y-5">
        <section class="app-card p-5">
            <h2 class="font-display text-lg font-semibold text-cream">Foto Profil</h2>
            <div class="mt-4 flex items-center gap-4">
                @if ($member?->avatar_path)
                    <img src="{{ asset('storage/'.$member->avatar_path) }}" alt="Foto {{ $member->name }}" class="h-16 w-16 rounded-full border border-white/10 object-cover">
                @else
                    <div class="flex h-16 w-16 items-center justify-center rounded-full border border-accent/25 bg-gradient-to-br from-primary to-secondary font-display text-lg text-cream">
                        {{ $member?->initials() ?? 'AZ' }}
                    </div>
                @endif
                <div class="min-w-0 flex-1">
                    <label for="avatar" class="label">Unggah Foto</label>
                    <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="input file:mr-3 file:rounded-md file:border-0 file:bg-primary file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-cream @error('avatar') input-error @enderror">
                    @error('avatar')<p class="field-error">{{ $message }}</p>@enderror
                    <p class="hint">JPG, PNG, WEBP. Maks. 2 MB.</p>
                </div>
            </div>
        </section>

        @if ($isEdit)
            <section class="app-card p-5">
                <h2 class="font-display text-lg font-semibold text-cream">Ringkasan</h2>
                <div class="mt-3 space-y-2 text-[11px]">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-muted">Total pinjaman</span>
                        <span class="font-semibold text-cream">{{ $member->loans()->count() }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-muted">Denda belum dibayar</span>
                        <span class="font-semibold text-cream"><x-money :value="$member->fines()->unpaid()->sum('amount')" /></span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-muted">Terdaftar</span>
                        <span class="font-medium text-cream">{{ $member->created_at->format('d M Y') }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-muted">Login terakhir</span>
                        <span class="font-medium text-cream">{{ $member->last_login_at?->format('d M Y H:i') ?? 'Belum pernah' }}</span>
                    </div>
                </div>
            </section>
        @endif
    </div>
</div>

<div class="mt-6 flex flex-wrap justify-end gap-2 border-t border-white/5 pt-4">
    <a href="{{ route('admin.members.index') }}" class="btn-ghost">Batal</a>
    <button type="submit" class="btn-primary">
        <x-icon name="check" class="h-4 w-4" /> {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Anggota' }}
    </button>
</div>
