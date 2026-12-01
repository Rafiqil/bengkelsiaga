@extends('layouts.staff')
@section('title', $mechanic ? 'Ubah Mekanik' : 'Tambah Mekanik')

@php
    $u = $mechanic?->user;
    $action = $mechanic ? route('admin.mechanics.update', $mechanic) : route('admin.mechanics.store');
@endphp

@section('content')
<div class="mb-3">
    <a href="{{ route('admin.mechanics.index') }}" class="small text-muted"><i class="bi bi-arrow-left"></i> Akun Mekanik</a>
    <h1 class="section-title mt-1">{{ $mechanic ? 'Ubah Mekanik' : 'Tambah Mekanik' }}</h1>
</div>

<form method="POST" action="{{ $action }}" class="bs-card" style="max-width:760px" novalidate>
    @csrf
    @if ($mechanic) @method('PUT') @endif

    @if ($errors->any())
        <div class="alert alert-bs danger py-2">
            <ul class="mb-0 ps-3">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="name">Nama Lengkap</label>
            <input id="name" name="name" class="form-control" maxlength="100" value="{{ old('name', $u?->name) }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="username">Username</label>
            <input id="username" name="username" class="form-control" maxlength="50" value="{{ old('username', $u?->username) }}" autocomplete="off" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="email">Email</label>
            <input id="email" name="email" type="email" class="form-control" maxlength="150" value="{{ old('email', $u?->email) }}" autocomplete="off" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="phone">Nomor Telepon</label>
            <input id="phone" name="phone" class="form-control" inputmode="tel" placeholder="081234567890" value="{{ old('phone', $mechanic?->phone) }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="specialization">Spesialisasi</label>
            <input id="specialization" name="specialization" class="form-control" maxlength="100" placeholder="Motor, Mobil, atau Motor & Mobil" value="{{ old('specialization', $mechanic?->specialization) }}">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="commission_rate">Komisi (%) dari total tagihan</label>
            <input id="commission_rate" name="commission_rate" type="number" min="0" max="100" step="0.01" class="form-control" value="{{ old('commission_rate', $mechanic ? (float) $mechanic->commission_rate : 20) }}" required>
        </div>
        <div class="col-12">
            <label class="form-label" for="address">Alamat</label>
            <textarea id="address" name="address" rows="2" maxlength="300" class="form-control">{{ old('address', $mechanic?->address) }}</textarea>
        </div>
        <div class="col-12">
            <label class="form-label" for="password">Kata Sandi {{ $mechanic ? '(kosongkan jika tidak diubah)' : '' }}</label>
            <input id="password" name="password" type="password" class="form-control" autocomplete="new-password" {{ $mechanic ? '' : 'required' }}>
            <div class="text-muted small mt-1">Minimal 8 karakter, mengandung huruf dan angka.</div>
        </div>
        <div class="col-md-6">
            <input type="hidden" name="is_active" value="0">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $u ? $u->is_active : true))>
                <label class="form-check-label" for="is_active">Akun aktif (dapat login)</label>
            </div>
        </div>
        <div class="col-md-6">
            <input type="hidden" name="is_available" value="0">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="is_available" name="is_available" value="1" @checked(old('is_available', $mechanic ? $mechanic->is_available : true))>
                <label class="form-check-label" for="is_available">Tersedia menerima order</label>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn-bs">Simpan</button>
        <a href="{{ route('admin.mechanics.index') }}" class="btn-ghost">Batal</a>
    </div>
</form>
@endsection