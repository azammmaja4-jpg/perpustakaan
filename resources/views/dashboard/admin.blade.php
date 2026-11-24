@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
    <x-page-header
        title="Dashboard Administrator"
        subtitle="Pantau koleksi, sirkulasi, dan denda perpustakaan secara real-time dari satu tempat."
    >
        <x-slot:breadcrumb>
            <span class="text-cream/80">Dashboard</span>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Ringkasan Admin</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <a href="{{ route('admin.reports.index') }}" class="btn-ghost">
                <x-icon name="chart" class="h-4 w-4" /> Laporan
            </a>
            <a href="{{ route('admin.books.create') }}" class="btn-primary">
                <x-icon name="plus" class="h-4 w-4" /> Tambah Buku
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Total Buku" :value="number_format($stats['total_books'], 0, ',', '.')" icon="library" :hint="$stats['total_copies'].' total eksemplar'" />
        <x-stat-card label="Kategori" :value="$stats['total_categories']" icon="tags" hint="Klasifikasi koleksi" />
        <x-stat-card label="Anggota" :value="number_format($stats['total_members'], 0, ',', '.')" icon="users" hint="Di luar akun admin" />
        <x-stat-card label="Buku Tersedia" :value="number_format($stats['available_books'], 0, ',', '.')" icon="book-open" accent="text-success" hint="Siap dipinjam" />
        <x-stat-card label="Sedang Dipinjam" :value="number_format($stats['borrowed_books'], 0, ',', '.')" icon="arrow-left-right" accent="text-warning" hint="Eksemplar di luar rak" />
        <x-stat-card label="Terlambat" :value="number_format($stats['overdue_loans'], 0, ',', '.')" icon="clock" accent="text-danger" :hint="$stats['pending_payments'].' pembayaran menunggu'" :href="route('admin.loans.index', ['status' => 'overdue'])" />
        <x-stat-card label="Total Denda" :value="'Rp'.number_format($stats['total_fines'], 0, ',', '.')" icon="wallet" hint="Denda tercatat & berjalan" />
        <x-stat-card label="Denda Belum Dibayar" :value="'Rp'.number_format($stats['unpaid_fines'], 0, ',', '.')" icon="receipt" accent="text-danger" hint="Perlu tindak lanjut" :href="route('admin.fines.index')" />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <section class="app-card p-5 xl:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="section-title">Grafik Peminjaman</h2>
                    <p class="mt-1 text-xs text-muted">Tujuh hari terakhir berdasarkan tanggal pinjam.</p>
                </div>
                <span class="badge badge-burgundy">
                    <x-icon name="activity" class="h-3 w-3" /> 7 hari
                </span>
            </div>
            <div class="mt-5 h-[260px]">
                <canvas id="loans-chart" aria-label="Grafik peminjaman tujuh hari terakhir" role="img"></canvas>
            </div>
        </section>

        <section class="app-card p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="section-title">Paling Sering Dipinjam</h2>
                    <p class="mt-1 text-xs text-muted">Berdasarkan seluruh transaksi.</p>
                </div>
                <x-icon name="trending-up" class="h-5 w-5 text-rose/60" />
            </div>

            <div class="mt-5 space-y-3">
                @forelse ($popularBooks as $index => $popular)
                    @if ($popular->book)
                        <div class="flex items-center gap-3 rounded-xl border border-white/5 bg-white/[0.02] p-2.5 transition hover:border-accent/20">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-primary/40 text-[11px] font-semibold text-rose">{{ $index + 1 }}</span>
                            <x-book-cover :book="$popular->book" class="h-11 w-8 shrink-0 rounded-md" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-semibold text-cream">{{ $popular->book->title }}</p>
                                <p class="truncate text-[10px] text-muted">{{ $popular->book->author }}</p>
                            </div>
                            <span class="shrink-0 text-[11px] font-semibold text-rose">{{ $popular->total }}×</span>
                        </div>
                    @endif
                @empty
                    <x-empty-state icon="trending-up" title="Belum ada peminjaman" text="Data buku populer akan muncul setelah transaksi pertama." class="!py-10" />
                @endforelse
            </div>
        </section>
    </div>

    <section class="table-shell mt-6">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 px-5 py-4">
            <div>
                <h2 class="font-display text-lg font-semibold text-cream">Anggota Terkena Denda</h2>
                <p class="mt-1 text-xs text-muted">Denda berjalan dihitung otomatis Rp3.000/hari. VVIP bebas denda keterlambatan.</p>
            </div>
            <a href="{{ route('admin.fines.index') }}" class="btn-ghost btn-sm">
                Lihat semua <x-icon name="arrow-up-right" class="h-3.5 w-3.5" />
            </a>
        </div>

        @if ($fineRows->isEmpty())
            <x-empty-state icon="receipt" title="Tidak ada denda aktif" text="Semua peminjaman berada dalam masa tenggang atau sudah diselesaikan." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Anggota</th>
                            <th>Role</th>
                            <th>Buku</th>
                            <th>Jatuh Tempo</th>
                            <th>Terlambat</th>
                            <th>Nominal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($fineRows->take(8) as $row)
                            <tr>
                                <td>
                                    <div class="font-medium text-cream">{{ $row['name'] }}</div>
                                    <div class="text-[11px] text-muted">@ {{ $row['username'] }}</div>
                                </td>
                                <td><x-role-badge :role="$row['role']" /></td>
                                <td class="max-w-[220px] truncate">{{ $row['book'] }}</td>
                                <td>{{ $row['due_at']?->format('d M Y') ?? '-' }}</td>
                                <td><span class="text-danger">{{ $row['days'] }} hari</span></td>
                                <td class="font-semibold text-cream"><x-money :value="$row['amount']" /></td>
                                <td>
                                    <span class="badge {{ $row['status'] === 'pending' ? 'badge-warning' : 'badge-danger' }}">
                                        {{ $row['status'] === 'pending' ? 'Menunggu verifikasi' : 'Belum dibayar' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="app-card p-5">
            <div class="flex items-center justify-between">
                <h2 class="font-display text-lg font-semibold text-cream">Aktivitas Terbaru</h2>
                <a href="{{ route('admin.activities.index') }}" class="text-[11px] text-rose hover:underline">Semua aktivitas</a>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($activities as $activity)
                    <div class="flex items-start gap-3">
                        <div class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-white/10 bg-white/[0.03] text-rose/70">
                            <x-icon name="activity" class="h-3.5 w-3.5" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs leading-relaxed text-cream/90">{{ $activity->description }}</p>
                            <p class="mt-0.5 text-[10px] text-muted">{{ $activity->created_at->diffForHumans() }} · {{ $activity->user?->username ?? 'sistem' }}</p>
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-muted">Belum ada aktivitas tercatat.</p>
                @endforelse
            </div>
        </section>

        <section class="app-card p-5">
            <div class="flex items-center justify-between">
                <h2 class="font-display text-lg font-semibold text-cream">Anggota Terbaru</h2>
                <a href="{{ route('admin.members.index') }}" class="text-[11px] text-rose hover:underline">Kelola anggota</a>
            </div>
            <div class="mt-4 space-y-2.5">
                @forelse ($recentMembers as $member)
                    <a href="{{ route('admin.members.show', $member) }}" class="flex items-center gap-3 rounded-xl border border-transparent p-2 transition hover:border-white/10 hover:bg-white/[0.03]">
                        <x-avatar :user="$member" size="h-9 w-9" text="text-[11px]" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-semibold text-cream">{{ $member->name }}</p>
                            <p class="truncate text-[10px] text-muted">{{ $member->email }}</p>
                        </div>
                        <x-role-badge :role="$member->role" />
                    </a>
                @empty
                    <p class="py-6 text-center text-xs text-muted">Belum ada anggota.</p>
                @endforelse
            </div>
        </section>
    </div>

    <section class="mt-6">
        <div class="mb-4 flex items-end justify-between">
            <div>
                <h2 class="section-title">Rekomendasi Buku</h2>
                <p class="mt-1 text-xs text-muted">Pilihan buku yang tersedia di rak.</p>
            </div>
            <a href="{{ route('catalog.index') }}" class="text-[11px] text-rose hover:underline">Jelajahi katalog</a>
        </div>
        <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
            @foreach ($recommendations as $book)
                <a href="{{ route('catalog.show', $book) }}" class="app-card group overflow-hidden transition hover:-translate-y-0.5 hover:border-accent/30">
                    <x-book-cover :book="$book" class="h-44 w-full rounded-none border-0" />
                    <div class="p-3">
                        <p class="line-clamp-2 text-xs font-semibold text-cream">{{ $book->title }}</p>
                        <p class="mt-1 truncate text-[10px] text-muted">{{ $book->author }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    @push('scripts')
        <script>window.__loansChart = @json($chart);</script>
    @endpush
@endsection
