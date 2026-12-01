@extends('layouts.staff')
@section('title', 'Order '.$order->order_number)

@php
    use App\Enums\OrderStatus;
    use App\Support\Money;
    use App\Support\Phone;

    $payment = $order->payment;
    $review = $order->review;
    $hasBill = $order->services->isNotEmpty() || $order->parts->isNotEmpty()
        || (float) $order->labor_cost > 0 || (float) $order->additional_cost > 0;
    $canConfirm = $payment && $payment->status === 'menunggu' && in_array($payment->method, ['tunai', 'transfer'], true)
        && $order->status === OrderStatus::PekerjaanSelesai;
@endphp

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <a href="{{ route('admin.dashboard') }}" class="small text-muted"><i class="bi bi-arrow-left"></i> Transaksi</a>
        <h1 class="section-title mt-1">{{ $order->order_number }}</h1>
        <div class="text-muted small">Dibuat {{ $order->created_at->translatedFormat('d M Y, H:i') }} WIB</div>
    </div>
    <div class="d-flex gap-2">
        <x-status-badge :status="$order->status" />
        <x-payment-badge :status="$order->payment_status" />
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-bs danger py-2">
        <ul class="mb-0 ps-3">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        {{-- AKSI --}}
        @if ($mechanics->isNotEmpty() || $order->status === OrderStatus::MenungguMekanik || $cancellable || $canConfirm)
            <div class="bs-card mb-3">
                <strong class="d-block mb-2">Aksi</strong>

                @if ($order->status === OrderStatus::MenungguMekanik)
                    <form method="POST" action="{{ route('admin.orders.assign', $order) }}" class="row g-2 align-items-end mb-3 js-confirm">
                        @csrf
                        <div class="col-md-8">
                            <label class="form-label" for="mechanic_id">Tugaskan mekanik</label>
                            <select id="mechanic_id" name="mechanic_id" class="form-select" required>
                                <option value="">Pilih mekanik tersedia…</option>
                                @foreach ($mechanics as $m)
                                    <option value="{{ $m->id }}">{{ $m->user->name }}{{ $m->specialization ? ' · '.$m->specialization : '' }}</option>
                                @endforeach
                            </select>
                            @if ($mechanics->isEmpty())
                                <div class="text-muted small mt-1">Tidak ada mekanik yang aktif dan tersedia saat ini.</div>
                            @endif
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn-bs w-100" @disabled($mechanics->isEmpty())>Tugaskan</button>
                        </div>
                    </form>
                @endif

                @if ($canConfirm)
                    <form method="POST" action="{{ route('admin.payments.confirm', $payment) }}" class="mb-3 js-confirm"
                          onsubmit="return confirm('Konfirmasi {{ $payment->methodLabel() }} {{ Money::rp($payment->amount) }} sudah diterima?');">
                        @csrf
                        <button type="submit" class="btn-bs"><i class="bi bi-check2-circle"></i> Konfirmasi Pembayaran Diterima</button>
                    </form>
                @endif

                @if ($cancellable)
                    <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="row g-2 align-items-end js-confirm"
                          onsubmit="return confirm('Batalkan order {{ $order->order_number }}? Tindakan ini tidak dapat dibatalkan.');">
                        @csrf
                        <div class="col-md-8">
                            <label class="form-label" for="reason">Alasan pembatalan (opsional)</label>
                            <input id="reason" name="reason" maxlength="150" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn-ghost w-100" style="color:#F87171"><i class="bi bi-x-circle"></i> Batalkan Order</button>
                        </div>
                    </form>
                @endif
            </div>
        @endif

        {{-- MEKANIK --}}
        <div class="bs-card mb-3">
            <strong class="d-block mb-2">Mekanik</strong>
            @if ($order->mechanic)
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <span class="brand-logo" style="width:42px;height:42px;font-weight:800">{{ strtoupper(substr($order->mechanic->user->name, 0, 2)) }}</span>
                    <div class="flex-grow-1">
                        <div class="fw-bold">{{ $order->mechanic->user->name }}</div>
                        <div class="text-muted small">{{ $order->mechanic->specialization ?? 'Mekanik' }} · {{ $order->mechanic->phone }}</div>
                    </div>
                    
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.mechanics.show', $order->mechanic) }}" class="btn-ghost btn-sm">Profil</a>
                    @endif
                </div>
            @else
                <div class="text-muted small">Belum ada mekanik yang ditugaskan.</div>
            @endif
        </div>

        {{-- PEMBAYARAN --}}
        <div class="bs-card mb-3">
            <strong class="d-block mb-2"><i class="bi bi-wallet2"></i> Pembayaran</strong>
            @if ($payment)
                <dl class="detail-list mb-0">
                    <dt>Metode</dt><dd>{{ $payment->methodLabel() }}</dd>
                    <dt>Nominal</dt><dd>{{ Money::rp($payment->amount) }}</dd>
                    <dt>Status</dt><dd>{{ ['menunggu' => 'Menunggu', 'berhasil' => 'Berhasil', 'gagal' => 'Gagal'][$payment->status] ?? $payment->status }}</dd>
                    @if ($payment->reference)<dt>Referensi</dt><dd>{{ $payment->reference }}</dd>@endif
                    @if ($payment->paid_at)<dt>Dibayar</dt><dd>{{ $payment->paid_at->translatedFormat('d M Y, H:i') }} WIB</dd>@endif
                    @if ($payment->confirmer)<dt>Dikonfirmasi</dt><dd>{{ $payment->confirmer->name }}</dd>@endif
                </dl>
                @if ($payment->is_demo)
                    <div class="alert alert-bs danger py-2 small mt-2 mb-0">Pembayaran ini berasal dari <strong>mode DEMO</strong> dan bukan transaksi sungguhan.</div>
                @endif
            @else
                <div class="text-muted small">Belum ada pembayaran. Total tagihan saat ini: {{ (float) $order->total_amount > 0 ? Money::rp($order->total_amount) : 'belum dibuat' }}.</div>
            @endif
        </div>

        {{-- TAGIHAN --}}
        @if ($hasBill)
            <div class="bs-card mb-3">
                <strong class="d-block mb-2"><i class="bi bi-receipt"></i> Rincian Tagihan</strong>
                <div class="table-responsive">
                    <table class="table table-bs align-middle">
                        <thead><tr><th>Item</th><th class="text-end">Harga</th><th class="text-center">Jml</th><th class="text-end">Subtotal</th></tr></thead>
                        <tbody>
                            @foreach ($order->services as $s)
                                <tr><td>{{ $s->name }}</td><td class="text-end">{{ Money::rp($s->price) }}</td><td class="text-center">{{ $s->qty }}</td><td class="text-end">{{ Money::rp($s->subtotal()) }}</td></tr>
                            @endforeach
                            @foreach ($order->parts as $p)
                                <tr><td>{{ $p->name }}</td><td class="text-end">{{ Money::rp($p->price) }}</td><td class="text-center">{{ $p->qty }}</td><td class="text-end">{{ Money::rp($p->subtotal()) }}</td></tr>
                            @endforeach
                            @if ((float) $order->labor_cost > 0)
                                <tr><td>Ongkos kerja</td><td></td><td></td><td class="text-end">{{ Money::rp($order->labor_cost) }}</td></tr>
                            @endif
                            @if ((float) $order->additional_cost > 0)
                                <tr><td>{{ $order->additional_cost_note ?: 'Biaya tambahan' }}</td><td></td><td></td><td class="text-end">{{ Money::rp($order->additional_cost) }}</td></tr>
                            @endif
                        </tbody>
                        <tfoot><tr><th colspan="3" class="text-end">Total</th><th class="text-end" style="color:var(--accent-2)">{{ Money::rp($order->total_amount) }}</th></tr></tfoot>
                    </table>
                </div>
            </div>
        @endif

        {{-- FOTO --}}
        @if ($order->photos->isNotEmpty())
            <div class="bs-card mb-3">
                <strong class="d-block mb-2"><i class="bi bi-images"></i> Foto Pekerjaan</strong>
                <div class="photo-grid">
                    @foreach ($order->photos as $photo)
                        <div class="photo-item">
                            <a href="{{ asset('storage/'.$photo->path) }}" target="_blank" rel="noopener">
                                <img src="{{ asset('storage/'.$photo->path) }}" alt="Foto pekerjaan" loading="lazy">
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- ULASAN --}}
        @if ($review)
            <div class="bs-card mb-3">
                <strong class="d-block mb-2"><i class="bi bi-star"></i> Ulasan Pelanggan</strong>
                <div style="color:var(--accent-2);font-size:1.3rem">{{ str_repeat('★', $review->rating) }}<span class="text-muted">{{ str_repeat('★', 5 - $review->rating) }}</span></div>
                @if ($review->comment)<div class="mt-1">{{ $review->comment }}</div>@endif
                @if ($review->mechanic_feedback)<div class="text-muted small mt-1">Masukan untuk mekanik: {{ $review->mechanic_feedback }}</div>@endif
            </div>
        @endif
    </div>

    <div class="col-lg-4">
        <div class="bs-card mb-3">
            <strong class="d-block mb-2">Detail Pesanan</strong>
            <dl class="detail-list mb-0">
                <dt>Pelanggan</dt><dd>{{ $order->customer->name }}</dd>
                <dt>WhatsApp</dt>
                <dd>
                    {{ Phone::display($order->customer->phone) }}
                    <div class="mt-1"><a class="btn-ghost btn-sm" href="https://wa.me/{{ Phone::normalize($order->customer->phone) }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> Chat</a></div>
                </dd>
                @if ($order->customer->email)<dt>Email</dt><dd>{{ $order->customer->email }}</dd>@endif
                <dt>Kendaraan</dt><dd>{{ $order->vehicle->label() }} ({{ ucfirst($order->vehicle->type) }})</dd>
                <dt>Nomor Polisi</dt><dd>{{ $order->vehicle->plate_number }}</dd>
                <dt>Kategori</dt><dd>{{ $order->category?->name ?? '—' }}</dd>
                <dt>Keluhan</dt><dd>{{ $order->problem_description }}</dd>
                @if ($order->notes)<dt>Catatan</dt><dd>{{ $order->notes }}</dd>@endif
                <dt>Alamat</dt>
                <dd>
                    {{ $order->address ?: 'Koordinat: '.$order->latitude.', '.$order->longitude }}
                    <div class="mt-1"><a class="btn-ghost btn-sm" target="_blank" rel="noopener"
                        href="https://www.google.com/maps/search/?api=1&query={{ $order->latitude }},{{ $order->longitude }}"><i class="bi bi-geo-alt"></i> Buka Peta</a></div>
                </dd>
                @if ($order->mechanic_notes)<dt>Catatan Mekanik</dt><dd>{{ $order->mechanic_notes }}</dd>@endif
            </dl>
        </div>

        <div class="bs-card">
            <strong class="d-block mb-2">Riwayat Status</strong>
            <ul class="history-list mb-0">
                @foreach ($order->histories->reverse() as $h)
                    <li>
                        <div class="fw-semibold small">{{ OrderStatus::tryFrom($h->status)?->label() ?? $h->status }}</div>
                        @if ($h->note)<div class="text-muted small">{{ $h->note }}</div>@endif
                        <div class="text-muted" style="font-size:.72rem">{{ $h->created_at->translatedFormat('d M Y, H:i') }}</div>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endsection