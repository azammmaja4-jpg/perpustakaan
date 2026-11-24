@extends('layouts.app')

@section('title', 'Log Aktivitas')

@section('content')
    <x-page-header title="Log Aktivitas" subtitle="Jejak audit tindakan pengguna, transaksi, dan perubahan data perpustakaan.">
        <x-slot:breadcrumb>
            <a href="{{ route('dashboard') }}" class="breadcrumb-link">Dashboard</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Aktivitas</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <span class="badge badge-muted">{{ $logs->total() }} catatan</span>
        </x-slot:actions>
    </x-page-header>

    <section class="app-card mb-5 p-4">
        <form method="GET" action="{{ route('admin.activities.index') }}" class="grid gap-3 sm:grid-cols-12">
            <div class="sm:col-span-7">
                <label for="q" class="label">Pencarian</label>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted/60" />
                    <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Deskripsi aktivitas atau username" class="input pl-10">
                </div>
            </div>

            <div class="sm:col-span-4">
                <label for="action" class="label">Jenis Aksi</label>
                <select id="action" name="action" class="input">
                    <option value="">Semua aksi</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2 sm:col-span-1">
                <button type="submit" class="btn-primary h-[42px] w-full" aria-label="Filter"><x-icon name="filter" class="h-4 w-4" /></button>
            </div>
        </form>

        @if (request()->hasAny(['q', 'action']))
            <div class="mt-3 border-t border-white/5 pt-3">
                <a href="{{ route('admin.activities.index') }}" class="text-[11px] text-rose hover:underline">Reset filter</a>
            </div>
        @endif
    </section>

    <section class="table-shell">
        @if ($logs->isEmpty())
            <x-empty-state icon="activity" title="Belum ada aktivitas" text="Aktivitas pengguna dan transaksi akan tercatat otomatis di sini." />
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Aksi</th>
                            <th>Deskripsi</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td>
                                    <p class="text-[11px] font-medium text-cream">{{ $log->created_at->format('d M Y') }}</p>
                                    <p class="text-[10px] text-muted">{{ $log->created_at->format('H:i:s') }} · {{ $log->created_at->diffForHumans() }}</p>
                                </td>
                                <td>
                                    @if ($log->user)
                                        <div class="flex items-center gap-2">
                                            <x-avatar :user="$log->user" size="h-7 w-7" text="text-[10px]" />
                                            <div class="min-w-0">
                                                <p class="truncate text-xs font-medium text-cream">{{ $log->user->name }}</p>
                                                <p class="truncate text-[10px] text-muted">@ {{ $log->user->username }}</p>
                                            </div>
                                        </div>
                                    @else
                                        <span class="badge badge-muted">Sistem</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ str_starts_with($log->action, 'auth.') ? 'badge-info' : (str_contains($log->action, 'deleted') || str_contains($log->action, 'lost') ? 'badge-danger' : 'badge-burgundy') }}">
                                        {{ $log->action }}
                                    </span>
                                </td>
                                <td class="max-w-[420px]">
                                    <p class="line-clamp-2 text-[12px] leading-relaxed text-cream/90">{{ $log->description }}</p>
                                </td>
                                <td class="font-mono text-[10px] text-muted">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="px-4">{{ $logs->links() }}</div>
    </section>
@endsection
