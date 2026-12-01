@extends('layouts.staff')
@section('title', $part ? 'Ubah Suku Cadang' : 'Tambah Suku Cadang')

@php
    $action = $part ? route('admin.inventory.update', $part) : route('admin.inventory.store');
@endphp

@section('content')
<div class="mb-3">
    <a href="{{ route('admin.inventory.index') }}" class="small text-muted"><i class="bi bi-arrow-left"></i> Inventori</a>
    <h1 class="section-title mt-1">{{ $part ? 'Ubah Suku Cadang' : 'Tambah Suku Cadang' }}</h1>
</div>

<form method="POST" action="{{ $action }}" class="bs-card" style="max-width:720px" novalidate>
    @csrf
    @if ($part) @method('PUT') @endif

    @if ($errors->any())
        <div class="alert alert-bs danger py-2">
            <ul class="mb-0 ps-3">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label" for="sku">SKU</label>
            <input id="sku" name="sku" class="form-control text-uppercase" maxlength="40" value="{{ old('sku', $part?->sku) }}" required>
        </div>
        <div class="col-md-8">
            <label class="form-label" for="name">Nama Suku Cadang</label>
            <input id="name" name="name" class="form-control" maxlength="150" value="{{ old('name', $part?->name) }}" required>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="vehicle_type">Untuk Kendaraan</label>
            <select id="vehicle_type" name="vehicle_type" class="form-select" required>
                @foreach (['semua' => 'Semua', 'motor' => 'Motor', 'mobil' => 'Mobil'] as $v => $l)
                    <option value="{{ $v }}" @selected(old('vehicle_type', $part?->vehicle_type ?? 'semua') === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="price">Harga Jual (Rp)</label>
            <input id="price" name="price" type="number" min="0" max="99999999" step="500" class="form-control" value="{{ old('price', $part ? (int) $part->price : '') }}" required>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="min_stock">Batas Stok Minimum</label>
            <input id="min_stock" name="min_stock" type="number" min="0" class="form-control" value="{{ old('min_stock', $part?->min_stock ?? 5) }}" required>
        </div>

        @unless ($part)
            <div class="col-md-4">
                <label class="form-label" for="stock">Stok Awal</label>
                <input id="stock" name="stock" type="number" min="0" class="form-control" value="{{ old('stock', 0) }}" required>
            </div>
        @else
            <div class="col-12">
                <div class="bs-card-2 small">
                    Stok saat ini: <strong>{{ $part->stock }}</strong>.
                    Stok tidak diubah dari formulir ini agar setiap perubahan tercatat.
                    <a href="{{ route('admin.inventory.show', $part) }}">Catat mutasi stok</a>.
                </div>
            </div>
        @endunless

        <div class="col-12">
            <input type="hidden" name="is_active" value="0">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $part ? $part->is_active : true))>
                <label class="form-check-label" for="is_active">Aktif (dapat dipilih mekanik pada tagihan)</label>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn-bs">Simpan</button>
        <a href="{{ route('admin.inventory.index') }}" class="btn-ghost">Batal</a>
    </div>
</form>
@endsection