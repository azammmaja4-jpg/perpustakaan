@props(['value' => 0, 'prefix' => true])

<span {{ $attributes }}>{{ $prefix ? 'Rp' : '' }}{{ number_format((float) $value, 0, ',', '.') }}</span>
