@extends('errors.layout')
@section('code', '429')
@section('title', 'Terlalu banyak permintaan')
@section('message')
@php
    $retry = (int) (method_exists($exception, 'getHeaders') ? ($exception->getHeaders()['Retry-After'] ?? 0) : 0);
@endphp
Terlalu banyak permintaan dari perangkat Anda. @if ($retry > 0) Coba lagi dalam {{ $retry }} detik. @else Tunggu sebentar lalu coba lagi. @endif
@endsection