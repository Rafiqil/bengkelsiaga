@props(['status'])
@php
    $map = [
        'belum_bayar' => ['Belum Bayar', 'muted'],
        'menunggu' => ['Menunggu', 'warning'],
        'lunas' => ['Lunas', 'success'],
    ];
    [$label, $class] = $map[$status] ?? [$status, 'muted'];
@endphp
<span class="badge-status {{ $class }}">{{ $label }}</span>