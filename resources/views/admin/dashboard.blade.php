@extends('layouts.staff')
@section('title', 'Transaksi & Order')

@section('content')
@php use App\Support\Money; @endphp

<div class="mb-3">
    <h1 class="section-title">Transaksi &amp; Order</h1>
    <div class="text-muted small">Pantau semua order dan transaksi bengkel.</div>
</div>

<div class="row g-3 row-cols-2 row-cols-lg-5 mb-4">
    <div class="col"><x-stat-card label="Total Order" :value="$stats['total']" /></div>
    <div class="col"><x-stat-card label="Menunggu Mekanik" :value="$stats['menunggu']" /></div>
    <div class="col"><x-stat-card label="Order Aktif" :value="$stats['aktif']" /></div>
    <div class="col"><x-stat-card label="Selesai" :value="$stats['selesai']" /></div>
    <div class="col"><x-stat-card label="Total Transaksi" :value="Money::rp($stats['transaksi'])" hint="Pembayaran lunas" /></div>
</div>

@if ($pendingPayments->isNotEmpty())
    <div class="bs-card mb-3">
        <strong class="d-block mb-2"><i class="bi bi-hourglass-split"></i> Pembayaran Menunggu Konfirmasi</strong>
        <div class="table-responsive">
            <table class="table table-bs align-middle">
                <thead><tr><th>Order</th><th>Pelanggan</th><th>Metode</th><th class="text-end">Nominal</th><th></th></tr></thead>
                <tbody>
                    @foreach ($pendingPayments as $p)
                        <tr>
                            <td class="fw-semibold"><a href="{{ route('admin.orders.show', $p->order) }}">{{ $p->order->order_number }}</a></td>
                            <td>{{ $p->order->customer->name }}</td>
                            <td>{{ $p->methodLabel() }}</td>
                            <td class="text-end">{{ Money::rp($p->amount) }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.payments.confirm', $p) }}" class="js-confirm"
                                      onsubmit="return confirm('Konfirmasi {{ $p->methodLabel() }} {{ Money::rp($p->amount) }} untuk order {{ $p->order->order_number }} sudah diterima?');">
                                    @csrf
                                    <button type="submit" class="btn-bs btn-sm">Konfirmasi Diterima</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- FILTER --}}
<form method="GET" action="{{ route('admin.dashboard') }}" class="bs-card mb-3">
    @if ($errors->any())
        <div class="alert alert-bs danger py-2 small">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="q">Cari</label>
            <input id="q" name="q" class="form-control" maxlength="100" value="{{ request('q') }}"
                   placeholder="No. order, pelanggan, WhatsApp, plat, mekanik">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="status">Status Order</label>
            <select id="status" name="status" class="form-select">
                <option value="">Semua</option>
                @foreach (\App\Enums\OrderStatus::cases() as $s)
                    <option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="payment">Pembayaran</label>
            <select id="payment" name="payment" class="form-select">
                <option value="">Semua</option>
                <option value="belum_bayar" @selected(request('payment') === 'belum_bayar')>Belum Bayar</option>
                <option value="menunggu" @selected(request('payment') === 'menunggu')>Menunggu</option>
                <option value="lunas" @selected(request('payment') === 'lunas')>Lunas</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="from">Dari Tanggal</label>
            <input id="from" type="date" name="from" class="form-control" value="{{ request('from') }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="to">Sampai Tanggal</label>
            <input id="to" type="date" name="to" class="form-control" value="{{ request('to') }}">
        </div>
    </div>
    <div class="d-flex gap-2 mt-3">
        <button type="submit" class="btn-bs btn-sm"><i class="bi bi-funnel"></i> Terapkan</button>
        <a href="{{ route('admin.dashboard') }}" class="btn-ghost btn-sm">Reset</a>
    </div>
</form>

<div class="bs-card">
    <div class="table-responsive">
        <table class="table table-bs align-middle">
            <thead>
                <tr>
                    <th>Order</th><th>Pelanggan</th><th>Mekanik</th><th>Kendaraan</th><th>Layanan</th>
                    <th class="text-end">Nominal</th><th>Status</th><th>Bayar</th><th>Tanggal</th><th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td class="fw-semibold">{{ $order->order_number }}</td>
                        <td>{{ $order->customer->name }}</td>
                        <td>{{ $order->mechanic?->user->name ?? '—' }}</td>
                        <td>{{ $order->vehicle->label() }}<div class="text-muted" style="font-size:.72rem">{{ $order->vehicle->plate_number }}</div></td>
                        <td>{{ $order->category?->name ?? '—' }}</td>
                        <td class="text-end">{{ (float) $order->total_amount > 0 ? Money::rp($order->total_amount) : '—' }}</td>
                        <td><x-status-badge :status="$order->status" /></td>
                        <td><x-payment-badge :status="$order->payment_status" /></td>
                        <td class="text-muted">{{ $order->created_at->translatedFormat('d M Y H:i') }}</td>
                        <td class="text-end"><a href="{{ route('admin.orders.show', $order) }}" class="btn-ghost btn-sm">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-muted py-4">Tidak ada order yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
</div>
@endsection