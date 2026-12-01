@extends('layouts.staff')
@section('title', 'Inventori')

@section('content')
@php
    use App\Support\Money;
    $isAdmin = auth()->user()->isAdmin();
    $typeLabels = ['motor' => 'Motor', 'mobil' => 'Mobil', 'semua' => 'Semua'];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="section-title">Inventori &amp; Katalog Jasa</h1>
        <div class="text-muted small">Pantau stok suku cadang dan catat mutasi stok.</div>
    </div>
    @if ($isAdmin)
        <a href="{{ route('admin.inventory.create') }}" class="btn-bs btn-sm"><i class="bi bi-plus-lg"></i> Tambah Suku Cadang</a>
    @endif
</div>

<x-inventory-tabs active="parts" />

<div class="row g-3 row-cols-2 row-cols-lg-4 mb-3">
    <div class="col"><x-stat-card label="Jenis Suku Cadang" :value="$stats['items']" /></div>
    <div class="col"><x-stat-card label="Stok Menipis" :value="$stats['menipis']" hint="Di bawah atau sama dengan batas minimum" /></div>
    <div class="col"><x-stat-card label="Stok Habis" :value="$stats['habis']" /></div>
    <div class="col"><x-stat-card label="Nilai Persediaan" :value="Money::rp($stats['nilai'])" hint="Harga jual x stok" /></div>
</div>

@if ($stats['menipis'] + $stats['habis'] > 0)
    <div class="alert alert-bs danger py-2 small">
        <i class="bi bi-exclamation-triangle"></i>
        Perhatian:
        <a href="{{ route('admin.inventory.index', ['stok' => 'menipis']) }}" class="fw-bold">{{ $stats['menipis'] }} menipis</a>
        dan
        <a href="{{ route('admin.inventory.index', ['stok' => 'habis']) }}" class="fw-bold">{{ $stats['habis'] }} habis</a>.
    </div>
@endif

<form method="GET" action="{{ route('admin.inventory.index') }}" class="bs-card mb-3">
    @if ($errors->any())
        <div class="alert alert-bs danger py-2 small">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="q">Cari</label>
            <input id="q" name="q" class="form-control" maxlength="100" value="{{ request('q') }}" placeholder="Nama atau SKU">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="jenis">Kendaraan</label>
            <select id="jenis" name="jenis" class="form-select">
                <option value="">Semua</option>
                @foreach ($typeLabels as $v => $l)<option value="{{ $v }}" @selected(request('jenis') === $v)>{{ $l }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="stok">Stok</label>
            <select id="stok" name="stok" class="form-select">
                <option value="">Semua</option>
                <option value="menipis" @selected(request('stok') === 'menipis')>Menipis</option>
                <option value="habis" @selected(request('stok') === 'habis')>Habis</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="status">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">Semua</option>
                <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
            </select>
        </div>
        <div class="col-6 col-md-2 d-flex gap-2">
            <button type="submit" class="btn-bs btn-sm flex-grow-1">Terapkan</button>
            <a href="{{ route('admin.inventory.index') }}" class="btn-ghost btn-sm">Reset</a>
        </div>
    </div>
</form>

<div class="bs-card">
    <div class="table-responsive">
        <table class="table table-bs align-middle">
            <thead>
                <tr><th>SKU</th><th>Nama</th><th>Kendaraan</th><th class="text-end">Harga</th><th class="text-center">Stok</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($parts as $p)
                    <tr>
                        <td class="text-muted">{{ $p->sku }}</td>
                        <td class="fw-semibold">{{ $p->name }}</td>
                        <td>{{ $typeLabels[$p->vehicle_type] ?? $p->vehicle_type }}</td>
                        <td class="text-end">{{ Money::rp($p->price) }}</td>
                        <td class="text-center">
                            {{ $p->stock }}
                            @if ($p->stock === 0)
                                <span class="badge-status danger">Habis</span>
                            @elseif ($p->isLowStock())
                                <span class="badge-status warning">Menipis</span>
                            @endif
                            <div class="text-muted" style="font-size:.7rem">min. {{ $p->min_stock }}</div>
                        </td>
                        <td><span class="badge-status {{ $p->is_active ? 'success' : 'muted' }}">{{ $p->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="text-end">
                            <div class="d-flex flex-wrap justify-content-end gap-1">
                                <a href="{{ route('admin.inventory.show', $p) }}" class="btn-ghost btn-sm">Stok</a>
                                @if ($isAdmin)
                                    <a href="{{ route('admin.inventory.edit', $p) }}" class="btn-ghost btn-sm">Ubah</a>
                                    <form method="POST" action="{{ route('admin.inventory.destroy', $p) }}"
                                          onsubmit="return confirm('Hapus {{ $p->name }}? Suku cadang yang pernah dipakai di order tidak dapat dihapus.');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-ghost btn-sm" style="color:#F87171">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada suku cadang yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $parts->links() }}</div>
</div>
@endsection