<form method="POST" action="{{ route('mechanic.jobs.bill', $order) }}" id="bill-form" class="js-once" novalidate>
    @csrf
    @method('PUT')

    <strong class="d-block mb-2"><i class="bi bi-receipt"></i> Pembuat Tagihan</strong>

    <div class="form-label">Jasa</div>
    <div class="table-responsive mb-3">
        <table class="table table-bs align-middle">
            <thead><tr><th>Jasa</th><th class="text-end">Harga</th><th style="width:90px">Jumlah</th></tr></thead>
            <tbody>
                @forelse ($services as $s)
                    <tr>
                        <td>
                            {{ $s->name }}
                            @if ($s->description)<div class="text-muted" style="font-size:.72rem">{{ $s->description }}</div>@endif
                        </td>
                        <td class="text-end">{{ \App\Support\Money::rp($s->price) }}</td>
                        <td>
                            <input type="number" min="0" max="99" inputmode="numeric"
                                   class="form-control form-control-sm bill-qty" data-price="{{ (float) $s->price }}"
                                   name="services[{{ $s->id }}]"
                                   value="{{ old('services.'.$s->id, $existingServices[$s->id] ?? 0) }}">
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-3">Belum ada jasa aktif di katalog.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="form-label">Suku Cadang</div>
    <div class="table-responsive mb-3">
        <table class="table table-bs align-middle">
            <thead><tr><th>Suku cadang</th><th class="text-end">Harga</th><th class="text-center">Stok</th><th style="width:90px">Jumlah</th></tr></thead>
            <tbody>
                @forelse ($parts as $p)
                    <tr>
                        <td>{{ $p->name }}</td>
                        <td class="text-end">{{ \App\Support\Money::rp($p->price) }}</td>
                        <td class="text-center">{{ $p->stock }}</td>
                        <td>
                            <input type="number" min="0" max="{{ $p->stock }}" inputmode="numeric"
                                   class="form-control form-control-sm bill-qty" data-price="{{ (float) $p->price }}"
                                   name="parts[{{ $p->id }}]"
                                   value="{{ old('parts.'.$p->id, $existingParts[$p->id] ?? 0) }}">
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada suku cadang yang cocok dan tersedia.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="labor_cost">Ongkos Kerja Tambahan (Rp)</label>
            <input type="number" min="0" step="1000" id="labor_cost" name="labor_cost" class="form-control bill-extra"
                   value="{{ old('labor_cost', (int) $order->labor_cost) }}">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="additional_cost">Biaya Tambahan (Rp)</label>
            <input type="number" min="0" step="1000" id="additional_cost" name="additional_cost" class="form-control bill-extra"
                   value="{{ old('additional_cost', (int) $order->additional_cost) }}">
        </div>
        <div class="col-12">
            <label class="form-label" for="additional_cost_note">Keterangan Biaya Tambahan</label>
            <input id="additional_cost_note" name="additional_cost_note" class="form-control" maxlength="150"
                   placeholder="Contoh: transport di luar jangkauan"
                   value="{{ old('additional_cost_note', $order->additional_cost_note) }}">
        </div>
        <div class="col-12">
            <label class="form-label" for="mechanic_notes">Catatan Mekanik</label>
            <textarea id="mechanic_notes" name="mechanic_notes" rows="3" maxlength="1000" class="form-control"
                      placeholder="Temuan, tindakan, dan saran untuk pelanggan.">{{ old('mechanic_notes', $order->mechanic_notes) }}</textarea>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <div>
            <span class="text-muted small">Total (pratinjau)</span>
            <div class="fw-bold" style="font-size:1.3rem;color:var(--accent-2)" id="bill-total">Rp 0</div>
        </div>
        <button type="submit" class="btn-bs">Simpan Tagihan</button>
    </div>
    <div class="text-muted small mt-2">Stok suku cadang baru dikurangi saat Anda menyelesaikan pekerjaan.</div>
</form>