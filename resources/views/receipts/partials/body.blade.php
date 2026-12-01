@php
    $money = fn ($v) => \App\Support\Money::rp($v);
    $servicesSum = $order->services->sum(fn ($s) => (float) $s->price * $s->qty);
@endphp
<div class="paper">
    <table>
        <tr>
            <td class="logo" style="width:34px">BS</td>
            <td>
                <div class="brand">BENGKEL SIAGA</div>
                <div class="sub">Bengkel Online &amp; Jemput Darurat</div>
            </td>
        </tr>
    </table>

    <div class="hr"></div>

    <table class="meta">
        <tr><td>No. Struk</td><td>{{ $receipt->receipt_number }}</td></tr>
        <tr><td>No. Order</td><td>{{ $order->order_number }}</td></tr>
        <tr><td>Tanggal</td><td>{{ ($payment->paid_at ?? $receipt->issued_at)->translatedFormat('d M Y, H:i') }} WIB</td></tr>
        <tr><td>Pelanggan</td><td>{{ $order->customer->name }}</td></tr>
        <tr><td>Mekanik</td><td>{{ $order->mechanic?->user->name ?? '—' }}</td></tr>
        <tr><td>Kendaraan</td><td>{{ $order->vehicle->label() }} ({{ ucfirst($order->vehicle->type) }})</td></tr>
        <tr><td>Nomor Polisi</td><td>{{ $order->vehicle->plate_number }}</td></tr>
        <tr><td>Metode Bayar</td><td>{{ $payment->methodLabel() }}</td></tr>
        <tr><td>Referensi</td><td>{{ $payment->reference }}</td></tr>
    </table>

    <div class="hr"></div>

    <table class="items">
        <thead>
            <tr><th>Item</th><th class="c">Qty</th><th class="r">Subtotal</th></tr>
        </thead>
        <tbody>
            @foreach ($order->services as $s)
                <tr><td>{{ $s->name }}<div class="muted" style="font-size:9px">{{ $money($s->price) }}</div></td><td class="c">{{ $s->qty }}</td><td class="r">{{ $money($s->subtotal()) }}</td></tr>
            @endforeach
            @foreach ($order->parts as $p)
                <tr><td>{{ $p->name }}<div class="muted" style="font-size:9px">{{ $money($p->price) }}</div></td><td class="c">{{ $p->qty }}</td><td class="r">{{ $money($p->subtotal()) }}</td></tr>
            @endforeach
            @if ((float) $order->labor_cost > 0)
                <tr><td>Ongkos kerja</td><td class="c">1</td><td class="r">{{ $money($order->labor_cost) }}</td></tr>
            @endif
            @if ((float) $order->additional_cost > 0)
                <tr><td>{{ $order->additional_cost_note ?: 'Biaya tambahan' }}</td><td class="c">1</td><td class="r">{{ $money($order->additional_cost) }}</td></tr>
            @endif
        </tbody>
    </table>

    <div class="hr"></div>

    <table>
        @if ($servicesSum > 0)<tr><td>Jasa</td><td class="r">{{ $money($servicesSum) }}</td></tr>@endif
        @if ((float) $order->parts_total > 0)<tr><td>Suku cadang</td><td class="r">{{ $money($order->parts_total) }}</td></tr>@endif
        @if ((float) $order->labor_cost > 0)<tr><td>Ongkos kerja</td><td class="r">{{ $money($order->labor_cost) }}</td></tr>@endif
        @if ((float) $order->additional_cost > 0)<tr><td>Biaya tambahan</td><td class="r">{{ $money($order->additional_cost) }}</td></tr>@endif
        <tr class="total"><td>TOTAL</td><td class="r">{{ $money($payment->amount) }}</td></tr>
    </table>

    <div class="paid">LUNAS</div>

    @if ($payment->is_demo)
        <div class="demo">
            <strong>MODE DEMO.</strong> Pembayaran ini diproses dalam mode demonstrasi. Bukan bukti transaksi bank atau QRIS yang sesungguhnya.
        </div>
    @endif

    @if ($order->mechanic_notes)
        <div class="hr"></div>
        <div class="muted" style="font-size:10px">Catatan mekanik:</div>
        <div>{{ $order->mechanic_notes }}</div>
    @endif

    <div class="foot">
        Terima kasih telah menggunakan BengkelSiaga.<br>
        Simpan struk ini sebagai bukti pembayaran.
    </div>
</div>