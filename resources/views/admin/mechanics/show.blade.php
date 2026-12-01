@extends('layouts.staff')
@section('title', $mechanic->user->name)

@section('content')
@php use App\Support\Money; @endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <a href="{{ route('admin.mechanics.index') }}" class="small text-muted"><i class="bi bi-arrow-left"></i> Akun Mekanik</a>
        <h1 class="section-title mt-1">{{ $mechanic->user->name }}</h1>
        <div class="text-muted small">{{ $mechanic->specialization ?? 'Mekanik' }} · {{ $mechanic->phone }} · {{ $mechanic->user->email }}</div>
    </div>
    <div class="d-flex gap-2">
        <span class="badge-status {{ $mechanic->user->is_active ? 'success' : 'danger' }}">{{ $mechanic->user->is_active ? 'Akun Aktif' : 'Nonaktif' }}</span>
        <a href="{{ route('admin.mechanics.edit', $mechanic) }}" class="btn-ghost btn-sm">Ubah</a>
    </div>
</div>

<div class="row g-3 row-cols-2 row-cols-lg-5 mb-3">
    <div class="col"><x-stat-card label="Order Selesai" :value="$stats['selesai']" /></div>
    <div class="col"><x-stat-card label="Order Berjalan" :value="$stats['aktif']" /></div>
    <div class="col"><x-stat-card label="Total Tagihan" :value="Money::rp($stats['revenue'])" /></div>
    <div class="col"><x-stat-card label="Komisi" :value="Money::rp($stats['komisi'])" /></div>
    <div class="col"><x-stat-card label="Rating" :value="$stats['rating'] ? number_format($stats['rating'], 1, ',', '.').' ★' : '—'" :hint="$stats['ulasan'].' ulasan'" /></div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="bs-card">
            <strong class="d-block mb-2">Riwayat Pekerjaan</strong>
            <div class="table-responsive">
                <table class="table table-bs align-middle">
                    <thead><tr><th>Order</th><th>Pelanggan</th><th>Kendaraan</th><th>Status</th><th class="text-end">Total</th><th>Tanggal</th></tr></thead>
                    <tbody>
                        @forelse ($orders as $o)
                            <tr>
                                <td class="fw-semibold"><a href="{{ route('admin.orders.show', $o) }}">{{ $o->order_number }}</a></td>
                                <td>{{ $o->customer->name }}</td>
                                <td>{{ $o->vehicle->label() }}</td>
                                <td><x-status-badge :status="$o->status" /></td>
                                <td class="text-end">{{ (float) $o->total_amount > 0 ? Money::rp($o->total_amount) : '—' }}</td>
                                <td class="text-muted">{{ $o->created_at->translatedFormat('d M Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pekerjaan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $orders->links() }}</div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="bs-card">
            <strong class="d-block mb-2">Ulasan Terbaru</strong>
            @forelse ($reviews as $r)
                <div class="bs-card-2 mb-2">
                    <div style="color:var(--accent-2)">{{ str_repeat('★', $r->rating) }}<span class="text-muted">{{ str_repeat('★', 5 - $r->rating) }}</span></div>
                    @if ($r->comment)<div class="small">{{ $r->comment }}</div>@endif
                    @if ($r->mechanic_feedback)<div class="text-muted small">Masukan: {{ $r->mechanic_feedback }}</div>@endif
                    <div class="text-muted" style="font-size:.72rem">{{ $r->order->order_number }} · {{ $r->created_at->translatedFormat('d M Y') }}</div>
                </div>
            @empty
                <div class="text-muted small">Belum ada ulasan.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection