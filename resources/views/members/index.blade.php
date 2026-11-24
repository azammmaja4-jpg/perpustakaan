@extends('layouts.app')

@section('title', 'Anggota')

@section('content')
    <x-page-header title="Manajemen Anggota" subtitle="Kelola akun admin, VVIP, dan pengguna beserta status keanggotaannya.">
        <x-slot:breadcrumb>
            <a href="{{ route('dashboard') }}" class="breadcrumb-link">Dashboard</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Anggota</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <a href="{{ route('admin.members.create') }}" class="btn-primary">
                <x-icon name="plus" class="h-4 w-4" /> Tambah Anggota
            </a>
            <a href="{{ route('admin.members.import-view') }}" class="btn-ghost">
                <x-icon name="upload" class="h-4 w-4" /> Impor CSV
            </a>
            <a href="{{ route('admin.members.export') }}" class="btn-primary">
                <x-icon name="download" class="h-4 w-4" /> Ekspor Anggota
            </a>
        </x-slot:actions>
    </x-page-header>

    <section class="app-card mb-5 p-4">
        <form method="GET" action="{{ route('admin.members.index') }}" class="grid gap-3 md:grid-cols-12">
            <div class="md:col-span-6">
                <label for="q" class="label">Pencarian</label>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted/60" />
                    <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Nama, username, atau email" class="input pl-10">
                </div>
            </div>

            <div class="md:col-span-3">
                <label for="role" class="label">Role</label>
                <select id="role" name="role" class="input">
                    <option value="">Semua role</option>
                    <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                    <option value="vvip" @selected(request('role') === 'vvip')>VVIP</option>
                    <option value="pengguna" @selected(request('role') === 'pengguna')>Pengguna</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="input">
                    <option value="">Semua</option>
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                </select>
            </div>

            <div class="flex items-end gap-2 md:col-span-1">
                <button type="submit" class="btn-primary h-[42px] w-full" aria-label="Filter"><x-icon name="filter" class="h-4 w-4" /></button>
            </div>
        </form>
    </section>

    <section class="table-shell">
        @if ($members->isEmpty())
            <x-empty-state icon="users" title="Anggota tidak ditemukan" text="Tambahkan anggota baru atau ubah kata kunci pencarian.">
                <a href="{{ route('admin.members.create') }}" class="btn-primary">Tambah Anggota</a>
            </x-empty-state>
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Anggota</th>
                            <th>Kontak</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Pinjaman</th>
                            <th>Terdaftar</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($members as $member)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <x-avatar :user="$member" size="h-9 w-9" text="text-[11px]" />
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.members.show', $member) }}" class="block max-w-[200px] truncate font-medium text-cream hover:text-rose">{{ $member->name }}</a>
                                            <p class="text-[11px] text-muted">@ {{ $member->username }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <p class="max-w-[200px] truncate text-[12px] text-cream/90">{{ $member->email }}</p>
                                    <p class="text-[10px] text-muted">{{ $member->phone ?? '—' }}</p>
                                </td>
                                <td><x-role-badge :role="$member->role" /></td>
                                <td>
                                    <span class="badge {{ $member->status === 'active' ? 'badge-success' : 'badge-muted' }}">
                                        {{ $member->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="font-semibold text-cream">{{ $member->loans_count }}</span>
                                    <span class="text-[11px] text-muted">transaksi</span>
                                </td>
                                <td class="text-[11px] text-muted">{{ $member->created_at->format('d M Y') }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.members.show', $member) }}" class="icon-btn !h-8 !w-8" title="Detail" aria-label="Detail anggota">
                                            <x-icon name="eye" class="h-3.5 w-3.5" />
                                        </a>
                                        <a href="{{ route('admin.members.edit', $member) }}" class="icon-btn !h-8 !w-8" title="Edit" aria-label="Edit anggota">
                                            <x-icon name="pencil" class="h-3.5 w-3.5" />
                                        </a>
                                        @if ($member->id !== auth()->id())
                                            <form method="POST" action="{{ route('admin.members.destroy', $member) }}" data-confirm="Hapus anggota {{ $member->username }}? Anggota dengan riwayat transaksi tidak dapat dihapus." data-confirm-title="Hapus anggota">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="icon-btn !h-8 !w-8 hover:!border-danger/40 hover:!text-danger" title="Hapus" aria-label="Hapus anggota">
                                                    <x-icon name="trash" class="h-3.5 w-3.5" />
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="px-4">{{ $members->links() }}</div>
    </section>
@endsection
