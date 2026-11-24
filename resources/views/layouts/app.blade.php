<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#100D10">
    <title>@yield('title', 'Dashboard') · Perpustakaan Azam</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    @php
        $authUser = auth()->user();
        $dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $unreadNotificationCount = $authUser->unreadNotifications()->count();
        $navNotifications = $authUser->notifications()->latest()->limit(5)->get();
    @endphp

    <aside class="sidebar fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-white/10 bg-[#151114]/95 backdrop-blur-2xl transition-transform duration-300 lg:translate-x-0">
        <div class="flex items-center gap-3 px-5 pb-5 pt-6">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl border border-gold/30 bg-gradient-to-br from-primary via-secondary to-[#3b0f19] shadow-glow">
                <span class="font-display text-lg font-bold text-[#e9cf9c]">A</span>
            </div>
            <div class="leading-tight">
                <p class="text-[10px] font-semibold uppercase tracking-[0.28em] text-rose/80">Perpustakaan</p>
                <p class="font-display text-lg font-semibold tracking-wide text-cream">AZAM</p>
            </div>
            <button type="button" class="ml-auto rounded-lg p-1.5 text-muted hover:bg-white/5 hover:text-cream lg:hidden" data-sidebar-close aria-label="Tutup menu">
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <div class="mx-4 mb-1 h-px bg-gradient-to-r from-transparent via-accent/30 to-transparent"></div>

        <nav class="no-scrollbar flex-1 overflow-y-auto px-3 pb-4">
            <p class="nav-group-title">Ruang Baca</p>
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'nav-link-active' : '' }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                <x-icon name="dashboard" class="h-[18px] w-[18px]" />
                Dashboard
            </a>
            <a href="{{ route('catalog.index') }}" class="nav-link {{ request()->routeIs('catalog.*') ? 'nav-link-active' : '' }}" @if(request()->routeIs('catalog.*')) aria-current="page" @endif>
                <x-icon name="book-open" class="h-[18px] w-[18px]" />
                Katalog Buku
            </a>

            @if ($authUser->isAdmin())
                <p class="nav-group-title">Administrasi</p>
                <a href="{{ route('admin.categories.index') }}" class="nav-link {{ request()->routeIs('admin.categories.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="tags" class="h-[18px] w-[18px]" />
                    Kategori
                </a>
                <a href="{{ route('admin.books.index') }}" class="nav-link {{ request()->routeIs('admin.books.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="library" class="h-[18px] w-[18px]" />
                    Manajemen Buku
                </a>
                <a href="{{ route('admin.members.index') }}" class="nav-link {{ request()->routeIs('admin.members.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="users" class="h-[18px] w-[18px]" />
                    Anggota
                </a>
                <a href="{{ route('admin.loans.index') }}" class="nav-link {{ request()->routeIs('admin.loans.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="arrow-left-right" class="h-[18px] w-[18px]" />
                    Peminjaman
                </a>
                <a href="{{ route('admin.reservations.index') }}" class="nav-link {{ request()->routeIs('admin.reservations.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="clock" class="h-[18px] w-[18px]" />
                    Reservasi
                </a>
                <a href="{{ route('admin.fines.index') }}" class="nav-link {{ request()->routeIs('admin.fines.*') || request()->routeIs('admin.payments.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="receipt" class="h-[18px] w-[18px]" />
                    Denda & Pembayaran
                </a>
                <a href="{{ route('admin.reports.index') }}" class="nav-link {{ request()->routeIs('admin.reports.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="chart" class="h-[18px] w-[18px]" />
                    Laporan
                </a>
                <a href="{{ route('admin.activities.index') }}" class="nav-link {{ request()->routeIs('admin.activities.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="activity" class="h-[18px] w-[18px]" />
                    Aktivitas
                </a>
            @else
                <p class="nav-group-title">Keanggotaan</p>
                <a href="{{ route('loans.index') }}" class="nav-link {{ request()->routeIs('loans.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="arrow-left-right" class="h-[18px] w-[18px]" />
                    Peminjaman Saya
                </a>
                <a href="{{ route('fines.index') }}" class="nav-link {{ request()->routeIs('fines.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="receipt" class="h-[18px] w-[18px]" />
                    Denda Saya
                </a>
            @endif

            <p class="nav-group-title">Akun</p>
            <a href="{{ route('profile.edit') }}" class="nav-link {{ request()->routeIs('profile.*') ? 'nav-link-active' : '' }}">
                <x-icon name="settings" class="h-[18px] w-[18px]" />
                Profil Saya
            </a>
        </nav>

        <div class="border-t border-white/10 p-3">
            <div class="rounded-xl border border-white/10 bg-white/[0.03] p-3">
                <div class="flex items-center gap-3">
                    <x-avatar :user="$authUser" size="h-9 w-9" text="text-[11px]" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[13px] font-semibold text-cream">{{ $authUser->name }}</p>
                        <div class="mt-1"><x-role-badge :role="$authUser->role" /></div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg p-2 text-muted transition hover:bg-danger/10 hover:text-danger" title="Keluar" aria-label="Keluar">
                            <x-icon name="log-out" class="h-4 w-4" />
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </aside>

    <div class="sidebar-overlay" data-sidebar-close></div>

    <div class="lg:pl-72">
        <header class="sticky top-0 z-30 border-b border-white/10 bg-ink/75 backdrop-blur-xl">
            <div class="flex h-[70px] items-center gap-3 px-4 sm:px-6 lg:px-8">
                <button type="button" class="icon-btn lg:hidden" data-sidebar-toggle aria-label="Buka menu">
                    <x-icon name="menu" class="h-5 w-5" />
                </button>

                <form action="{{ route('catalog.index') }}" method="GET" class="relative hidden max-w-md flex-1 md:block">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted/60" />
                    <input
                        type="search"
                        name="q"
                        value="{{ request()->routeIs('catalog.index') ? request('q') : '' }}"
                        placeholder="Cari judul, pengarang, atau ISBN..."
                        class="input !py-2.5 pl-10 pr-4"
                        aria-label="Pencarian katalog"
                    >
                </form>

                <div class="ml-auto flex items-center gap-2 sm:gap-3">
                    <div class="hidden items-center gap-2 rounded-xl border border-white/10 bg-white/[0.03] px-3 py-2 text-xs text-muted xl:flex">
                        <x-icon name="calendar" class="h-4 w-4 text-rose/70" />
                        {{ $dayNames[now()->dayOfWeek] }}, {{ now()->day }} {{ $monthNames[now()->month - 1] }} {{ now()->year }}
                    </div>

                    <div class="relative">
                        <button type="button" class="icon-btn relative" data-dropdown-toggle="notification-menu" title="Notifikasi" aria-label="Notifikasi" aria-haspopup="true">
                            <x-icon name="bell" class="h-4 w-4" />
                            @if ($unreadNotificationCount > 0)
                                <span class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-accent px-1 text-[9px] font-bold text-white">{{ $unreadNotificationCount > 9 ? '9+' : $unreadNotificationCount }}</span>
                            @endif
                        </button>

                        <div id="notification-menu" class="dropdown-menu w-80">
                            <div class="flex items-center justify-between gap-2 border-b border-white/5 px-3 pb-2 pt-1.5">
                                <p class="text-xs font-semibold text-cream">Notifikasi</p>
                                @if ($unreadNotificationCount > 0)
                                    <form method="POST" action="{{ route('notifications.read-all') }}">
                                        @csrf
                                        <button type="submit" class="text-[10px] text-rose hover:underline">Tandai semua dibaca</button>
                                    </form>
                                @endif
                            </div>

                            <div class="max-h-80 overflow-y-auto">
                                @forelse ($navNotifications as $notification)
                                    @php
                                        $notificationTone = $notification->data['tone'] ?? 'muted';
                                        $notificationIcon = $notification->data['icon'] ?? 'bell';
                                        $notificationToneClass = match ($notificationTone) {
                                            'danger' => 'border-danger/20 bg-danger/10 text-danger',
                                            'warning' => 'border-warning/20 bg-warning/10 text-warning',
                                            'success' => 'border-success/20 bg-success/10 text-success',
                                            default => 'border-white/10 bg-white/5 text-muted',
                                        };
                                    @endphp
                                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                        @csrf
                                        <button type="submit" class="flex w-full items-start gap-2.5 rounded-lg px-3 py-2.5 text-left transition hover:bg-white/5">
                                            <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border {{ $notificationToneClass }}">
                                                <x-icon :name="$notificationIcon" class="h-3.5 w-3.5" />
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="flex items-center gap-1.5">
                                                    <span class="truncate text-[11px] font-semibold text-cream">{{ $notification->data['title'] ?? 'Notifikasi' }}</span>
                                                    @if (is_null($notification->read_at))
                                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-accent"></span>
                                                    @endif
                                                </span>
                                                <span class="mt-0.5 line-clamp-2 text-[10px] leading-relaxed text-muted">{{ $notification->data['message'] ?? '' }}</span>
                                                <span class="mt-1 block text-[9px] uppercase tracking-wider text-muted/60">{{ $notification->created_at->diffForHumans() }}</span>
                                            </span>
                                        </button>
                                    </form>
                                @empty
                                    <p class="px-3 py-6 text-center text-[11px] text-muted">Belum ada notifikasi.</p>
                                @endforelse
                            </div>

                            <a href="{{ route('notifications.index') }}" class="dropdown-item mt-1 justify-center border-t border-white/5 pt-2 text-[11px] text-rose">
                                Lihat semua notifikasi
                            </a>
                        </div>
                    </div>

                    @unless ($authUser->isAdmin())
                        <a href="{{ route('fines.index') }}" class="icon-btn relative" title="Denda saya" aria-label="Denda saya">
                            <x-icon name="receipt" class="h-4 w-4" />
                            @php($unpaidCount = $authUser->fines()->unpaid()->count())
                            @if ($unpaidCount > 0)
                                <span class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-danger px-1 text-[9px] font-bold text-white">{{ $unpaidCount }}</span>
                            @endif
                        </a>
                    @else
                        <a href="{{ route('admin.loans.index', ['status' => 'overdue']) }}" class="icon-btn relative" title="Peminjaman terlambat" aria-label="Peminjaman terlambat">
                            <x-icon name="clock" class="h-4 w-4" />
                            @php($overdueCount = \App\Models\Loan::overdue()->count())
                            @if ($overdueCount > 0)
                                <span class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-danger px-1 text-[9px] font-bold text-white">{{ $overdueCount }}</span>
                            @endif
                        </a>
                    @endunless

                    <div class="relative">
                        <button type="button" class="flex items-center gap-2.5 rounded-xl border border-white/10 bg-white/[0.03] py-1.5 pl-1.5 pr-2.5 transition hover:border-accent/30" data-dropdown-toggle="user-menu" aria-haspopup="true" aria-label="Menu pengguna">
                            <x-avatar :user="$authUser" size="h-8 w-8" text="text-[10px]" />
                            <span class="hidden text-left sm:block">
                                <span class="block max-w-[120px] truncate text-xs font-semibold text-cream">{{ $authUser->name }}</span>
                                <span class="block text-[10px] uppercase tracking-wider text-muted">{{ $authUser->roleLabel() }}</span>
                            </span>
                            <x-icon name="chevron-down" class="h-3.5 w-3.5 text-muted" />
                        </button>

                        <div id="user-menu" class="dropdown-menu">
                            <div class="border-b border-white/5 px-3 pb-2 pt-1.5">
                                <p class="truncate text-xs font-semibold text-cream">{{ $authUser->name }}</p>
                                <p class="truncate text-[11px] text-muted">{{ $authUser->email }}</p>
                            </div>
                            <a href="{{ route('profile.edit') }}" class="dropdown-item mt-1">
                                <x-icon name="user" class="h-4 w-4" /> Profil Saya
                            </a>
                            <a href="{{ route('catalog.index') }}" class="dropdown-item">
                                <x-icon name="book-open" class="h-4 w-4" /> Jelajahi Katalog
                            </a>
                            <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-white/5 pt-1">
                                @csrf
                                <button type="submit" class="dropdown-item w-full text-danger/90 hover:bg-danger/10 hover:text-danger">
                                    <x-icon name="log-out" class="h-4 w-4" /> Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main class="mx-auto min-h-[calc(100vh-70px)] max-w-[1600px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            @yield('content')
        </main>

        <footer class="border-t border-white/5 px-4 py-5 text-center text-[11px] text-muted/60 sm:px-6 lg:px-8">
            © {{ now()->year }} Perpustakaan Azam · Sistem Informasi Perpustakaan Digital
        </footer>
    </div>

    @include('partials.toasts')
    @include('partials.confirm-modal')
    @include('partials.barcode-scanner')

    @stack('scripts')
</body>
</html>
