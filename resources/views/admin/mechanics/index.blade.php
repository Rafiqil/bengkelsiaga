@extends('layouts.staff')
@section('title', 'Akun Mekanik')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="section-title">Akun Mekanik</h1>
        <div class="text-muted small">Kelola akun, ketersediaan, dan komisi mekanik.</div>
    </div>
    <a href="{{ route('admin.mechanics.create') }}" class="btn-bs btn-sm"><i class="bi bi-plus-lg"></i> Tambah Mekanik</a>
</div>

<form method="GET" action="{{ route('admin.mechanics.index') }}" class="bs-card mb-3">
    @if ($errors->any())
        <div class="alert alert-bs danger py-2 small">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif
    <div class="row g-2 align-items-end">
        <div class="col-md-6">
            <label class="form-label" for="q">Cari</label>
            <input id="q" name="q" class="form-control" maxlength="100" value="{{ request('q') }}" placeholder="Nama, username, email, telepon">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="status">Akun</label>
            <select id="status" name="status" class="form-select">
                <option value="">Semua</option>
                <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
            </select>
        </div>
        <div class="col-6 col-md-3 d-flex gap-2">
            <button type="submit" class="btn-bs btn-sm flex-grow-1">Cari</button>
            <a href="{{ route('admin.mechanics.index') }}" class="btn-ghost btn-sm">Reset</a>
        </div>
    </div>
</form>

<div class="row g-3">
    @forelse ($mechanics as $m)
        <div class="col-md-6">
            <div class="bs-card h-100">
                <div class="d-flex align-items-start gap-3">
                    <span class="brand-logo" style="width:44px;height:44px;font-weight:800">{{ strtoupper(substr($m->user->name, 0, 2)) }}</span>
                    <div class="flex-grow-1" style="min-width:0">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="fw-bold">{{ $m->user->name }}</span>
                            <span class="badge-status {{ $m->user->is_active ? 'success' : 'danger' }}">{{ $m->user->is_active ? 'Akun Aktif' : 'Nonaktif' }}</span>
                            @if ($m->user->is_active)
                                <span class="badge-status {{ $m->is_available ? 'info' : 'muted' }}">{{ $m->is_available ? 'Tersedia' : 'Tidak Tersedia' }}</span>
                            @endif
                        </div>
                        <div class="text-muted small">{{ $m->specialization ?? 'Mekanik' }} · {{ $m->phone }}</div>
                        <div class="text-muted small text-truncate">{{ $m->user->email }} · @{{ $m->user->username }}</div>
                        <div class="small mt-1">
                            <span style="color:var(--accent-2)">{{ $m->reviews_avg_rating ? number_format($m->reviews_avg_rating, 1, ',', '.').' ★' : 'Belum ada rating' }}</span>
                            <span class="text-muted">({{ $m->reviews_count }} ulasan)</span>
                            · {{ $m->completed_orders_count }} order selesai
                            · komisi {{ rtrim(rtrim(number_format((float) $m->commission_rate, 2, ',', '.'), '0'), ',') }}%
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a href="{{ route('admin.mechanics.show', $m) }}" class="btn-ghost btn-sm">Detail</a>
                    <a href="{{ route('admin.mechanics.edit', $m) }}" class="btn-ghost btn-sm">Ubah</a>
                    <form method="POST" action="{{ route('admin.mechanics.toggle', $m) }}"
                          onsubmit="return confirm('{{ $m->user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $m->user->name }}?');">
                        @csrf
                        <button type="submit" class="btn-ghost btn-sm">{{ $m->user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.mechanics.destroy', $m) }}"
                          onsubmit="return confirm('Hapus akun {{ $m->user->name }} secara permanen?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-ghost btn-sm" style="color:#F87171">Hapus</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="bs-card text-center text-muted py-4">Tidak ada mekanik yang cocok.</div></div>
    @endforelse
</div>

<div class="mt-3">{{ $mechanics->links() }}</div>
@endsection