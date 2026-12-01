@extends('layouts.staff')
@section('title', 'Beranda Mekanik')

@section('content')
@php
    $freshLocation = $mechanic->last_latitude !== null
        && $mechanic->last_located_at
        && $mechanic->last_located_at->gt(now()->subMinutes(30));
@endphp

<div class="bs-card d-flex flex-wrap align-items-center gap-3 mb-3">
    <span class="brand-logo" style="width:46px;height:46px;font-weight:800">
        {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
    </span>
    <div class="flex-grow-1">
        <div class="fw-bold">Halo, {{ auth()->user()->name }}</div>
        <div class="text-muted small">{{ $mechanic->specialization ?? 'Mekanik' }} · {{ $mechanic->phone }}</div>
    </div>
    <span class="badge-status {{ $mechanic->is_available ? 'success' : 'muted' }}">
        {{ $mechanic->is_available ? 'Aktif' : 'Tidak Aktif' }}
    </span>
    <form method="POST" action="{{ route('mechanic.availability') }}">
        @csrf
        <button type="submit" class="btn-ghost btn-sm">
            {{ $mechanic->is_available ? 'Set Tidak Aktif' : 'Set Aktif' }}
        </button>
    </form>
</div>

@unless ($mechanic->is_available)
    <div class="alert alert-bs danger py-2 small">
        <i class="bi bi-exclamation-triangle"></i> Status Anda Tidak Aktif, sehingga Anda tidak dapat menerima order baru.
    </div>
@endunless

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><x-stat-card label="Komisi (sudah dibayar)" :value="\App\Support\Money::rp($stats['komisi'])" /></div>
    <div class="col-6 col-lg-3"><x-stat-card label="Order Selesai" :value="$stats['selesai']" /></div>
    <div class="col-6 col-lg-3"><x-stat-card label="Rating" :value="$stats['rating'] ? number_format($stats['rating'], 1, ',', '.').' ★' : '—'" /></div>
    <div class="col-6 col-lg-3"><x-stat-card label="Order Aktif" :value="$stats['aktif']" /></div>
</div>

<nav class="tabs-nav mb-3">
    <a href="{{ route('mechanic.dashboard', ['tab' => 'masuk']) }}" class="{{ $tab === 'masuk' ? 'active' : '' }}">
        Order Masuk @if ($poolCount > 0)<span class="badge-status warning ms-1">{{ $poolCount }}</span>@endif
    </a>
    <a href="{{ route('mechanic.dashboard', ['tab' => 'aktif']) }}" class="{{ $tab === 'aktif' ? 'active' : '' }}">Order Aktif</a>
    <a href="{{ route('mechanic.dashboard', ['tab' => 'riwayat']) }}" class="{{ $tab === 'riwayat' ? 'active' : '' }}">Riwayat &amp; Komisi</a>
</nav>

@if ($tab === 'masuk')
    <div id="pool-watch" data-url="{{ route('mechanic.pool-count') }}" data-count="{{ $poolCount }}"></div>
    <div id="pool-banner" class="alert alert-bs success d-none py-2 small">
        Ada perubahan pada daftar order.
        <a href="{{ route('mechanic.dashboard', ['tab' => 'masuk']) }}" class="fw-bold">Muat ulang</a>
    </div>

    @forelse ($pool as $o)
        <div class="bs-card-2 mb-2">
            <div class="d-flex flex-wrap justify-content-between gap-2">
                <div style="min-width:0">
                    <div class="fw-semibold">{{ $o->order_number }} · {{ $o->vehicle->label() }} ({{ ucfirst($o->vehicle->type) }})</div>
                    <div class="text-muted small">{{ $o->category?->name ?? 'Tanpa kategori' }} · {{ \Illuminate\Support\Str::limit($o->problem_description, 100) }}</div>
                    <div class="text-muted small">
                        <i class="bi bi-geo-alt"></i> {{ \Illuminate\Support\Str::limit($o->address ?: $o->latitude.', '.$o->longitude, 90) }}
                        @if ($freshLocation)
                            · ±{{ number_format(\App\Support\Geo::distanceKm($mechanic->last_latitude, $mechanic->last_longitude, $o->latitude, $o->longitude), 1, ',', '.') }} km dari lokasi terakhir Anda
                        @endif
                    </div>
                </div>
                <div class="text-muted" style="font-size:.74rem">{{ $o->created_at->diffForHumans() }}</div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-2">
                <a href="{{ route('mechanic.jobs.show', $o) }}" class="btn-ghost btn-sm">Detail</a>
                <form method="POST" action="{{ route('mechanic.jobs.accept', $o) }}" class="js-once">
                    @csrf
                    <button type="submit" class="btn-bs btn-sm" @disabled(! $mechanic->is_available)>Terima</button>
                </form>
                <form method="POST" action="{{ route('mechanic.jobs.reject', $o) }}" class="js-once"
                      onsubmit="return confirm('Tolak order {{ $o->order_number }}? Order hanya disembunyikan dari daftar Anda.');">
                    @csrf
                    <button type="submit" class="btn-ghost btn-sm" style="color:#F87171">Tolak</button>
                </form>
            </div>
        </div>
    @empty
        <div class="bs-card text-center text-muted py-4">Belum ada order masuk. Daftar akan memberi tahu Anda saat ada order baru.</div>
    @endforelse

@elseif ($tab === 'aktif')
    @forelse ($active as $o)
        <a href="{{ route('mechanic.jobs.show', $o) }}" class="bs-card-2 d-block mb-2 text-reset">
            <div class="d-flex justify-content-between align-items-center gap-2">
                <div style="min-width:0">
                    <div class="fw-semibold">{{ $o->order_number }} · {{ $o->vehicle->label() }}</div>
                    <div class="text-muted small">{{ $o->customer->name }} · {{ \Illuminate\Support\Str::limit($o->problem_description, 80) }}</div>
                </div>
                <x-status-badge :status="$o->status" />
            </div>
        </a>
    @empty
        <div class="bs-card text-center text-muted py-4">Tidak ada pekerjaan aktif.</div>
    @endforelse

@else
    <div class="bs-card">
        <div class="text-muted small mb-2">Komisi dihitung {{ rtrim(rtrim(number_format((float) $mechanic->commission_rate, 2, ',', '.'), '0'), ',') }}% dari total tagihan dan hanya untuk order yang sudah dibayar.</div>
        <div class="table-responsive">
            <table class="table table-bs align-middle">
                <thead><tr><th>Order</th><th>Kendaraan</th><th>Tanggal</th><th class="text-end">Total</th><th class="text-end">Komisi</th></tr></thead>
                <tbody>
                    @forelse ($history as $o)
                        <tr>
                            <td><a href="{{ route('mechanic.jobs.show', $o) }}" class="fw-semibold">{{ $o->order_number }}</a></td>
                            <td>{{ $o->vehicle->label() }}</td>
                            <td class="text-muted">{{ ($o->paid_at ?? $o->updated_at)->translatedFormat('d M Y') }}</td>
                            <td class="text-end">{{ \App\Support\Money::rp($o->total_amount) }}</td>
                            <td class="text-end" style="color:var(--accent-2)">{{ \App\Support\Money::rp((float) $o->total_amount * (float) $mechanic->commission_rate / 100) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada order yang selesai dan dibayar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $history->links() }}</div>
    </div>
@endif
@endsection

@push('scripts')
<script src="{{ asset('js/mechanic-dashboard.js') }}"></script>
@endpush