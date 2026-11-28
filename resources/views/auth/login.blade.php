<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#08101F">
    <title>Masuk · Perpustakaan Azam</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @keyframes login-float { 0%,100%{transform:translate3d(0,0,0) scale(1)}33%{transform:translate3d(0,-28px,0) scale(1.08)}66%{transform:translate3d(12px,16px,0) scale(.96)} }
        @keyframes login-float-rev { 0%,100%{transform:translate3d(0,0,0) scale(1)}50%{transform:translate3d(-16px,28px,0) scale(1.1)} }
        @keyframes login-fade-up { from{opacity:0;transform:translate3d(0,24px,0)}to{opacity:1;transform:translate3d(0,0,0)} }
        @keyframes login-fade-in { from{opacity:0}to{opacity:1} }
        @keyframes login-shimmer { 0%{background-position:0% 50%}50%{background-position:100% 50%}100%{background-position:0% 50%} }
        @keyframes login-pulse-glow { 0%,100%{box-shadow:0 0 0 0 rgba(56,189,248,0),0 0 38px -8px rgba(240,196,92,.45)}50%{box-shadow:0 0 0 10px rgba(56,189,248,.12),0 0 60px -4px rgba(56,189,248,.55)} }
        @keyframes login-drift { 0%{transform:translateY(0) translateX(0) scale(1);opacity:.45}50%{transform:translateY(-26px) translateX(14px) scale(1.4);opacity:1}100%{transform:translateY(0) translateX(0) scale(1);opacity:.45} }
        @keyframes login-neon { 0%,100%{box-shadow:0 0 0 1px rgba(56,189,248,.25),0 0 24px rgba(59,130,246,.18),0 24px 60px -24px rgba(59,130,246,.45)}50%{box-shadow:0 0 0 1px rgba(56,189,248,.55),0 0 40px rgba(56,189,248,.35),0 24px 60px -24px rgba(56,189,248,.65)} }
        @keyframes login-btn-glow { 0%,100%{filter:drop-shadow(0 0 0 rgba(56,189,248,0))}50%{filter:drop-shadow(0 0 14px rgba(56,189,248,.55))} }
        @keyframes login-orbit { from{transform:rotate(0deg) translateX(34px) rotate(0deg)}to{transform:rotate(360deg) translateX(34px) rotate(-360deg)} }
        @keyframes login-orbit-rev { from{transform:rotate(360deg) translateX(26px) rotate(-360deg)}to{transform:rotate(0deg) translateX(26px) rotate(0deg)} }
        @keyframes login-bg-pan { 0%{background-position:0% 50%}50%{background-position:100% 50%}100%{background-position:0% 50%} }
        @keyframes login-book-bob { 0%,100%{transform:translateY(0)}50%{transform:translateY(-4px)} }
        @keyframes login-sheen { 0%{transform:translateX(-140%) skewX(-18deg);opacity:0}20%{opacity:.35}50%{opacity:.12}100%{transform:translateX(220%) skewX(-18deg);opacity:0} }
        .login-blob{animation:login-float 12s ease-in-out infinite;will-change:transform}
        .login-blob-rev{animation:login-float-rev 14s ease-in-out infinite;will-change:transform}
        .login-fade-up{opacity:0;animation:login-fade-up .7s cubic-bezier(.2,.8,.2,1) both}
        .login-fade-in{opacity:0;animation:login-fade-in .8s ease forwards}
        .login-delay-1{animation-delay:.1s}.login-delay-2{animation-delay:.2s}.login-delay-3{animation-delay:.35s}.login-delay-4{animation-delay:.5s}.login-delay-5{animation-delay:.65s}
        .login-logo-pulse{animation:login-pulse-glow 4s ease-in-out infinite}
        .login-shimmer-text{background-size:200% 200%;animation:login-shimmer 6s ease infinite}
        .login-particle{position:absolute;border-radius:9999px;background:radial-gradient(circle,rgba(255,255,255,.95),rgba(125,211,252,.55) 60%,transparent 70%);box-shadow:0 0 14px rgba(125,211,252,.8);pointer-events:none;animation:login-drift 8s ease-in-out infinite}
        .login-card-glow{transition:transform .35s ease,box-shadow .35s ease;animation:login-neon 4s ease-in-out infinite}
        .login-card-glow:hover{transform:translateY(-3px) scale(1.005)}
        .login-fade-up.login-card-glow{animation:login-fade-up .7s cubic-bezier(.2,.8,.2,1) both,login-neon 4s ease-in-out 1s infinite}
        .login-fade-up.login-delay-1.login-card-glow{animation-delay:.1s,1.1s}
        .login-fade-up.login-delay-2.login-card-glow{animation-delay:.2s,1.2s}
        .login-fade-up.login-delay-3.login-card-glow{animation-delay:.35s,1.35s}
        .login-fade-up.login-delay-4.login-card-glow{animation-delay:.5s,1.5s}
        .login-fade-up.login-delay-5.login-card-glow{animation-delay:.65s,1.65s}
        .login-bg-animate{background-size:220% 220%!important;animation:login-bg-pan 10s ease infinite}
        .login-orbit{position:absolute;top:50%;left:50%;width:10px;height:10px;margin:-5px 0 0 -5px;border-radius:9999px;background:#7dd3fc;box-shadow:0 0 18px #38bdf8,0 0 30px rgba(56,189,248,.6);animation:login-orbit 6s linear infinite}
        .login-orbit-rev{position:absolute;top:50%;left:50%;width:8px;height:8px;margin:-4px 0 0 -4px;border-radius:9999px;background:#f0c45c;box-shadow:0 0 16px rgba(240,196,92,.95),0 0 28px rgba(240,196,92,.5);animation:login-orbit-rev 4.5s linear infinite}
        .login-book{animation:login-book-bob 3.2s ease-in-out infinite;transform-origin:bottom center}
        .login-sheen::after{content:'';position:absolute;inset:-20%;width:45%;background:linear-gradient(90deg,transparent,rgba(255,255,255,.28),transparent);animation:login-sheen 4.5s ease-in-out infinite;pointer-events:none}
        .login-btn-glow{animation:login-btn-glow 2.8s ease-in-out infinite}
        @media (prefers-reduced-motion: reduce){.login-blob,.login-blob-rev,.login-fade-up,.login-fade-in,.login-logo-pulse,.login-shimmer-text,.login-particle,.login-bg-animate,.login-orbit,.login-orbit-rev,.login-book,.login-card-glow,.login-btn-glow,.login-sheen::after{animation:none!important;opacity:1!important;transform:none!important}}
    </style>
</head>
<body class="min-h-screen overflow-x-hidden">
    <div class="relative grid min-h-screen lg:grid-cols-[1.08fr_0.92fr]">
        <section class="relative hidden overflow-hidden border-r border-white/10 lg:flex lg:flex-col">
            <div class="login-bg-animate absolute inset-0 bg-gradient-to-br from-[#0a1630] via-[#1d4ed8] to-[#08101f]"></div>
            <div class="login-blob absolute -left-32 top-10 h-96 w-96 rounded-full bg-accent/30 blur-[120px]"></div>
            <div class="login-blob-rev absolute -right-24 bottom-0 h-[30rem] w-[30rem] rounded-full bg-[#3b82f6]/35 blur-[140px]"></div>
            <div class="login-particle" style="width:10px;height:10px;top:18%;left:22%;animation-duration:7s;"></div>
            <div class="login-particle" style="width:7px;height:7px;top:32%;left:68%;animation-duration:9s;animation-delay:1.5s;"></div>
            <div class="login-particle" style="width:12px;height:12px;top:58%;left:18%;animation-duration:10s;animation-delay:2.2s;"></div>
            <div class="login-particle" style="width:8px;height:8px;top:72%;left:55%;animation-duration:8s;animation-delay:.8s;"></div>
            <div class="login-particle" style="width:6px;height:6px;top:24%;left:82%;animation-duration:9s;animation-delay:3s;"></div>
            <div class="absolute inset-0 opacity-[0.14]" style="background-image: radial-gradient(rgba(255,255,255,.55) 1px, transparent 1px); background-size: 26px 26px;"></div>

            <div class="login-fade-in relative z-10 flex items-center gap-3 p-10">
                <div class="relative">
                    <div class="login-orbit"></div>
                    <div class="login-orbit-rev"></div>
                    <div class="login-logo-pulse flex h-12 w-12 items-center justify-center rounded-2xl border border-accent/40 bg-gradient-to-br from-primary via-secondary to-accent shadow-[0_0_38px_-8px_rgba(56,189,248,0.65)]">
                        <span class="font-display text-2xl font-bold text-white">A</span>
                    </div>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.34em] text-rose/90">Perpustakaan</p>
                    <p class="font-display text-xl font-semibold tracking-[0.08em] text-cream">AZAM</p>
                </div>
            </div>

            <div class="relative z-10 flex flex-1 flex-col justify-center px-10 pb-16 xl:px-16">
                <span class="login-fade-up mb-5 inline-flex w-fit items-center gap-2 rounded-full border border-accent/35 bg-accent/10 px-3.5 py-1.5 text-[10px] font-semibold uppercase tracking-[0.2em] text-cyan-200 backdrop-blur">
                    <x-icon name="sparkles" class="h-3.5 w-3.5" />
                    Modern Digital Library
                </span>

                <h1 class="login-fade-up login-delay-1 max-w-xl text-balance font-display text-[42px] font-semibold leading-[1.1] tracking-tight text-cream xl:text-[54px]">
                    Membuka Jendela Dunia Melalui
                    <span class="login-shimmer-text bg-gradient-to-r from-[#7dd3fc] via-white to-[#38bdf8] bg-clip-text text-transparent">Literasi.</span>
                </h1>
                <p class="login-fade-up login-delay-2 mt-5 max-w-lg text-sm leading-relaxed text-rose/80 xl:text-[15px]">
                    Kelola koleksi, peminjaman, dan denda dalam satu ruang baca digital yang elegan, aman, dan terintegrasi.
                </p>

                <div class="mt-10 grid max-w-lg grid-cols-3 gap-3">
                    <div class="glass-card login-fade-up login-delay-3 login-card-glow p-4">
                        <p class="font-display text-2xl font-semibold text-cream">{{ number_format($stats['books'], 0, ',', '.') }}</p>
                        <p class="mt-1 text-[10px] uppercase tracking-[0.16em] text-rose/70">Koleksi</p>
                    </div>
                    <div class="glass-card login-fade-up login-delay-4 login-card-glow p-4">
                        <p class="font-display text-2xl font-semibold text-cream">{{ $stats['categories'] }}</p>
                        <p class="mt-1 text-[10px] uppercase tracking-[0.16em] text-rose/70">Kategori</p>
                    </div>
                    <div class="glass-card login-fade-up login-delay-5 login-card-glow p-4">
                        <p class="font-display text-2xl font-semibold text-cream">{{ number_format($stats['members'], 0, ',', '.') }}</p>
                        <p class="mt-1 text-[10px] uppercase tracking-[0.16em] text-rose/70">Anggota</p>
                    </div>
                </div>

                <div class="glass-card login-fade-up login-delay-5 login-card-glow mt-8 flex max-w-lg items-start gap-3 p-4">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-gold/25 bg-gold/10 text-gold">
                        <x-icon name="book-marked" class="h-4 w-4" />
                    </div>
                    <p class="text-xs leading-relaxed text-rose/75">
                        “Buku adalah jendela dunia. Setiap halaman membawa kita lebih dekat pada kemungkinan yang belum pernah kita bayangkan.”
                    </p>
                </div>
            </div>

            <div class="relative z-10 px-10 pb-8 xl:px-16">
                <div class="flex items-center justify-between text-[10px] uppercase tracking-[0.18em] text-cyan-100/60">
                    <span>Modern Digital Library</span>
                    <span>Est. 2026</span>
                </div>
            </div>

            <div class="pointer-events-none absolute inset-x-0 bottom-0 z-0 h-64 opacity-80" aria-hidden="true">
                <div class="absolute inset-x-0 bottom-0 h-full bg-gradient-to-t from-[#08101f] via-[#08101f]/70 to-transparent"></div>
                @php
                    $shelfColors = ['#1d4ed8', '#2563eb', '#38bdf8', '#60a5fa', '#0ea5e9', '#93c5fd', '#1e3a8a', '#7dd3fc'];
                @endphp
                @for ($shelf = 0; $shelf < 2; $shelf++)
                    <div class="absolute inset-x-16 flex items-end gap-1.5 {{ $shelf === 0 ? 'bottom-32' : 'bottom-8' }}" style="height: 92px;">
                        @for ($bookIndex = 0; $bookIndex < 28; $bookIndex++)
                            @php
                                $color = $shelfColors[($bookIndex + $shelf * 3) % count($shelfColors)];
                                $height = 52 + (($bookIndex * 13 + $shelf * 17) % 40);
                                $width = 8 + (($bookIndex * 7) % 9);
                            @endphp
                            <div class="login-book rounded-sm" style="height: {{ $height }}px; width: {{ $width }}px; background: linear-gradient(to top, rgba(0,0,0,.45), {{ $color }}); box-shadow: inset 0 1px 0 rgba(255,255,255,.14); animation-delay: {{ (($bookIndex + $shelf) % 12) * 0.18 }}s; animation-duration: {{ 3.6 + (($bookIndex % 5) * 0.4) }}s;"></div>
                        @endfor
                    </div>
                    <div class="absolute inset-x-10 h-2.5 rounded-sm bg-gradient-to-r from-[#122a52] via-[#2563eb] to-[#122a52] {{ $shelf === 0 ? 'bottom-[122px]' : 'bottom-[26px]' }}" style="box-shadow: 0 10px 24px rgba(0,0,0,.45);"></div>
                @endfor
            </div>
        </section>

        <section class="relative flex min-h-screen items-center justify-center px-5 py-10 sm:px-8">
            <div class="absolute inset-x-0 top-0 h-64 bg-gradient-to-b from-primary/20 to-transparent lg:hidden"></div>
            <div class="login-blob absolute -left-20 top-24 h-56 w-56 rounded-full bg-accent/15 blur-3xl"></div>
            <div class="login-blob-rev absolute -right-16 bottom-20 h-64 w-64 rounded-full bg-primary/15 blur-3xl"></div>
            <div class="login-particle" style="width:8px;height:8px;top:15%;right:18%;animation-duration:9s;"></div>
            <div class="login-particle" style="width:6px;height:6px;top:70%;left:12%;animation-duration:10s;animation-delay:1s;"></div>
            <div class="login-particle" style="width:10px;height:10px;top:82%;right:28%;animation-duration:11s;animation-delay:2s;"></div>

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

                <div class="glass-card login-fade-up login-delay-2 login-card-glow login-sheen relative overflow-hidden p-6 sm:p-8">
                    <div class="login-blob absolute -right-16 -top-20 h-44 w-44 rounded-full bg-accent/20 blur-3xl"></div>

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

                            <button type="submit" class="btn-primary login-btn-glow mt-2 w-full !py-3" data-submit-button>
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
