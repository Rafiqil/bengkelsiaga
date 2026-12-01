@extends('layouts.staff')
@section('title', 'Laporan Bulanan')

@section('content')
@php
    use App\Support\Money;
    $methodLabels = ['tunai' => 'Tunai', 'transfer' => 'Transfer Bank', 'qris' => 'QRIS'];
    $period = ['bulan' => $month, 'tahun' => $year];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="section-title">Laporan Bulanan</h1>
        <div class="text-muted small">{{ $monthNames[$month] }} {{ $year }} · berdasarkan pembayaran yang berhasil</div>
    </div>
    <div class="d-flex flex-wrap gap-2 no-print">
        <button type="button" class="btn-ghost btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
        <a href="{{ route('admin.reports.export', $period) }}" class="btn-bs btn-sm"><i class="bi bi-filetype-csv"></i> Ekspor CSV</a>
    </div>
</div>

<form method="GET" action="{{ route('admin.reports') }}" class="bs-card mb-3 no-print">
    @if ($errors->any())
        <div class="alert alert-bs danger py-2 small">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
            <label class="form-label" for="bulan">Bulan</label>
            <select id="bulan" name="bulan" class="form-select">
                @foreach ($monthNames as $n => $label)
                    <option value="{{ $n }}" @selected($month === $n)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="tahun">Tahun</label>
            <select id="tahun" name="tahun" class="form-select">
                @foreach ($years as $y)
                    <option value="{{ $y }}" @selected($year === $y)>{{ $y }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn-bs btn-sm flex-grow-1">Tampilkan</button>
            <a href="{{ route('admin.reports') }}" class="btn-ghost btn-sm">Bulan Ini</a>
        </div>
    </div>
</form>

<div class="row g-3 row-cols-2 row-cols-lg-4 mb-3">
    <div class="col"><x-stat-card label="Total Pendapatan" :value="Money::rp($stats['revenue'])" :hint="$monthNames[$month].' '.$year" /></div>
    <div class="col"><x-stat-card label="Total Transaksi" :value="$stats['count']" hint="Pembayaran berhasil" /></div>
    <div class="col"><x-stat-card label="Order Selesai" :value="$stats['completed']" :hint="'Dibatalkan: '.$stats['cancelled']" /></div>
    <div class="col"><x-stat-card label="Rata-rata Transaksi" :value="Money::rp($stats['average'])" /></div>
</div>

@if ($stats['demo'] > 0)
    <div class="alert alert-bs danger py-2 small">
        <i class="bi bi-exclamation-triangle"></i>
        Pendapatan periode ini mencakup <strong>{{ Money::rp($stats['demo']) }}</strong> dari pembayaran <strong>mode DEMO</strong>
        (bukan transaksi sungguhan).
    </div>
@endif

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="bs-card h-100">
            <strong class="d-block mb-2">Pendapatan per Bulan · {{ $year }}</strong>
            <div class="chart-box"><canvas id="chart-monthly" aria-label="Grafik pendapatan per bulan" role="img"></canvas></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="bs-card h-100">
            <strong class="d-block mb-2">Kategori Layanan · {{ $monthNames[$month] }}</strong>
            @if ($categoryRows->isEmpty())
                <div class="text-muted small py-4 text-center">Belum ada order lunas pada periode ini.</div>
            @else
                <div class="chart-box" style="height:220px"><canvas id="chart-category" aria-label="Grafik kategori layanan" role="img"></canvas></div>
                <div class="table-responsive mt-2">
                    <table class="table table-bs align-middle">
                        <thead><tr><th>Kategori</th><th class="text-center">Order</th><th class="text-end">Pendapatan</th></tr></thead>
                        <tbody>
                            @foreach ($categoryRows as $c)
                                <tr><td>{{ $c['name'] }}</td><td class="text-center">{{ $c['jobs'] }}</td><td class="text-end">{{ Money::rp($c['total']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="bs-card mb-3">
    <strong class="d-block mb-2">Transaksi Harian · {{ $monthNames[$month] }} {{ $year }}</strong>
    <div class="chart-box"><canvas id="chart-daily" aria-label="Grafik transaksi harian" role="img"></canvas></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="bs-card h-100">
            <strong class="d-block mb-2">Metode Pembayaran</strong>
            <div class="table-responsive">
                <table class="table table-bs align-middle">
                    <thead><tr><th>Metode</th><th class="text-center">Transaksi</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                        @forelse ($byMethod as $m)
                            <tr><td>{{ $methodLabels[$m->method] ?? $m->method }}</td><td class="text-center">{{ $m->trx }}</td><td class="text-end">{{ Money::rp($m->total) }}</td></tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">Belum ada transaksi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="bs-card h-100">
            <strong class="d-block mb-2">Layanan Terlaris</strong>
            <div class="table-responsive">
                <table class="table table-bs align-middle">
                    <thead><tr><th>Jasa</th><th class="text-center">Jumlah</th><th class="text-end">Pendapatan</th></tr></thead>
                    <tbody>
                        @forelse ($topServices as $s)
                            <tr><td>{{ $s->name }}</td><td class="text-center">{{ $s->qty }}</td><td class="text-end">{{ Money::rp($s->total) }}</td></tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="bs-card">
    <strong class="d-block mb-2">Detail Transaksi</strong>
    <div class="table-responsive">
        <table class="table table-bs align-middle">
            <thead>
                <tr><th>Dibayar</th><th>Order</th><th>Pelanggan</th><th>Mekanik</th><th>Kendaraan</th><th>Metode</th><th class="text-end">Nominal</th></tr>
            </thead>
            <tbody>
                @forelse ($transactions as $t)
                    <tr>
                        <td class="text-muted">{{ $t->paid_at->translatedFormat('d M Y H:i') }}</td>
                        <td class="fw-semibold"><a href="{{ route('admin.orders.show', $t->order) }}">{{ $t->order->order_number }}</a></td>
                        <td>{{ $t->order->customer->name }}</td>
                        <td>{{ $t->order->mechanic?->user->name ?? '—' }}</td>
                        <td>{{ $t->order->vehicle->label() }}</td>
                        <td>{{ $t->methodLabel() }} @if ($t->is_demo)<span class="badge-status warning">DEMO</span>@endif</td>
                        <td class="text-end">{{ Money::rp($t->amount) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada transaksi pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3 no-print">{{ $transactions->links() }}</div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.js"></script>
<script>window.REPORT = {{ \Illuminate\Support\Js::from($chart) }};</script>
<script src="{{ asset('js/reports.js') }}"></script>
@endpush