@props(['status'])
@php
    $enum = $status instanceof \App\Enums\OrderStatus ? $status : \App\Enums\OrderStatus::tryFrom((string) $status);
@endphp
<span class="badge-status {{ $enum?->badge() ?? 'muted' }}">{{ $enum?->label() ?? $status }}</span>