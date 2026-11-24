<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#100D10">
    <title>Masuk · Perpustakaan Azam</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen overflow-x-hidden">
    <div class="relative grid min-h-screen lg:grid-cols-[1.08fr_0.92fr]">
        <section class="relative hidden overflow-hidden border-r border-white/10 lg:flex lg:flex-col">
            <div class="absolute inset-0 bg-gradient-to-br from-[#2b0a12] via-[#581525] to-[#160e12]"></div>
            <div class="absolute -left-32 top-10 h-96 w-96 rounded-full bg-accent/25 blur-[120px]"></div>
            <div class="absolute -right-24 bottom-0 h-[30rem] w-[30rem] rounded-full bg-[#8c2a43]/30 blur-[140px]"></div>
            <div class="absolute inset-0 opacity-[0.15]" style="background-image: radial-gradient(rgba(255,255,255,.5) 1px, transparent 1px); background-size: 26px 26px;"></div>

            <div class="relative z-10 flex items-center gap-3 p-10">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl border border-gold/40 bg-gradient-to-br from-[#6d1b2c] to-[#2a0b12] shadow-[0_0_38px_-8px_rgba(201,163,90,0.55)]">
                    <span class="font-display text-2xl font-bold text-[#ecd49f]">A</span>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.34em] text-rose/90">Perpustakaan</p>
                    <p class="font-display text-xl font-semibold tracking-[0.08em] text-cream">AZAM</p>
                </div>
            </div>

            <div class="relative z-10 flex flex-1 flex-col justify-center px-10 pb-16 xl:px-16">
                <span class="mb-5 inline-flex w-fit items-center gap-2 rounded-full border border-gold/25 bg-black/20 px-3.5 py-1.5 text-[10px] font-semibold uppercase tracking-[0.2em] text-[#e8cf9b] backdrop-blur">
                    <x-icon name="sparkles" class="h-3.5 w-3.5" />
                    Dark Luxury Library
                </span>

                <h1 class="max-w-xl text-balance font-display text-[42px] font-semibold leading-[1.1] tracking-tight text-cream xl:text-[54px]">
                    Membuka Jendela Dunia Melalui
                    <span class="bg-gradient-to-r from-[#efd6a3] via-rose to-[#c2687f] bg-clip-text text-transparent">Literasi.</span>
                </h1>
                <p class="mt-5 max-w-lg text-sm leading-relaxed text-rose/80 xl:text-[15px]">
                    Kelola koleksi, peminjaman, dan denda dalam satu ruang baca digital yang elegan, aman, dan terintegrasi.
                </p>

                <div class="mt-10 grid max-w-lg grid-cols-3 gap-3">
                    <div class="glass-card p-4">
                        <p class="font-display text-2xl font-semibold text-cream">{{ number_format($stats['books'], 0, ',', '.') }}</p>
                        <p class="mt-1 text-[10px] uppercase tracking-[0.16em] text-rose/70">Koleksi</p>
                    </div>
                    <div class="glass-card p-4">
                        <p class="font-display text-2xl font-semibold text-cream">{{ $stats['categories'] }}</p>
                        <p class="mt-1 text-[10px] uppercase tracking-[0.16em] text-rose/70">Kategori</p>
                    </div>
                    <div class="glass-card p-4">
                        <p class="font-display text-2xl font-semibold text-cream">{{ number_format($stats['members'], 0, ',', '.') }}</p>
                        <p class="mt-1 text-[10px] uppercase tracking-[0.16em] text-rose/70">Anggota</p>
                    </div>
                </div>

                <div class="glass-card mt-8 flex max-w-lg items-start gap-3 p-4">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-gold/25 bg-gold/10 text-gold">
                        <x-icon name="book-marked" class="h-4 w-4" />
                    </div>
                    <p class="text-xs leading-relaxed text-rose/75">
                        “Buku adalah jendela dunia. Setiap halaman membawa kita lebih dekat pada kemungkinan yang belum pernah kita bayangkan.”
                    </p>
                </div>
            </div>

            <div class="relative z-10 px-10 pb-8 xl:px-16">
                <div class="flex items-center justify-between text-[10px] uppercase tracking-[0.18em] text-rose/40">
                    <span>Modern Glossy Burgundy</span>
                    <span>Est. 2026</span>
                </div>
            </div>

            <div class="pointer-events-none absolute inset-x-0 bottom-0 z-0 h-64 opacity-80" aria-hidden="true">
                <div class="absolute inset-x-0 bottom-0 h-full bg-gradient-to-t from-[#0b0709] via-[#0b0709]/70 to-transparent"></div>
                @php
                    $shelfColors = ['#7b2338', '#9a344c', '#5a1826', '#b07063', '#41222a', '#8e4a5a', '#6d2435', '#c08a6e'];
                @endphp
                @for ($shelf = 0; $shelf < 2; $shelf++)
                    <div class="absolute inset-x-16 flex items-end gap-1.5 {{ $shelf === 0 ? 'bottom-32' : 'bottom-8' }}" style="height: 92px;">
                        @for ($bookIndex = 0; $bookIndex < 28; $bookIndex++)
                            @php
                                $color = $shelfColors[($bookIndex + $shelf * 3) % count($shelfColors)];
                                $height = 52 + (($bookIndex * 13 + $shelf * 17) % 40);
                                $width = 8 + (($bookIndex * 7) % 9);
                            @endphp
                            <div class="rounded-sm" style="height: {{ $height }}px; width: {{ $width }}px; background: linear-gradient(to top, rgba(0,0,0,.45), {{ $color }}); box-shadow: inset 0 1px 0 rgba(255,255,255,.14);"></div>
                        @endfor
                    </div>
                    <div class="absolute inset-x-10 h-2.5 rounded-sm bg-gradient-to-r from-[#2b161c] via-[#4a262f] to-[#2b161c] {{ $shelf === 0 ? 'bottom-[122px]' : 'bottom-[26px]' }}" style="box-shadow: 0 10px 24px rgba(0,0,0,.55);"></div>
                @endfor
            </div>
        </section>

        <section class="relative flex min-h-screen items-center justify-center px-5 py-10 sm:px-8">
            <div class="absolute inset-x-0 top-0 h-64 bg-gradient-to-b from-primary/20 to-transparent lg:hidden"></div>

            <div class="relative w-full max-w-[420px]">
                <div class="mb-7 flex items-center justify-center gap-3 lg:hidden">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl border border-gold/30 bg-gradient-to-br from-primary to-secondary">
                        <span class="font-display text-xl font-bold text-[#e9cf9c]">A</span>
                    </div>
                    <div>
                        <p class="text-[9px] font-semibold uppercase tracking-[0.3em] text-rose/80">Perpustakaan</p>
                        <p class="font-display text-lg font-semibold tracking-wide text-cream">AZAM</p>
                    </div>
                </div>

                <div class="glass-card relative overflow-hidden p-6 sm:p-8">
                    <div class="absolute -right-16 -top-20 h-44 w-44 rounded-full bg-accent/20 blur-3xl"></div>

                    <div class="relative">
                        <span class="inline-flex items-center gap-2 rounded-full border border-accent/25 bg-accent/10 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-rose">
                            <x-icon name="lock" class="h-3 w-3" />
                            Akses Anggota
                        </span>

                        <h2 class="mt-5 font-display text-[30px] font-semibold leading-tight tracking-tight text-cream">Selamat datang kembali</h2>
                        <p class="mt-2 text-sm leading-relaxed text-muted">
                            Masuk untuk melanjutkan perjalanan literasi Anda di Perpustakaan Azam.
                        </p>

                        @if ($errors->any())
                            <div class="mt-5 rounded-xl border border-danger/30 bg-danger/10 px-4 py-3 text-xs text-[#ffc2ca]">
                                <div class="flex items-start gap-2">
                                    <x-icon name="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                                    <div class="space-y-1">
                                        @foreach ($errors->all() as $error)
                                            <p>{{ $error }}</p>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4" data-loading autocomplete="on">
                            @csrf

                            <div>
                                <label for="username" class="label">Username</label>
                                <div class="relative">
                                    <x-icon name="user" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted/60" />
                                    <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username" placeholder="Masukkan username" class="input pl-10 @error('username') input-error @enderror">
                                </div>
                            </div>

                            <div>
                                <label for="email" class="label">Email</label>
                                <div class="relative">
                                    <x-icon name="mail" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted/60" />
                                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="nama@email.com" class="input pl-10 @error('email') input-error @enderror">
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center justify-between">
                                    <label for="password" class="label">Password</label>
                                    <span class="mb-1.5 text-[10px] text-muted/60">Minimal 8 karakter</span>
                                </div>
                                <div class="relative">
                                    <x-icon name="lock" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted/60" />
                                    <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan password" class="input px-10 @error('password') input-error @enderror">
                                    <button type="button" class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-lg p-1.5 text-muted transition hover:bg-white/5 hover:text-cream" data-password-toggle data-target="password" aria-label="Tampilkan password">
                                        <span data-eye-open><x-icon name="eye" class="h-4 w-4" /></span>
                                        <span data-eye-closed class="hidden"><x-icon name="eye-off" class="h-4 w-4" /></span>
                                    </button>
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-3 pt-1">
                                <label for="remember" class="flex cursor-pointer items-center gap-2 text-xs text-muted">
                                    <input id="remember" name="remember" type="checkbox" value="1" class="checkbox" @checked(old('remember'))>
                                    Ingat saya
                                </label>
                                <span class="text-[11px] text-muted/60">Lupa akses? Hubungi admin</span>
                            </div>

                            <button type="submit" class="btn-primary mt-2 w-full !py-3" data-submit-button>
                                <span data-loading-indicator class="hidden">
                                    <x-icon name="loader" class="h-4 w-4 animate-spin" />
                                </span>
                                <span data-loading-label>Masuk ke Perpustakaan</span>
                                <x-icon name="arrow-up-right" class="h-4 w-4" data-loading-label />
                            </button>
                        </form>

                        <div class="my-6 divider"></div>

                        <div class="grid grid-cols-3 gap-2">
                            <div class="flex flex-col items-center gap-1.5 rounded-lg border border-white/5 bg-white/[0.02] px-2 py-2.5 text-center">
                                <x-icon name="shield-check" class="h-4 w-4 text-rose" />
                                <span class="text-[9px] uppercase tracking-wider text-muted">Admin</span>
                            </div>
                            <div class="flex flex-col items-center gap-1.5 rounded-lg border border-white/5 bg-white/[0.02] px-2 py-2.5 text-center">
                                <x-icon name="crown" class="h-4 w-4 text-gold" />
                                <span class="text-[9px] uppercase tracking-wider text-muted">VVIP</span>
                            </div>
                            <div class="flex flex-col items-center gap-1.5 rounded-lg border border-white/5 bg-white/[0.02] px-2 py-2.5 text-center">
                                <x-icon name="user-round" class="h-4 w-4 text-rose/80" />
                                <span class="text-[9px] uppercase tracking-wider text-muted">Pengguna</span>
                            </div>
                        </div>
                    </div>
                </div>

                <p class="mt-6 text-center text-[11px] leading-relaxed text-muted/60">
                    Dengan masuk, Anda menyetujui kebijakan penggunaan perpustakaan.<br>
                    © {{ now()->year }} Perpustakaan Azam
                </p>
            </div>
        </section>
    </div>
</body>
</html>
