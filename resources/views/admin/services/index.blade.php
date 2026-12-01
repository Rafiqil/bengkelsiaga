@extends('layouts.staff')
@section('title', 'Katalog Jasa')

@section('content')
@php
    use App\Support\Money;
    $isAdmin = auth()->user()->isAdmin();
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="section-title">Inventori &amp; Katalog Jasa</h1>
        <div class="text-muted small">Daftar jasa dan harga yang dapat dipilih mekanik pada tagihan.</div>
    </div>
    @if ($isAdmin)
        <a href="{{ route('admin.services.create') }}" class="btn-bs btn-sm"><i class="bi bi-plus-lg"></i> Tambah Jasa</a>
    @endif
</div>

<x-inventory-tabs active="services" />

<div class="row g-3 mb-3">
    <div class="col-4"><x-stat-card label="Total Jasa" :value="$stats['total']" /></div>
    <div class="col-4"><x-stat-card label="Aktif" :value="$stats['aktif']" /></div>
    <div class="col-4"><x-stat-card label="Nonaktif" :value="$stats['nonaktif']" /></div>
</div>

<form method="GET" action="{{ route('admin.services.index') }}" class="bs-card mb-3">
    @if ($errors->any())
        <div class="alert alert-bs danger py-2 small">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="q">Cari</label>
            <input id="q" name="q" class="form-control" maxlength="100" value="{{ request('q') }}" placeholder="Nama atau deskripsi jasa">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="kategori">Kategori</label>
            <select id="kategori" name="kategori" class="form-select">
                <option value="">Semua</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected((string) request('kategori') === (string) $c->id)>{{ $c->name }}</option>@endforeach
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
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn-bs btn-sm flex-grow-1">Terapkan</button>
            <a href="{{ route('admin.services.index') }}" class="btn-ghost btn-sm">Reset</a>
        </div>
    </div>
</form>

<div class="bs-card">
    <div class="table-responsive">
        <table class="table table-bs align-middle">
            <thead><tr><th>Jasa</th><th>Kategori</th><th class="text-end">Harga</th><th>Status</th>@if ($isAdmin)<th></th>@endif</tr></thead>
            <tbody>
                @forelse ($services as $s)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $s->name }}</div>
                            @if ($s->description)<div class="text-muted" style="font-size:.74rem">{{ $s->description }}</div>@endif
                        </td>
                        <td>{{ $s->category?->name ?? '—' }}</td>
                        <td class="text-end">{{ Money::rp($s->price) }}</td>
                        <td><span class="badge-status {{ $s->is_active ? 'success' : 'muted' }}">{{ $s->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        @if ($isAdmin)
                            <td class="text-end">
                                <div class="d-flex flex-wrap justify-content-end gap-1">
                                    <a href="{{ route('admin.services.edit', $s) }}" class="btn-ghost btn-sm">Ubah</a>
                                    <form method="POST" action="{{ route('admin.services.toggle', $s) }}">
                                        @csrf
                                        <button type="submit" class="btn-ghost btn-sm">{{ $s->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.services.destroy', $s) }}"
                                          onsubmit="return confirm('Hapus jasa {{ $s->name }}? Riwayat tagihan lama tetap utuh.');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-ghost btn-sm" style="color:#F87171">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $isAdmin ? 5 : 4 }}" class="text-center text-muted py-4">Tidak ada jasa yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $services->links() }}</div>
</div>
@endsection