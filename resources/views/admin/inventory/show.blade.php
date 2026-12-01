@extends('layouts.staff')
@section('title', $part->name)

@section('content')
@php
    use App\Support\Money;
    $isAdmin = auth()->user()->isAdmin();
    $typeBadge = ['masuk' => ['Masuk', 'success'], 'keluar' => ['Keluar', 'danger'], 'koreksi' => ['Koreksi', 'info']];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <a href="{{ route('admin.inventory.index') }}" class="small text-muted"><i class="bi bi-arrow-left"></i> Inventori</a>
        <h1 class="section-title mt-1">{{ $part->name }}</h1>
        <div class="text-muted small">SKU {{ $part->sku }} · {{ Money::rp($part->price) }}</div>
    </div>
    @if ($isAdmin)
        <a href="{{ route('admin.inventory.edit', $part) }}" class="btn-ghost btn-sm">Ubah Data</a>
    @endif
</div>

@if ($errors->any())
    <div class="alert alert-bs danger py-2">
        <ul class="mb-0 ps-3">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-4">
        <div class="row g-3 row-cols-2 row-cols-lg-1 mb-3">
            <div class="col">
                <x-stat-card label="Stok Saat Ini" :value="$part->stock"
                             :hint="$part->stock === 0 ? 'Habis' : ($part->isLowStock() ? 'Menipis (min. '.$part->min_stock.')' : 'Minimum '.$part->min_stock)" />
            </div>
            <div class="col"><x-stat-card label="Nilai Stok" :value="Money::rp((float) $part->price * $part->stock)" /></div>
        </div>

        <form method="POST" action="{{ route('admin.inventory.adjust', $part) }}" class="bs-card js-once" novalidate>
            @csrf
            <strong class="d-block mb-2">Catat Mutasi Stok</strong>
            <div class="mb-2">
                <label class="form-label" for="adj-type">Jenis</label>
                <select id="adj-type" name="type" class="form-select" required>
                    <option value="masuk" @selected(old('type', 'masuk') === 'masuk')>Stok masuk (pembelian)</option>
                    <option value="keluar" @selected(old('type') === 'keluar')>Stok keluar (rusak, hilang, dipakai manual)</option>
                    <option value="koreksi" @selected(old('type') === 'koreksi')>Koreksi (stok opname)</option>
                </select>
            </div>
            <div class="mb-2">
                <label class="form-label" for="adj-qty" id="adj-qty-label">Jumlah</label>
                <input id="adj-qty" name="quantity" type="number" min="0" class="form-control" value="{{ old('quantity') }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="adj-note" id="adj-note-label">Catatan (opsional)</label>
                <input id="adj-note" name="note" maxlength="150" class="form-control" value="{{ old('note') }}">
            </div>
            <button type="submit" class="btn-bs w-100">Simpan Mutasi</button>
            <div class="text-muted small mt-2">Stok tidak bisa menjadi negatif. Pengurangan stok otomatis dari order tercatat di riwayat.</div>
        </form>
    </div>

    <div class="col-lg-8">
        <div class="bs-card">
            <strong class="d-block mb-2">Riwayat Mutasi</strong>
            <div class="table-responsive">
                <table class="table table-bs align-middle">
                    <thead><tr><th>Waktu</th><th>Jenis</th><th class="text-end">Jumlah</th><th>Catatan</th><th>Oleh</th></tr></thead>
                    <tbody>
                        @forelse ($transactions as $t)
                            @php
                                [$label, $class] = $typeBadge[$t->type] ?? [$t->type, 'muted'];
                                $sign = $t->type === 'masuk' ? '+' : ($t->type === 'keluar' ? '−' : ($t->quantity >= 0 ? '+' : '−'));
                            @endphp
                            <tr>
                                <td class="text-muted">{{ $t->created_at->translatedFormat('d M Y H:i') }}</td>
                                <td><span class="badge-status {{ $class }}">{{ $label }}</span></td>
                                <td class="text-end fw-semibold">{{ $sign }}{{ abs($t->quantity) }}</td>
                                <td>
                                    {{ $t->note ?: '—' }}
                                    @if ($t->order)
                                        <a href="{{ route('admin.orders.show', $t->order) }}" class="small">({{ $t->order->order_number }})</a>
                                    @endif
                                </td>
                                <td class="text-muted">{{ $t->user?->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada mutasi stok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $transactions->links() }}</div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/inventory.js') }}"></script>
@endpush