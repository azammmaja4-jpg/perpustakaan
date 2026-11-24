<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#100D10">
    <title>@yield('title') · Perpustakaan Azam</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center px-4 py-10">
    <main class="w-full max-w-lg">
        <div class="glass-card relative overflow-hidden p-7 text-center sm:p-10">
            <div class="absolute -right-20 -top-24 h-56 w-56 rounded-full bg-accent/20 blur-3xl"></div>
            <div class="absolute -bottom-24 -left-16 h-48 w-48 rounded-full bg-primary/30 blur-3xl"></div>

            <div class="relative">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl border border-gold/30 bg-gradient-to-br from-primary to-secondary">
                        <span class="font-display text-xl font-bold text-[#e9cf9c]">A</span>
                    </span>
                    <span class="text-left">
                        <span class="block text-[9px] font-semibold uppercase tracking-[0.3em] text-rose/80">Perpustakaan</span>
                        <span class="block font-display text-lg font-semibold tracking-wide text-cream">AZAM</span>
                    </span>
                </a>

                <div class="mx-auto mt-8 flex h-16 w-16 items-center justify-center rounded-2xl border border-white/10 bg-white/[0.03] text-rose">
                    <x-icon name="@yield('icon', 'alert-triangle')" class="h-8 w-8" />
                </div>

                <p class="mt-6 font-display text-[56px] font-semibold leading-none tracking-tight text-cream">@yield('code')</p>
                <h1 class="mt-3 font-display text-xl font-semibold text-cream">@yield('heading')</h1>
                <p class="mx-auto mt-3 max-w-sm text-sm leading-relaxed text-muted">@yield('message')</p>

                <div class="mt-7 flex flex-wrap justify-center gap-2">
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn-primary">
                        <x-icon name="arrow-left" class="h-4 w-4" /> {{ auth()->check() ? 'Kembali ke Dashboard' : 'Kembali ke Login' }}
                    </a>
                    @auth
                        <a href="{{ route('catalog.index') }}" class="btn-ghost">
                            <x-icon name="book-open" class="h-4 w-4" /> Katalog
                        </a>
                    @endauth
                </div>
            </div>
        </div>

        <p class="mt-5 text-center text-[10px] uppercase tracking-[0.2em] text-muted/50">Perpustakaan Azam · Dark Luxury Library</p>
    </main>
</body>
</html>
