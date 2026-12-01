@extends('errors.layout')
@section('code', '403')
@section('title', 'Akses ditolak')
@section('message')
@php
    $detail = trim((string) $exception->getMessage());
    $detail = ($detail === '' || $detail === 'This action is unauthorized.')
        ? 'Anda tidak memiliki izin untuk membuka halaman ini.'
        : $detail;
@endphp
{{ $detail }}
@endsection