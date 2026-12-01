@extends('layouts.public')
@section('title', 'Beranda')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
@php $lookupErrors = $errors->getBag('lookup'); @endphp

<div class="hero mb-4">
    <h1>Kendaraan Mogok? Mekanik Datang ke Lokasimu.</h1>
    <p class="text-muted mb-0">Tanpa perlu membuat akun. Pesan bantuan, pantau mekanik hingga tiba di lokasi, bayar, dan terima struk digital.</p>
</div>

<div class="row g-3">
    {{-- FORM PEMESANAN --}}
    <div class="col-lg-8">
        <form id="order-form" method="POST" action="{{ route('orders.store') }}" class="bs-card" novalidate>
            @csrf
            <h2 class="h6 fw-bold mb-3" style="color:var(--accent-2)">
                <i class="bi bi-exclamation-triangle-fill"></i> Pesan Bantuan Darurat
            </h2>

            @if ($errors->any())
                <div class="alert alert-bs danger py-2">
                    <strong>Periksa kembali isian Anda:</strong>
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                    </ul>
                </div>
            @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="customer_name">Nama Pelanggan</label>
                    <input id="customer_name" name="customer_name" class="form-control" maxlength="100"
                           value="{{ old('customer_name') }}" autocomplete="name" required>
                    <x-field-error name="customer_name" />
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="phone">Nomor WhatsApp</label>
                    <input id="phone" name="phone" class="form-control" inputmode="tel" placeholder="081234567890"
                           value="{{ old('phone') }}" autocomplete="tel" required>
                    <x-field-error name="phone" />
                </div>
                <div class="col-12">
                    <label class="form-label" for="email">Email (opsional)</label>
                    <input id="email" name="email" type="email" class="form-control" maxlength="150"
                           value="{{ old('email') }}" autocomplete="email">
                    <x-field-error name="email" />
                </div>

                <div class="col-md-3">
                    <label class="form-label" for="vehicle_type">Jenis Kendaraan</label>
                    <select id="vehicle_type" name="vehicle_type" class="form-select" required>
                        <option value="motor" @selected(old('vehicle_type', 'motor') === 'motor')>Motor</option>
                        <option value="mobil" @selected(old('vehicle_type') === 'mobil')>Mobil</option>
                    </select>
                    <x-field-error name="vehicle_type" />
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="vehicle_brand">Merek</label>
                    <input id="vehicle_brand" name="vehicle_brand" class="form-control" maxlength="60"
                           placeholder="Honda" value="{{ old('vehicle_brand') }}" required>
                    <x-field-error name="vehicle_brand" />
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="vehicle_model">Model</label>
                    <input id="vehicle_model" name="vehicle_model" class="form-control" maxlength="60"
                           placeholder="Beat 2020" value="{{ old('vehicle_model') }}" required>
                    <x-field-error name="vehicle_model" />
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="plate_number">Nomor Polisi</label>
                    <input id="plate_number" name="plate_number" class="form-control text-uppercase" maxlength="15"
                           placeholder="BL 1234 AB" value="{{ old('plate_number') }}" required>
                    <x-field-error name="plate_number" />
                </div>

                <div class="col-12">
                    <label class="form-label" for="service_category_id">Kategori Kerusakan</label>
                    <select id="service_category_id" name="service_category_id" class="form-select" required>
                        <option value="">Pilih kategori…</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((string) old('service_category_id') === (string) $cat->id)>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                    <x-field-error name="service_category_id" />
                </div>
                <div class="col-12">
                    <label class="form-label" for="problem_description">Deskripsi Kerusakan</label>
                    <textarea id="problem_description" name="problem_description" rows="3" class="form-control"
                              maxlength="1000" placeholder="Contoh: Motor mati total di pinggir jalan, starter tidak bunyi sama sekali."
                              required>{{ old('problem_description') }}</textarea>
                    <x-field-error name="problem_description" />
                </div>
                <div class="col-12">
                    <label class="form-label" for="notes">Catatan Tambahan (opsional)</label>
                    <input id="notes" name="notes" class="form-control" maxlength="500"
                           placeholder="Patokan lokasi, warna kendaraan, dll." value="{{ old('notes') }}">
                    <x-field-error name="notes" />
                </div>

                {{-- LOKASI --}}
                <div class="col-12">
                    <label class="form-label">Lokasi Anda</label>
                    <div class="input-group mb-2">
                        <input type="text" id="map-search" class="form-control" placeholder="Cari alamat atau tempat…">
                        <button type="button" id="btn-search" class="btn-ghost">Cari</button>
                        <button type="button" id="btn-locate" class="btn-bs"><i class="bi bi-crosshair"></i> Lokasi Saya</button>
                    </div>
                    <div id="pick-map" class="map-box map-dark"
                         data-lat="{{ config('bengkel.map_center.0') }}"
                         data-lng="{{ config('bengkel.map_center.1') }}"></div>
                    <div id="location-status" class="small text-muted mt-2">
                        Tekan "Lokasi Saya", cari alamat, atau klik peta untuk menaruh pin. Pin bisa digeser.
                    </div>
                    <input type="hidden" id="latitude" name="latitude" value="{{ old('latitude') }}">
                    <input type="hidden" id="longitude" name="longitude" value="{{ old('longitude') }}">
                    <x-field-error name="latitude" />
                </div>
                <div class="col-12">
                    <label class="form-label" for="address">Alamat / Patokan Lokasi</label>
                    <textarea id="address" name="address" rows="2" class="form-control" maxlength="500"
                              placeholder="Terisi otomatis dari peta, boleh diubah.">{{ old('address') }}</textarea>
                    <x-field-error name="address" />
                </div>
            </div>

            <button type="submit" id="btn-submit" class="btn-bs w-100 mt-3 py-2">
                <span class="btn-label"><i class="bi bi-send-fill"></i> Kirim Permintaan Bantuan</span>
                <span class="btn-loading d-none"><span class="spinner-border spinner-border-sm"></span> Mengirim…</span>
            </button>
        </form>
    </div>

    {{-- SIDEBAR --}}
    <div class="col-lg-4">
        <div class="bs-card mb-3" id="lacak">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-search"></i> Lacak Pesanan</h2>

            @if ($lookupErrors->any())
                <div class="alert alert-bs danger py-2 small">
                    @foreach ($lookupErrors->all() as $m) <div>{{ $m }}</div> @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('orders.lookup') }}" novalidate>
                @csrf
                <div class="mb-2">
                    <label class="form-label" for="lookup_order_number">Nomor Pesanan</label>
                    <input id="lookup_order_number" name="lookup_order_number" class="form-control text-uppercase"
                           placeholder="BS-2026-001" maxlength="30" value="{{ old('lookup_order_number') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="lookup_phone">Nomor WhatsApp</label>
                    <input id="lookup_phone" name="lookup_phone" class="form-control" inputmode="tel"
                           placeholder="081234567890" maxlength="20" value="{{ old('lookup_phone') }}" required>
                </div>
                <button type="submit" class="btn-bs w-100">Lacak</button>
            </form>
        </div>

        <div class="bs-card">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-clock-history"></i> Pesanan Saya</h2>
            @forelse ($myOrders as $o)
                <a href="{{ route('orders.show', $o->order_number) }}" class="bs-card-2 d-block mb-2 text-reset">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-semibold">{{ $o->order_number }}</div>
                            <div class="text-muted small">{{ $o->vehicle->label() }} · {{ $o->created_at->translatedFormat('d M Y') }}</div>
                        </div>
                        <x-status-badge :status="$o->status" />
                    </div>
                </a>
            @empty
                <div class="text-muted small">Belum ada pesanan di perangkat ini. Pesanan yang Anda buat atau lacak akan muncul di sini.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/location-picker.js') }}"></script>
@endpush