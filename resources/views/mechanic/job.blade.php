@extends('layouts.staff')
@section('title', 'Order '.$order->order_number)

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
@endpush

@php
    $step = $order->status->step();
    $inTransit = in_array($step, [2, 3, 4], true);
    $hasBill = $order->services->isNotEmpty() || $order->parts->isNotEmpty()
        || (float) $order->labor_cost > 0 || (float) $order->additional_cost > 0;
    $photoEditable = $mine && in_array($order->status, [\App\Enums\OrderStatus::MekanikTiba, \App\Enums\OrderStatus::SedangDikerjakan], true);
    $gmaps = 'https://www.google.com/maps/dir/?api=1&destination='.$order->latitude.','.$order->longitude.'&travelmode=driving';
    $phone = \App\Support\Phone::normalize($order->customer->phone);
@endphp

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <a href="{{ route('mechanic.dashboard', ['tab' => $mine ? 'aktif' : 'masuk']) }}" class="small text-muted"><i class="bi bi-arrow-left"></i> Kembali</a>
        <h1 class="section-title mt-1">{{ $order->order_number }}</h1>
        <div class="text-muted small">Dibuat {{ $order->created_at->translatedFormat('d M Y, H:i') }} WIB</div>
    </div>
    <x-status-badge :status="$order->status" />
</div>

@if ($errors->any())
    <div class="alert alert-bs danger py-2">
        <ul class="mb-0 ps-3">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        {{-- AKSI --}}
        <div class="bs-card mb-3">
            <strong class="d-block mb-2">Aksi</strong>
            <div class="d-flex flex-wrap gap-2">
                @if (! $mine)
                    <form method="POST" action="{{ route('mechanic.jobs.accept', $order) }}" class="js-once">
                        @csrf <button class="btn-bs" type="submit"><i class="bi bi-check-lg"></i> Terima Pekerjaan</button>
                    </form>
                    <form method="POST" action="{{ route('mechanic.jobs.reject', $order) }}" class="js-once"
                          onsubmit="return confirm('Tolak order ini?');">
                        @csrf <button class="btn-ghost" type="submit" style="color:#F87171"><i class="bi bi-x-lg"></i> Tolak</button>
                    </form>
                @elseif ($order->status === \App\Enums\OrderStatus::MekanikDitemukan)
                    <form method="POST" action="{{ route('mechanic.jobs.status', [$order, 'berangkat']) }}" class="js-once" data-start-share>
                        @csrf <button class="btn-bs" type="submit"><i class="bi bi-sign-turn-right"></i> Berangkat ke Lokasi</button>
                    </form>
                @elseif ($order->status === \App\Enums\OrderStatus::MenujuLokasi)
                    <a class="btn-ghost" href="{{ $gmaps }}" target="_blank" rel="noopener"><i class="bi bi-compass"></i> Mulai Navigasi</a>
                    <form method="POST" action="{{ route('mechanic.jobs.status', [$order, 'tiba']) }}" class="js-once">
                        @csrf <button class="btn-bs" type="submit"><i class="bi bi-geo-alt-fill"></i> Saya Sudah Tiba</button>
                    </form>
                @elseif ($order->status === \App\Enums\OrderStatus::MekanikTiba)
                    <form method="POST" action="{{ route('mechanic.jobs.status', [$order, 'mulai']) }}" class="js-once">
                        @csrf <button class="btn-bs" type="submit"><i class="bi bi-play-fill"></i> Mulai Pengerjaan</button>
                    </form>
                @elseif ($order->status === \App\Enums\OrderStatus::SedangDikerjakan)
                    <form method="POST" action="{{ route('mechanic.jobs.complete', $order) }}" class="js-once"
                          onsubmit="return confirm('Selesaikan pekerjaan? Stok suku cadang akan dikurangi dan tagihan dikirim ke pelanggan.');">
                        @csrf
                        <button class="btn-bs" type="submit" @disabled((float) $order->total_amount <= 0)>
                            <i class="bi bi-check2-circle"></i> Selesaikan Pekerjaan
                        </button>
                    </form>
                    @if ((float) $order->total_amount <= 0)
                        <span class="small text-muted align-self-center">Simpan tagihan terlebih dahulu.</span>
                    @endif
                                @elseif ($order->status === \App\Enums\OrderStatus::PekerjaanSelesai)
                    @php $pay = $order->payment; @endphp
                    @if ($pay && $pay->status === 'menunggu' && $pay->method === 'tunai')
                        <form method="POST" action="{{ route('mechanic.jobs.cash', $order) }}" class="js-once"
                              onsubmit="return confirm('Konfirmasi Anda sudah menerima uang tunai {{ \App\Support\Money::rp($order->total_amount) }}?');">
                            @csrf
                            <button class="btn-bs" type="submit"><i class="bi bi-cash-coin"></i> Konfirmasi Terima Tunai</button>
                        </form>
                    @else
                        <span class="small text-muted">
                            Pekerjaan selesai.
                            @if ($pay) Pelanggan memilih {{ $pay->methodLabel() }}. Menunggu pembayaran dikonfirmasi.
                            @else Menunggu pelanggan memilih metode pembayaran. @endif
                        </span>
                    @endif
                @elseif ($order->status === \App\Enums\OrderStatus::PembayaranSelesai)
                    <span class="small text-success">Pembayaran selesai.</span>
                @endif

                @if ($mine && in_array($order->status, [\App\Enums\OrderStatus::MekanikDitemukan, \App\Enums\OrderStatus::MenujuLokasi], true))
                    <form method="POST" action="{{ route('mechanic.jobs.release', $order) }}" class="js-once"
                          onsubmit="return confirm('Lepas tugas ini? Order akan kembali ke daftar mekanik dan tidak dapat Anda ambil lagi.');">
                        @csrf <button class="btn-ghost" type="submit" style="color:#F87171"><i class="bi bi-box-arrow-left"></i> Lepas Tugas</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- PETA --}}
        <div class="bs-card mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <strong><i class="bi bi-geo-alt"></i> Lokasi Pelanggan</strong>
                <a class="btn-ghost btn-sm" href="{{ $gmaps }}" target="_blank" rel="noopener"><i class="bi bi-sign-turn-right"></i> Buka Google Maps</a>
            </div>
            <div id="job-map" class="map-box map-dark"
                 data-lat="{{ $order->latitude }}" data-lng="{{ $order->longitude }}"
                 data-order-id="{{ $order->id }}"
                 data-location-url="{{ route('mechanic.location') }}"
                 data-share="{{ $mine && $inTransit ? '1' : '0' }}"></div>
            <div class="small text-muted mt-2">{{ $order->address ?: 'Koordinat: '.$order->latitude.', '.$order->longitude }}</div>

            @if ($mine && $inTransit)
                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                    <button type="button" id="btn-share" class="btn-ghost btn-sm"><i class="bi bi-broadcast"></i> Bagikan Lokasi Saya</button>
                    <span id="share-status" class="small text-muted">Lokasi belum dibagikan ke pelanggan.</span>
                </div>
            @endif
        </div>

        {{-- TAGIHAN --}}
        @if ($editable)
            <div class="bs-card mb-3">
                @include('mechanic.partials.bill-form')
            </div>
        @elseif ($mine && $hasBill)
            <div class="bs-card mb-3">
                <strong class="d-block mb-2"><i class="bi bi-receipt"></i> Rincian Tagihan</strong>
                <div class="table-responsive">
                    <table class="table table-bs align-middle">
                        <thead><tr><th>Item</th><th class="text-end">Harga</th><th class="text-center">Jml</th><th class="text-end">Subtotal</th></tr></thead>
                        <tbody>
                            @foreach ($order->services as $s)
                                <tr><td>{{ $s->name }}</td><td class="text-end">{{ \App\Support\Money::rp($s->price) }}</td><td class="text-center">{{ $s->qty }}</td><td class="text-end">{{ \App\Support\Money::rp($s->subtotal()) }}</td></tr>
                            @endforeach
                            @foreach ($order->parts as $p)
                                <tr><td>{{ $p->name }}</td><td class="text-end">{{ \App\Support\Money::rp($p->price) }}</td><td class="text-center">{{ $p->qty }}</td><td class="text-end">{{ \App\Support\Money::rp($p->subtotal()) }}</td></tr>
                            @endforeach
                            @if ((float) $order->labor_cost > 0)
                                <tr><td>Ongkos kerja</td><td></td><td></td><td class="text-end">{{ \App\Support\Money::rp($order->labor_cost) }}</td></tr>
                            @endif
                            @if ((float) $order->additional_cost > 0)
                                <tr><td>{{ $order->additional_cost_note ?: 'Biaya tambahan' }}</td><td></td><td></td><td class="text-end">{{ \App\Support\Money::rp($order->additional_cost) }}</td></tr>
                            @endif
                        </tbody>
                        <tfoot><tr><th colspan="3" class="text-end">Total</th><th class="text-end" style="color:var(--accent-2)">{{ \App\Support\Money::rp($order->total_amount) }}</th></tr></tfoot>
                    </table>
                </div>
            </div>
        @elseif ($mine && $step < 4)
            <div class="bs-card mb-3 text-muted small">
                <i class="bi bi-receipt"></i> Pembuat tagihan tersedia setelah Anda menekan "Saya Sudah Tiba".
            </div>
        @endif

        {{-- FOTO --}}
        @if ($mine && ($photoEditable || $order->photos->isNotEmpty()))
            <div class="bs-card mb-3">
                @include('mechanic.partials.photos')
            </div>
        @endif
    </div>

    <div class="col-lg-4">
        <div class="bs-card mb-3">
            <strong class="d-block mb-2">Detail Pesanan</strong>
            <dl class="detail-list mb-0">
                <dt>Pelanggan</dt><dd>{{ $order->customer->name }}</dd>
                @if ($mine)
                    <dt>WhatsApp</dt>
                    <dd>
                        {{ \App\Support\Phone::display($order->customer->phone) }}
                        <div class="d-flex gap-2 mt-1">
                            <a class="btn-ghost btn-sm" href="tel:+{{ $phone }}"><i class="bi bi-telephone"></i> Telepon</a>
                            <a class="btn-ghost btn-sm" href="https://wa.me/{{ $phone }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> Chat</a>
                        </div>
                    </dd>
                @else
                    <dt>WhatsApp</dt><dd class="text-muted">Tampil setelah order diterima.</dd>
                @endif
                <dt>Kendaraan</dt><dd>{{ $order->vehicle->label() }} ({{ ucfirst($order->vehicle->type) }})</dd>
                <dt>Nomor Polisi</dt><dd>{{ $order->vehicle->plate_number }}</dd>
                <dt>Kategori</dt><dd>{{ $order->category?->name ?? '—' }}</dd>
                <dt>Keluhan</dt><dd>{{ $order->problem_description }}</dd>
                @if ($order->notes)<dt>Catatan</dt><dd>{{ $order->notes }}</dd>@endif
                @if ($order->mechanic_notes)<dt>Catatan Mekanik</dt><dd>{{ $order->mechanic_notes }}</dd>@endif
            </dl>
        </div>

        <div class="bs-card">
            <strong class="d-block mb-2">Riwayat Status</strong>
            <ul class="history-list mb-0">
                @foreach ($order->histories->reverse() as $h)
                    <li>
                        <div class="fw-semibold small">{{ \App\Enums\OrderStatus::tryFrom($h->status)?->label() ?? $h->status }}</div>
                        @if ($h->note)<div class="text-muted small">{{ $h->note }}</div>@endif
                        <div class="text-muted" style="font-size:.72rem">{{ $h->created_at->translatedFormat('d M Y, H:i') }}</div>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/mechanic-job.js') }}"></script>
@endpush