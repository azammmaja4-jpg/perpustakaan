@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
    @php
        $unread = auth()->user()->unreadNotifications()->count();
    @endphp

    <x-page-header title="Pusat Notifikasi" subtitle="Pengingat jatuh tempo, peringatan keterlambatan, dan pembaruan status pembayaran denda.">
        <x-slot:breadcrumb>
            <a href="{{ route('dashboard') }}" class="breadcrumb-link">Dashboard</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <span>Notifikasi</span>
        </x-slot:breadcrumb>

        <x-slot:actions>
            <span class="badge {{ $unread > 0 ? 'badge-warning' : 'badge-muted' }}">{{ $unread }} belum dibaca</span>
            @if ($unread > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn-ghost">
                        <x-icon name="check-check" class="h-4 w-4" /> Tandai semua dibaca
                    </button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($notifications->isEmpty())
        <div class="app-card">
            <x-empty-state icon="bell" title="Belum ada notifikasi" text="Notifikasi akan muncul di sini saat buku mendekati jatuh tempo, terlambat, atau pembayaran denda diperbarui." />
        </div>
    @else
        <div class="space-y-3">
            @foreach ($notifications as $notification)
                @php
                    $tone = $notification->data['tone'] ?? 'muted';
                    $icon = $notification->data['icon'] ?? 'bell';
                    $toneClass = match ($tone) {
                        'danger' => 'border-danger/20 bg-danger/10 text-danger',
                        'warning' => 'border-warning/20 bg-warning/10 text-warning',
                        'success' => 'border-success/20 bg-success/10 text-success',
                        default => 'border-white/10 bg-white/5 text-muted',
                    };
                @endphp
                <div class="app-card flex flex-col gap-4 p-4 sm:flex-row sm:items-start sm:p-5 {{ is_null($notification->read_at) ? 'border-accent/25' : '' }}">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border {{ $toneClass }}">
                        <x-icon :name="$icon" class="h-4 w-4" />
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-semibold text-cream">{{ $notification->data['title'] ?? 'Notifikasi' }}</h2>
                            @if (is_null($notification->read_at))
                                <span class="badge badge-warning">Baru</span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs leading-relaxed text-muted">{{ $notification->data['message'] ?? '' }}</p>
                        <p class="mt-2 text-[10px] uppercase tracking-wider text-muted/60">
                            {{ $notification->created_at->translatedFormat('d M Y H:i') }} · {{ $notification->created_at->diffForHumans() }}
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            <button type="submit" class="btn-primary btn-sm">
                                <x-icon name="arrow-right" class="h-3.5 w-3.5" /> Buka
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-5">{{ $notifications->links() }}</div>
    @endif
@endsection
