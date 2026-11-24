@props(['role'])
@php
    $map = [
        'admin' => ['label' => 'Admin', 'icon' => 'shield-check', 'class' => 'badge-burgundy'],
        'vvip' => ['label' => 'VVIP', 'icon' => 'crown', 'class' => 'badge-gold'],
        'pengguna' => ['label' => 'Pengguna', 'icon' => 'user-round', 'class' => 'badge-info'],
    ];
    $item = $map[$role] ?? ['label' => ucfirst($role), 'icon' => 'user', 'class' => 'badge-muted'];
@endphp

<span {{ $attributes->merge(['class' => 'badge '.$item['class']]) }}>
    <x-icon :name="$item['icon']" class="h-3 w-3" />
    {{ $item['label'] }}
</span>
