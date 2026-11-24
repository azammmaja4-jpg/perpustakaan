@extends('layouts.app')

@section('title', 'Detail Peminjaman '.$loan->code)

@section('content')
    @php($user = auth()->user())
    @php($isAdmin = $user->isAdmin())

    <x-page-header title="Detail Peminjaman" :subtitle="$loan->code">
        <x-slot:breadcrumb>
            <a href="{{ $isAdmin ? route('admin.loans.index') : route('loans.index') }}" class="breadcrumb-link">Peminjaman</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span class="font-mono text-[11px]">{{ $loan->code }}</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <a href="{{ $isAdmin ? route('admin.loans.index') : route('loans.index') }}" class="btn-ghost">
                <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
            </a>
            <span class="badge {{ $loan->statusClass() }}">{{ $loan->statusLabel() }}</span>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="space-y-6">
            <section class="app-card p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">Kode Transaksi</p>
                        <p class="mt-1 font-mono text-lg font-semibold text-cream">{{ $loan->code }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">Status</p>
                        <div class="mt-1.5"><span class="badge {{ $loan->statusClass() }}">{{ $loan->statusLabel() }}</span></div>
                    </div>
                </div>

                <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Tanggal Pinjam</p>
                        <p class="mt-1 text-sm font-semibold text-cream">{{ $loan->borrowed_at->format('d M Y') }}</p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Jatuh Tempo</p>
                        <p class="mt-1 text-sm font-semibold {{ $loan->isOverdue() ? 'text-danger' : 'text-cream' }}">{{ $loan->due_at->format('d M Y') }}</p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Tanggal Kembali</p>
                        <p class="mt-1 text-sm font-semibold text-cream">{{ $loan->returned_at?->format('d M Y') ?? '—' }}</p>
                    </div>
                    <div class="rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Keterlambatan</p>
                        <p class="mt-1 text-sm font-semibold {{ $loan->lateDays() > 0 ? 'text-danger' : 'text-cream' }}">{{ $loan->lateDays() }} hari</p>
                    </div>
                </div>

                @if ($loan->notes)
                    <div class="mt-4 rounded-xl border border-white/5 bg-white/[0.02] p-3.5">
                        <p class="text-[10px] uppercase tracking-[0.14em] text-muted">Catatan Petugas</p>
                        <p class="mt-1 text-xs leading-relaxed text-cream/80">{{ $loan->notes }}</p>
                    </div>
                @endif
            </section>

            <section class="app-card p-5 sm:p-6">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-cream">Buku yang Dipinjam</h2>
                        <p class="mt-1 text-xs text-muted">{{ $loan->items->count() }} item dalam transaksi ini.</p>
                    </div>
                    <span class="badge badge-muted">7 hari</span>
                </div>

                <div class="space-y-3">
                    @foreach ($loan->items as $item)
                        <div class="flex gap-3.5 rounded-xl border border-white/5 bg-white/[0.02] p-3">
                            <x-book-cover :book="$item->book" class="h-24 w-[68px] shrink-0 rounded-lg" />
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="line-clamp-2 text-sm font-semibold text-cream">{{ $item->title_snapshot }}</p>
                                        <p class="mt-1 text-[11px] text-muted">{{ $item->book?->author ?? '—' }} · {{ $item->book?->category?->name ?? '—' }}</p>
                                    </div>
                                    <span class="badge {{ $item->status === 'active' ? 'badge-warning' : ($item->status === 'lost' ? 'badge-danger' : 'badge-success') }}">
                                        {{ $item->status === 'active' ? 'Dipinjam' : ($item->status === 'lost' ? 'Hilang' : 'Dikembalikan') }}
                                    </span>
                                </div>
                                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-muted">
                                    <span>Harga snapshot: <x-money :value="$item->price_snapshot" class="font-medium text-cream" /></span>
                                    @if ($item->returned_at)
                                        <span>Dikembalikan: {{ $item->returned_at->format('d M Y') }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="table-shell">
                <div class="border-b border-white/10 px-5 py-4">
                    <h2 class="font-display text-lg font-semibold text-cream">Denda Transaksi</h2>
                    <p class="mt-1 text-xs text-muted">Denda keterlambatan dan ganti rugi buku hilang yang tercatat.</p>
                </div>

                @if ($loan->fines->isEmpty())
                    <x-empty-state icon="receipt" title="Tidak ada denda" text="Transaksi ini tidak memiliki denda tercatat." />
                @else
                    <div class="table-scroll">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Jenis</th>
                                    <th>Terlambat</th>
                                    <th>Nominal</th>
                                    <th>Status</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($loan->fines as $fine)
                                    <tr>
                                        <td class="font-medium text-cream">{{ $fine->typeLabel() }}</td>
                                        <td>{{ $fine->days_late }} hari</td>
                                        <td class="font-semibold text-cream"><x-money :value="$fine->amount" /></td>
                                        <td><span class="badge {{ $fine->statusClass() }}">{{ $fine->statusLabel() }}</span></td>
                                        <td class="text-right">
                                            <a href="{{ $isAdmin ? route('admin.fines.show', $fine) : route('fines.show', $fine) }}" class="btn-ghost btn-sm">Detail</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <aside class="space-y-5">
            <section class="app-card p-5">
                <h2 class="font-display text-lg font-semibold text-cream">Anggota</h2>
                <div class="mt-4 flex items-center gap-3">
                    <x-avatar :user="$loan->user" size="h-12 w-12" text="text-sm" />
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-cream">{{ $loan->user?->name }}</p>
                        <p class="truncate text-[11px] text-muted">{{ $loan->user?->email }}</p>
                    </div>
                </div>
                <div class="mt-3 flex flex-wrap gap-2">
                    <x-role-badge :role="$loan->user?->role ?? 'pengguna'" />
                    <span class="badge {{ $loan->user?->status === 'active' ? 'badge-success' : 'badge-muted' }}">{{ $loan->user?->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
                <div class="mt-4 space-y-2 border-t border-white/5 pt-3 text-[11px]">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-muted">Username</span>
                        <span class="truncate font-medium text-cream">{{ $loan->user?->username }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-muted">Telepon</span>
                        <span class="truncate font-medium text-cream">{{ $loan->user?->phone ?? '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-muted">Diproses oleh</span>
                        <span class="truncate font-medium text-cream">{{ $loan->processor?->name ?? 'Mandiri' }}</span>
                    </div>
                </div>
                @if ($isAdmin)
                    <a href="{{ route('admin.members.show', $loan->user) }}" class="btn-ghost btn-sm mt-4 w-full">Lihat Profil Anggota</a>
                @endif
            </section>

            @if ($isAdmin && $loan->status === 'active')
                <section class="app-card p-5">
                    <h2 class="font-display text-lg font-semibold text-cream">Tindakan Petugas</h2>
                    <p class="mt-1 text-[11px] leading-relaxed text-muted">Catat pengembalian atau laporkan buku hilang. Denda dihitung otomatis oleh sistem.</p>

                    <form method="POST" action="{{ route('admin.loans.return', $loan) }}" class="mt-4 space-y-3" data-confirm="Proses pengembalian buku untuk {{ $loan->code }}?" data-confirm-title="Konfirmasi pengembalian">
                        @csrf
                        <div>
                            <label for="return_notes" class="label">Catatan Pengembalian</label>
                            <textarea id="return_notes" name="notes" rows="2" maxlength="500" class="input" placeholder="Opsional..."></textarea>
                        </div>
                        <button type="submit" class="btn-primary w-full">
                            <x-icon name="circle-check" class="h-4 w-4" /> Proses Pengembalian
                        </button>
                    </form>

                    <div class="my-4 divider"></div>

                    <form method="POST" action="{{ route('admin.loans.lost', $loan) }}" class="space-y-3" data-confirm="Tandai buku pada {{ $loan->code }} sebagai hilang? Ganti rugi akan dibuat otomatis." data-confirm-title="Laporkan buku hilang">
                        @csrf
                        <div>
                            <label for="lost_notes" class="label">Catatan Kehilangan</label>
                            <textarea id="lost_notes" name="notes" rows="2" maxlength="500" class="input" placeholder="Kronologi singkat..."></textarea>
                        </div>
                        <button type="submit" class="btn-danger w-full">
                            <x-icon name="alert-triangle" class="h-4 w-4" /> Tandai Hilang
                        </button>
                    </form>
                </section>
            @endif

            <section class="app-card p-5">
                <h2 class="font-display text-lg font-semibold text-cream">Linimasa</h2>
                <ol class="mt-4 space-y-4">
                    <li class="flex gap-3">
                        <span class="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-accent/25 bg-primary/30 text-rose"><x-icon name="book-open" class="h-3 w-3" /></span>
                        <div>
                            <p class="text-xs font-semibold text-cream">Dipinjam</p>
                            <p class="text-[11px] text-muted">{{ $loan->borrowed_at->format('d M Y') }}</p>
                        </div>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-warning/25 bg-warning/10 text-warning"><x-icon name="calendar" class="h-3 w-3" /></span>
                        <div>
                            <p class="text-xs font-semibold text-cream">Jatuh Tempo</p>
                            <p class="text-[11px] text-muted">{{ $loan->due_at->format('d M Y') }}</p>
                        </div>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full border {{ $loan->returned_at ? 'border-success/25 bg-success/10 text-success' : 'border-white/10 bg-white/5 text-muted' }}"><x-icon name="circle-check" class="h-3 w-3" /></span>
                        <div>
                            <p class="text-xs font-semibold text-cream">{{ $loan->status === 'lost' ? 'Dilaporkan Hilang' : 'Dikembalikan' }}</p>
                            <p class="text-[11px] text-muted">{{ $loan->returned_at?->format('d M Y') ?? 'Belum dikembalikan' }}</p>
                        </div>
                    </li>
                </ol>
            </section>
        </aside>
    </div>
@endsection
