@extends('layouts.staff')
@section('title', $service ? 'Ubah Jasa' : 'Tambah Jasa')

@php
    $action = $service ? route('admin.services.update', $service) : route('admin.services.store');
@endphp

@section('content')
<div class="mb-3">
    <a href="{{ route('admin.services.index') }}" class="small text-muted"><i class="bi bi-arrow-left"></i> Katalog Jasa</a>
    <h1 class="section-title mt-1">{{ $service ? 'Ubah Jasa' : 'Tambah Jasa' }}</h1>
</div>

<form method="POST" action="{{ $action }}" class="bs-card" style="max-width:720px" novalidate>
    @csrf
    @if ($service) @method('PUT') @endif

    @if ($errors->any())
        <div class="alert alert-bs danger py-2">
            <ul class="mb-0 ps-3">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-12">
            <label class="form-label" for="name">Nama Jasa</label>
            <input id="name" name="name" class="form-control" maxlength="200" value="{{ old('name', $service?->name) }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="service_category_id">Kategori</label>
            <select id="service_category_id" name="service_category_id" class="form-select" required>
                <option value="">Pilih kategori…</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected((string) old('service_category_id', $service?->service_category_id) === (string) $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="price">Harga (Rp)</label>
            <input id="price" name="price" type="number" min="0" max="99999999" step="500" class="form-control" value="{{ old('price', $service ? (int) $service->price : '') }}" required>
        </div>
        <div class="col-12">
            <label class="form-label" for="description">Deskripsi</label>
            <textarea id="description" name="description" rows="3" maxlength="500" class="form-control">{{ old('description', $service?->description) }}</textarea>
        </div>
        <div class="col-12">
            <input type="hidden" name="is_active" value="0">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $service ? $service->is_active : true))>
                <label class="form-check-label" for="is_active">Aktif (dapat dipilih mekanik pada tagihan)</label>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn-bs">Simpan</button>
        <a href="{{ route('admin.services.index') }}" class="btn-ghost">Batal</a>
    </div>
</form>
@endsection