@props(['user', 'size' => 'h-10 w-10', 'text' => 'text-sm'])

@if ($user?->avatar_path)
    <img
        src="{{ asset('storage/'.$user->avatar_path) }}"
        alt="Foto {{ $user->name }}"
        class="{{ $size }} shrink-0 rounded-full border border-white/10 object-cover"
    >
@else
    <span class="{{ $size }} {{ $text }} flex shrink-0 items-center justify-center rounded-full border border-accent/25 bg-gradient-to-br from-primary to-secondary font-semibold text-cream">
        {{ $user?->initials() ?? 'AZ' }}
    </span>
@endif
