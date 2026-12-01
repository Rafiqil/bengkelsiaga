@extends('layouts.staff')
@section('title', 'Rekap Mekanik')

@section('content')
@php
    use App\Support\Money;
    $names = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $keep = ['bulan' => $month, 'tahun' => $year, 'q' => $q ?: null];
@endphp

<div class="mb-3">
    <h1 class="section-title">Rekap &amp; Komisi Mekanik</h1>
    <div class="text-muted small">Order yang sudah lunas pada periode terpilih. Komisi dihitung dari total tagihan.</div>
</div>

<form method="GET" action="{{ route('admin.recap') }}" class="bs-card mb-3">
    @if ($errors->any())
        <div class="alert alert-bs danger py-2 small">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
            <label class="form-label" for="bulan">Bulan</label>
            <select id="bulan" name="bulan" class="form-select">
                @foreach ($names as $n => $label)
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
        <div class="col-md-4">
            <label class="form-label" for="q">Nama Mekanik</label>
            <input id="q" name="q" class="form-control" maxlength="100" value="{{ $q }}">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn-bs btn-sm flex-grow-1">Tampilkan</button>
            <a href="{{ route('admin.recap') }}" class="btn-ghost btn-sm">Reset</a>
        </div>
    </div>
</form>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-4"><x-stat-card label="Order Lunas" :value="$totals['jobs']" :hint="$names[$month].' '.$year" /></div>
    <div class="col-6 col-md-4"><x-stat-card label="Total Tagihan" :value="Money::rp($totals['revenue'])" /></div>
    <div class="col-6 col-md-4"><x-stat-card label="Total Komisi" :value="Money::rp($totals['commission'])" /></div>
</div>

<div class="bs-card mb-3">
    <div class="table-responsive">
        <table class="table table-bs align-middle">
            <thead><tr><th>Mekanik</th><th class="text-center">Order Lunas</th><th class="text-end">Total Tagihan</th><th class="text-center">Komisi (%)</th><th class="text-end">Komisi</th><th></th></tr></thead>
            <tbody>
                @forelse ($rows as $r)
                    <tr>
                        <td class="fw-semibold">{{ $r['mechanic']->user->name }}</td>
                        <td class="text-center">{{ $r['jobs'] }}</td>
                        <td class="text-end">{{ Money::rp($r['revenue']) }}</td>
                        <td class="text-center">{{ rtrim(rtrim(number_format($r['rate'], 2, ',', '.'), '0'), ',') }}%</td>
                        <td class="text-end" style="color:var(--accent-2)">{{ Money::rp($r['commission']) }}</td>
                        <td class="text-end">
                            <a class="btn-ghost btn-sm" href="{{ route('admin.recap', array_filter($keep + ['mekanik' => $r['mechanic']->id])) }}#rincian">Rincian</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada mekanik yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($selected && $detail)
    <div class="bs-card" id="rincian">
        <strong class="d-block mb-2">Rincian {{ $selected->user->name }} · {{ $names[$month] }} {{ $year }}</strong>
        <div class="table-responsive">
            <table class="table table-bs align-middle">
                <thead><tr><th>Order</th><th>Kendaraan</th><th>Dibayar</th><th>Metode</th><th class="text-end">Total</th><th class="text-end">Komisi</th></tr></thead>
                <tbody>
                    @forelse ($detail as $o)
                        <tr>
                            <td class="fw-semibold"><a href="{{ route('admin.orders.show', $o) }}">{{ $o->order_number }}</a></td>
                            <td>{{ $o->vehicle->label() }}</td>
                            <td class="text-muted">{{ $o->paid_at?->translatedFormat('d M Y H:i') }}</td>
                            <td>{{ $o->payment?->methodLabel() ?? '—' }}</td>
                            <td class="text-end">{{ Money::rp($o->total_amount) }}</td>
                            <td class="text-end" style="color:var(--accent-2)">{{ Money::rp((float) $o->total_amount * (float) $selected->commission_rate / 100) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada order lunas pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $detail->links() }}</div>
    </div>
@endif
@endsection