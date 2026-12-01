@extends('layouts.public')
@section('title', 'Pelacakan '.$order->order_number)

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
@endpush

@php
    use App\Enums\OrderStatus;
    use App\Support\Money;
    use App\Support\Phone;

    $cancelled = $order->status === OrderStatus::Dibatalkan;
    $paid = $order->status === OrderStatus::PembayaranSelesai;
    $current = $order->status->step();
    $mech = $order->mechanic;
    $hasBill = $order->services->isNotEmpty() || $order->parts->isNotEmpty() || (float) $order->labor_cost > 0;

    $payment = $order->payment;
    $review = $order->review;
    $awaitingPayment = $order->status === OrderStatus::PekerjaanSelesai;
    $pending = $payment && $payment->status === 'menunggu';
    $qrisPending = $awaitingPayment && $pending && $payment->method === 'qris';
@endphp

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <a href="{{ route('home') }}" class="small text-muted"><i class="bi bi-arrow-left"></i> Beranda</a>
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
        {{-- STEPPER --}}
        <div class="bs-card mb-3">
            @if ($cancelled)
                <div class="alert alert-bs danger mb-0">
                    <i class="bi bi-x-circle me-1"></i> Pesanan ini telah dibatalkan.
                </div>
            @else
                <div class="stepper">
                    @foreach ($steps as $s)
                        @php
                            $state = ($paid || $current > $s->step()) ? 'done' : ($current === $s->step() ? 'current' : 'todo');
                        @endphp
                        <div class="step {{ $state }}">
                            <span class="dot">
                                @if ($state === 'done') <i class="bi bi-check-lg"></i> @else {{ $s->step() }} @endif
                            </span>
                            <span class="lbl">{{ $s->label() }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- PEMBAYARAN --}}
        @if ($awaitingPayment)
            <div class="bs-card mb-3" id="pembayaran">
                <strong class="d-block mb-2"><i class="bi bi-wallet2"></i> Pembayaran</strong>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted">Total yang harus dibayar</span>
                    <span class="fw-bold" style="font-size:1.4rem;color:var(--accent-2)">{{ Money::rp($order->total_amount) }}</span>
                </div>

                @if ($pending)
                    <div class="bs-card-2 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong>{{ $payment->methodLabel() }}</strong>
                            <span class="badge-status warning">Menunggu Pembayaran</span>
                        </div>

                        @if ($payment->method === 'tunai')
                            <div class="small text-muted">
                                Serahkan uang tunai {{ Money::rp($order->total_amount) }} kepada mekanik.
                                Pembayaran selesai setelah mekanik mengonfirmasi penerimaan uang.
                            </div>
                        @elseif ($payment->method === 'transfer')
                            <div class="small text-muted mb-2">
                                Transfer sesuai nominal ke rekening berikut. Pembayaran selesai setelah kasir mengonfirmasi dana masuk.
                                @if (config('bengkel.demo_payment')) <span class="badge-status warning">DEMO</span> @endif
                            </div>
                            <dl class="detail-list mb-0">
                                <dt>Bank</dt><dd>{{ config('bengkel.bank.name') }}</dd>
                                <dt>No. Rekening</dt><dd>{{ config('bengkel.bank.account') }}</dd>
                                <dt>Atas Nama</dt><dd>{{ config('bengkel.bank.holder') }}</dd>
                                <dt>Nominal</dt><dd>{{ Money::rp($order->total_amount) }}</dd>
                            </dl>
                        @else
                            <div class="small text-muted mb-2">Pindai kode QR untuk membayar.</div>
                            <button type="button" id="btn-open-qris" class="btn-bs btn-sm"><i class="bi bi-qr-code"></i> Buka Kode QR</button>
                        @endif
                    </div>
                @endif

                <div class="small text-muted mb-2">{{ $payment ? 'Ganti metode pembayaran:' : 'Pilih metode pembayaran:' }}</div>
                <div class="pay-methods">
                    @foreach (['tunai' => ['Bayar Tunai', 'bi-cash-coin'], 'transfer' => ['Transfer Bank', 'bi-bank'], 'qris' => ['E-Wallet (QRIS)', 'bi-qr-code']] as $m => [$label, $icon])
                        <form method="POST" action="{{ route('orders.pay', $order->order_number) }}" class="js-once">
                            @csrf
                            <input type="hidden" name="method" value="{{ $m }}">
                            <button type="submit" class="pay-btn {{ $m === 'qris' ? 'primary' : '' }} {{ $payment?->method === $m ? 'active' : '' }}">
                                <i class="bi {{ $icon }}"></i> {{ $label }}
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        @elseif ($paid && $payment)
            <div class="bs-card mb-3" id="pembayaran">
                <strong class="d-block mb-2" style="color:var(--success)"><i class="bi bi-check-circle-fill"></i> Pembayaran Selesai</strong>
                <dl class="detail-list mb-3">
                    <dt>Metode</dt><dd>{{ $payment->methodLabel() }}</dd>
                    <dt>Total</dt><dd>{{ Money::rp($payment->amount) }}</dd>
                    <dt>Referensi</dt><dd>{{ $payment->reference }}</dd>
                    <dt>Waktu</dt><dd>{{ $payment->paid_at?->translatedFormat('d M Y, H:i') }} WIB</dd>
                </dl>
                @if ($payment->is_demo)
                    <div class="alert alert-bs danger py-2 small">
                        Pembayaran ini diproses dalam <strong>mode DEMO</strong>. Tidak ada transaksi bank atau QRIS yang sesungguhnya.
                    </div>
                @endif
                @if ($order->receipt)
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('orders.receipt', $order->order_number) }}" class="btn-bs btn-sm"><i class="bi bi-receipt"></i> Lihat Struk</a>
                        <a href="{{ route('orders.receipt.pdf', $order->order_number) }}" class="btn-ghost btn-sm"><i class="bi bi-file-earmark-pdf"></i> Unduh PDF</a>
                    </div>
                @endif
            </div>
        @endif

        {{-- ULASAN --}}
        @if ($paid && $mech)
            <div class="bs-card mb-3" id="ulasan">
                <strong class="d-block mb-2"><i class="bi bi-star"></i> Ulasan Layanan</strong>

                @if ($review)
                    <div style="color:var(--accent-2);font-size:1.3rem">
                        {{ str_repeat('★', $review->rating) }}<span class="text-muted">{{ str_repeat('★', 5 - $review->rating) }}</span>
                    </div>
                    @if ($review->comment)<div class="mt-1">{{ $review->comment }}</div>@endif
                    @if ($review->mechanic_feedback)
                        <div class="text-muted small mt-1">Masukan untuk mekanik: {{ $review->mechanic_feedback }}</div>
                    @endif
                    <div class="text-muted small mt-2">Terima kasih atas ulasan Anda.</div>
                @else
                    <form method="POST" action="{{ route('orders.review', $order->order_number) }}" class="js-once" novalidate>
                        @csrf
                        <div class="form-label">Bagaimana layanan {{ $mech->user->name }}?</div>
                        <div class="star-input mb-1">
                            @for ($i = 5; $i >= 1; $i--)
                                <input type="radio" id="star{{ $i }}" name="rating" value="{{ $i }}" @checked((int) old('rating') === $i)>
                                <label for="star{{ $i }}" title="{{ $i }} bintang">★</label>
                            @endfor
                        </div>
                        <x-field-error name="rating" />

                        <div class="mt-3">
                            <label class="form-label" for="comment">Ulasan (opsional)</label>
                            <textarea id="comment" name="comment" rows="3" maxlength="1000" class="form-control"
                                      placeholder="Ceritakan pengalaman Anda.">{{ old('comment') }}</textarea>
                            <x-field-error name="comment" />
                        </div>
                        <div class="mt-3">
                            <label class="form-label" for="mechanic_feedback">Masukan untuk mekanik (opsional)</label>
                            <input id="mechanic_feedback" name="mechanic_feedback" maxlength="500" class="form-control"
                                   value="{{ old('mechanic_feedback') }}">
                            <x-field-error name="mechanic_feedback" />
                        </div>
                        <button type="submit" class="btn-bs mt-3">Kirim Ulasan</button>
                    </form>
                @endif
            </div>
        @endif

        {{-- MEKANIK --}}
        <div class="bs-card mb-3">
            @if ($mech)
                <div class="d-flex align-items-center gap-3">
                    <span class="brand-logo" style="width:46px;height:46px;font-weight:800">
                        {{ strtoupper(substr($mech->user->name, 0, 2)) }}
                    </span>
                    <div class="flex-grow-1">
                        <div class="fw-bold">{{ $mech->user->name }}</div>
                        <div class="text-muted small">{{ $mech->specialization ?? 'Mekanik' }}</div>
                    </div>
                    <div class="d-flex gap-2">
                        <a class="btn-ghost btn-sm" href="tel:+{{ Phone::normalize($mech->phone) }}"><i class="bi bi-telephone"></i> Telepon</a>
                        <a class="btn-ghost btn-sm" target="_blank" rel="noopener" href="https://wa.me/{{ Phone::normalize($mech->phone) }}"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                    </div>
                </div>
            @elseif ($order->status === OrderStatus::MenungguMekanik)
                <div class="d-flex align-items-center gap-3">
                    <div class="spinner-border text-warning" role="status" aria-hidden="true"></div>
                    <div>
                        <div class="fw-bold">Mencari mekanik terdekat…</div>
                        <div class="text-muted small">Halaman ini diperbarui otomatis saat mekanik menerima pesanan Anda.</div>
                    </div>
                </div>
            @else
                <div class="text-muted small mb-0">Tidak ada mekanik yang ditugaskan.</div>
            @endif
        </div>

        {{-- PETA --}}
        <div class="bs-card mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong><i class="bi bi-geo-alt"></i> Lokasi</strong>
                <a id="gmaps-btn" class="btn-ghost btn-sm" target="_blank" rel="noopener"
                   href="https://www.google.com/maps/dir/?api=1&destination={{ $order->latitude }},{{ $order->longitude }}">
                    <i class="bi bi-sign-turn-right"></i> Buka Google Maps
                </a>
            </div>
            <div id="track-map" class="map-box map-dark"
                 data-lat="{{ $order->latitude }}" data-lng="{{ $order->longitude }}"
                 data-status="{{ $order->status->value }}"
                 data-status-url="{{ route('orders.status', $order->order_number) }}"
                 data-interval="{{ config('bengkel.poll_interval') }}"
                 data-poll="{{ $order->isActive() ? '1' : '0' }}"></div>
            <div id="mech-location-info" class="small text-muted mt-2">
                @if ($mech) Memeriksa lokasi mekanik… @else Lokasi mekanik belum tersedia. @endif
            </div>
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
                        <tfoot>
                            <tr><th colspan="3" class="text-end">Total</th><th class="text-end" style="color:var(--accent-2)">{{ Money::rp($order->total_amount) }}</th></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @endif

        {{-- FOTO PEKERJAAN --}}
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
    </div>

    <div class="col-lg-4">
        <div class="bs-card mb-3">
            <strong class="d-block mb-2">Detail Pesanan</strong>
            <dl class="detail-list mb-0">
                <dt>Pelanggan</dt><dd>{{ $order->customer->name }}</dd>
                <dt>WhatsApp</dt><dd>{{ Phone::display($order->customer->phone) }}</dd>
                <dt>Kendaraan</dt><dd>{{ $order->vehicle->label() }} ({{ ucfirst($order->vehicle->type) }})</dd>
                <dt>Nomor Polisi</dt><dd>{{ $order->vehicle->plate_number }}</dd>
                <dt>Kategori</dt><dd>{{ $order->category?->name ?? '—' }}</dd>
                <dt>Keluhan</dt><dd>{{ $order->problem_description }}</dd>
                @if ($order->notes)<dt>Catatan</dt><dd>{{ $order->notes }}</dd>@endif
                <dt>Alamat</dt><dd>{{ $order->address ?: 'Koordinat: '.$order->latitude.', '.$order->longitude }}</dd>
                @if ($order->mechanic_notes)<dt>Catatan Mekanik</dt><dd>{{ $order->mechanic_notes }}</dd>@endif
            </dl>
        </div>

        <div class="bs-card mb-3">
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

        @if ($order->status === OrderStatus::MenungguMekanik)
            <form method="POST" action="{{ route('orders.cancel', $order->order_number) }}"
                  onsubmit="return confirm('Batalkan pesanan {{ $order->order_number }}?');">
                @csrf
                <button type="submit" class="btn-ghost w-100" style="color:#F87171">
                    <i class="bi bi-x-circle"></i> Batalkan Pesanan
                </button>
            </form>
        @endif
    </div>
</div>

{{-- MODAL QRIS --}}
@if ($qrisPending)
    <div class="modal fade" id="qris-modal" tabindex="-1" aria-labelledby="qris-title" aria-hidden="true"
         data-auto-open="{{ session('open_qris') ? '1' : '0' }}">
        <div class="modal-dialog modal-dialog-centered" style="max-width:380px">
            <div class="modal-content text-center">
                <div class="modal-header border-0 pb-0">
                    <h2 class="modal-title h6 fw-bold" id="qris-title">Scan untuk membayar</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <span class="badge-status warning mb-2">MODE DEMO · bukan transaksi sungguhan</span>

                    <div class="my-3">
                        <div id="qris-qr" class="qr-box" data-payload="BENGKELSIAGA-DEMO|{{ $order->order_number }}|{{ (int) $order->total_amount }}"></div>
                    </div>

                    <div class="fw-bold" style="font-size:1.5rem;color:var(--accent-2)">{{ Money::rp($order->total_amount) }}</div>
                    <div class="text-muted small mb-3">{{ $order->order_number }}</div>

                    <ol class="text-start small text-muted ps-3 mb-3">
                        <li>Buka aplikasi e-wallet atau mobile banking.</li>
                        <li>Pindai kode QR dan periksa nominalnya.</li>
                        <li>Selesaikan pembayaran, lalu tekan tombol konfirmasi di bawah.</li>
                    </ol>

                    <div class="small mb-3">Status: <strong id="qris-status" style="color:var(--accent-2)">Menunggu pembayaran</strong></div>

                    <div class="alert alert-bs danger py-2 small text-start">
                        Kode QR ini hanya simulasi dan <strong>tidak dapat dipindai</strong> aplikasi bank atau e-wallet.
                    </div>

                    @if (config('bengkel.demo_payment'))
                        <form method="POST" action="{{ route('orders.pay.qris', $order->order_number) }}" class="js-once">
                            @csrf
                            <button type="submit" class="btn-bs w-100">Konfirmasi Pembayaran (DEMO)</button>
                        </form>
                        <div class="text-muted small mt-2">Tombol ini mensimulasikan pembayaran berhasil. Tidak ada uang yang berpindah.</div>
                    @else
                        <div class="text-muted small">QRIS sungguhan memerlukan integrasi payment gateway dan belum diaktifkan. Pilih Tunai atau Transfer Bank.</div>
                    @endif

                    <button type="button" class="btn-ghost w-100 mt-2" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
@if ($qrisPending)
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
@endif
<script src="{{ asset('js/tracking.js') }}"></script>
<script src="{{ asset('js/payment.js') }}"></script>
@endpush