@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
    <x-page-header title="Laporan Perpustakaan" subtitle="Analisis sirkulasi, kategori populer, dan rekap denda berdasarkan rentang tanggal.">
        <x-slot:breadcrumb>
            <a href="{{ route('dashboard') }}" class="breadcrumb-link">Dashboard</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Laporan</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <a href="{{ route('admin.reports.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn-gold">
                <x-icon name="download" class="h-4 w-4" /> Ekspor CSV
            </a>
        </x-slot:actions>
    </x-page-header>

    <section class="app-card mb-6 p-4">
        <form method="GET" action="{{ route('admin.reports.index') }}" class="grid gap-3 sm:grid-cols-12">
            <div class="sm:col-span-4">
                <label for="from" class="label">Dari Tanggal</label>
                <input id="from" name="from" type="date" value="{{ $from->toDateString() }}" max="{{ today()->toDateString() }}" class="input @error('from') input-error @enderror">
                @error('from')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-4">
                <label for="to" class="label">Sampai Tanggal</label>
                <input id="to" name="to" type="date" value="{{ $to->toDateString() }}" max="{{ today()->toDateString() }}" class="input @error('to') input-error @enderror">
                @error('to')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="flex items-end gap-2 sm:col-span-4">
                <button type="submit" class="btn-primary h-[42px] flex-1">
                    <x-icon name="filter" class="h-4 w-4" /> Terapkan
                </button>
                <a href="{{ route('admin.reports.index') }}" class="btn-ghost h-[42px]">Bulan Ini</a>
            </div>
        </form>
        <p class="mt-3 border-t border-white/5 pt-3 text-[11px] text-muted">
            Periode laporan: <span class="font-semibold text-cream">{{ $from->translatedFormat('d F Y') }}</span> — <span class="font-semibold text-cream">{{ $to->translatedFormat('d F Y') }}</span>
        </p>
    </section>

    <div class="grid gap-3.5 sm:grid-cols-2 xl:grid-cols-3">
        <x-stat-card label="Total Peminjaman" :value="number_format($stats['loans'], 0, ',', '.')" icon="arrow-left-right" hint="Transaksi pada periode" />
        <x-stat-card label="Sedang Aktif" :value="number_format($stats['active'], 0, ',', '.')" icon="book-open" accent="text-warning" hint="Belum dikembalikan" />
        <x-stat-card label="Dikembalikan" :value="number_format($stats['returned'], 0, ',', '.')" icon="circle-check" accent="text-success" hint="Transaksi selesai" />
        <x-stat-card label="Hilang" :value="number_format($stats['lost'], 0, ',', '.')" icon="alert-triangle" accent="text-danger" hint="Buku dilaporkan hilang" />
        <x-stat-card label="Total Denda" value="Rp{{ number_format($stats['fines'], 0, ',', '.') }}" icon="wallet" hint="Denda dibuat pada periode" />
        <x-stat-card label="Denda Belum Dibayar" value="Rp{{ number_format($stats['unpaid_fines'], 0, ',', '.') }}" icon="receipt" accent="text-danger" hint="Perlu penagihan" />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <section class="app-card p-5 xl:col-span-2">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="section-title">Tren Peminjaman</h2>
                    <p class="mt-1 text-xs text-muted">Enam bulan terakhir berdasarkan seluruh transaksi.</p>
                </div>
                <span class="badge badge-burgundy"><x-icon name="chart" class="h-3 w-3" /> 6 bulan</span>
            </div>
            <div class="mt-5 h-[260px]">
                <canvas id="monthly-chart" aria-label="Grafik tren peminjaman bulanan" role="img"></canvas>
            </div>
        </section>

        <section class="app-card p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="section-title">Kategori Terpopuler</h2>
                    <p class="mt-1 text-xs text-muted">Jumlah item dipinjam per kategori.</p>
                </div>
                <x-icon name="tags" class="h-5 w-5 text-rose/60" />
            </div>

            <div class="mt-4 space-y-2.5">
                @forelse ($byCategory as $row)
                    @php($max = max(1, (int) $byCategory->max('total')))
                    <div>
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="max-w-[190px] truncate text-cream/90">{{ $row->category }}</span>
                            <span class="font-semibold text-rose">{{ $row->total }}</span>
                        </div>
                        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-white/5">
                            <div class="h-full rounded-full bg-gradient-to-r from-primary to-accent" style="width: {{ max(6, round($row->total / $max * 100)) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-xs text-muted">Belum ada data kategori pada periode ini.</p>
                @endforelse
            </div>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="table-shell">
            <div class="border-b border-white/10 px-5 py-4">
                <h2 class="font-display text-lg font-semibold text-cream">Buku Paling Sering Dipinjam</h2>
                <p class="mt-1 text-xs text-muted">Delapan buku teratas pada periode laporan.</p>
            </div>

            @if ($topBooks->isEmpty())
                <x-empty-state icon="trending-up" title="Belum ada data" text="Buku populer akan muncul setelah ada transaksi." class="!py-10" />
            @else
                <div class="divide-y divide-white/5">
                    @foreach ($topBooks as $index => $row)
                        <div class="flex items-center gap-3 px-5 py-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-primary/40 text-[11px] font-semibold text-rose">{{ $index + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-medium text-cream">{{ $row->title_snapshot }}</p>
                                <p class="text-[10px] text-muted">Buku #{{ $row->book_id }}</p>
                            </div>
                            <span class="shrink-0 text-[11px] font-semibold text-rose">{{ $row->total }}×</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="table-shell">
            <div class="border-b border-white/10 px-5 py-4">
                <h2 class="font-display text-lg font-semibold text-cream">Ringkasan Periode</h2>
                <p class="mt-1 text-xs text-muted">Perbandingan status transaksi.</p>
            </div>

            <div class="space-y-3 p-5">
                @php($total = max(1, $stats['loans']))
                @foreach ([
                    ['Aktif', $stats['active'], 'from-primary to-accent'],
                    ['Dikembalikan', $stats['returned'], 'from-success/80 to-success/30'],
                    ['Hilang', $stats['lost'], 'from-danger/80 to-danger/30'],
                ] as [$label, $value, $gradient])
                    <div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-muted">{{ $label }}</span>
                            <span class="font-semibold text-cream">{{ $value }} <span class="text-[10px] font-normal text-muted">({{ round($value / $total * 100) }}%)</span></span>
                        </div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-white/5">
                            <div class="h-full rounded-full bg-gradient-to-r {{ $gradient }}" style="width: {{ round($value / $total * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <section class="table-shell mt-6">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 px-5 py-4">
            <div>
                <h2 class="font-display text-lg font-semibold text-cream">Rincian Transaksi</h2>
                <p class="mt-1 text-xs text-muted">Daftar peminjaman pada periode terpilih.</p>
            </div>
            <span class="badge badge-muted">{{ $loans->total() }} transaksi</span>
        </div>

        @if ($loans->isEmpty())
            <x-empty-state icon="chart" title="Tidak ada transaksi" text="Tidak ada peminjaman pada rentang tanggal ini." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Anggota</th>
                            <th>Buku</th>
                            <th>Pinjam</th>
                            <th>Jatuh Tempo</th>
                            <th>Status</th>
                            <th>Denda</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($loans as $loan)
                            <tr>
                                <td class="font-mono text-[11px] text-muted">{{ $loan->code }}</td>
                                <td>
                                    <p class="max-w-[160px] truncate text-xs font-medium text-cream">{{ $loan->user?->name ?? '—' }}</p>
                                    <p class="text-[10px] text-muted">@ {{ $loan->user?->username }}</p>
                                </td>
                                <td class="max-w-[240px] truncate">{{ $loan->items->pluck('title_snapshot')->implode(', ') }}</td>
                                <td>{{ $loan->borrowed_at->format('d M Y') }}</td>
                                <td>{{ $loan->due_at->format('d M Y') }}</td>
                                <td><span class="badge {{ $loan->statusClass() }}">{{ $loan->statusLabel() }}</span></td>
                                <td>
                                    @if ($loan->fines->sum('amount') > 0)
                                        <x-money :value="$loan->fines->sum('amount')" class="font-semibold text-cream" />
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="px-4">{{ $loans->links() }}</div>
    </section>

    @push('scripts')
        <script>
            window.__monthlyChart = {
                labels: @json($monthly['labels']),
                values: @json($monthly['data']),
                label: 'Peminjaman'
            };
        </script>
    @endpush
@endsection
