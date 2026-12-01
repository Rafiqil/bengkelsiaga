<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Mechanic;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public const METHODS = ['tunai', 'transfer', 'qris'];

    public function __construct(private readonly OrderService $orders)
    {
    }

    /** Pelanggan memilih (atau mengganti) metode. Pembayaran masih berstatus "menunggu". */
    public function choose(Order $order, string $method): Payment
    {
        if (! in_array($method, self::METHODS, true)) {
            throw new DomainException('Metode pembayaran tidak valid.');
        }

        return DB::transaction(function () use ($order, $method) {
            // Baris order dikunci lebih dulu agar permintaan bersamaan berjalan berurutan.
            $locked = Order::lockForUpdate()->find($order->id);

            if (! $locked || $locked->status !== OrderStatus::PekerjaanSelesai) {
                throw new DomainException('Pembayaran hanya dapat dilakukan setelah pekerjaan selesai.');
            }

            if ((float) $locked->total_amount <= 0) {
                throw new DomainException('Tagihan belum tersedia.');
            }

            $payment = Payment::where('order_id', $locked->id)->lockForUpdate()->first();

            if ($payment && $payment->status === 'berhasil') {
                throw new DomainException('Pesanan ini sudah dibayar.');
            }

            $payment ??= new Payment(['order_id' => $locked->id]);
            $payment->fill([
                'method' => $method,
                'amount' => $locked->total_amount,
                'status' => 'menunggu',
                'is_demo' => $method === 'qris',
            ])->save();

            $locked->update(['payment_status' => 'menunggu']);

            return $payment;
        });
    }

    /** Simulasi QRIS. Tidak ada transaksi nyata, hanya aktif jika mode DEMO menyala. */
    public function confirmQrisDemo(Order $order): Payment
    {
        if (! config('bengkel.demo_payment')) {
            throw new DomainException('Mode DEMO dinonaktifkan. QRIS sungguhan memerlukan integrasi payment gateway.');
        }

        return $this->settle($order->id, ['qris'], null);
    }

    public function confirmCashByMechanic(Order $order, Mechanic $mechanic, User $user): Payment
    {
        if ($order->mechanic_id !== $mechanic->id) {
            throw new DomainException('Pesanan ini bukan tugas Anda.');
        }

        return $this->settle($order->id, ['tunai'], $user);
    }

    /** Kasir/admin mengonfirmasi tunai atau transfer. QRIS tidak boleh dikonfirmasi manual. */
    public function confirmByStaff(Payment $payment, User $user): Payment
    {
        return $this->settle($payment->order_id, ['tunai', 'transfer'], $user);
    }

    /**
     * Tandai lunas, ubah status order, dan terbitkan struk dalam satu transaksi.
     *
     * @param  array<int, string>  $methods  metode yang boleh dikonfirmasi lewat jalur ini
     */
    private function settle(int $orderId, array $methods, ?User $confirmer): Payment
    {
        return DB::transaction(function () use ($orderId, $methods, $confirmer) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            $payment = Payment::where('order_id', $order->id)->lockForUpdate()->first();

            if (! $payment) {
                throw new DomainException('Belum ada metode pembayaran yang dipilih.');
            }
            if ($payment->status === 'berhasil') {
                throw new DomainException('Pembayaran ini sudah selesai.');
            }
            if ($payment->status !== 'menunggu') {
                throw new DomainException('Pembayaran tidak dalam status menunggu.');
            }
            if (! in_array($payment->method, $methods, true)) {
                throw new DomainException('Metode pembayaran ini tidak dapat dikonfirmasi dengan cara ini.');
            }
            if ($order->status !== OrderStatus::PekerjaanSelesai) {
                throw new DomainException('Status pesanan tidak sesuai untuk pembayaran.');
            }

            $prefix = $payment->is_demo ? 'DEMO-' : 'PAY-';

            $payment->update([
                'amount' => $order->total_amount,
                'status' => 'berhasil',
                'reference' => $prefix.strtoupper(Str::random(10)),
                'paid_at' => now(),
                'confirmed_by' => $confirmer?->id,
            ]);

            $order->update([
                'status' => OrderStatus::PembayaranSelesai,
                'payment_status' => 'lunas',
                'paid_at' => now(),
            ]);

            $this->orders->recordStatus(
                $order,
                OrderStatus::PembayaranSelesai,
                'Pembayaran '.$payment->methodLabel().' diterima'.($payment->is_demo ? ' (DEMO).' : '.'),
                $confirmer?->id
            );

            // Nomor struk diturunkan dari id pembayaran (unik), jadi tidak ada risiko bentrok.
            Receipt::create([
                'order_id' => $order->id,
                'payment_id' => $payment->id,
                'receipt_number' => sprintf('RC-%d-%05d', now()->year, $payment->id),
                'issued_at' => now(),
            ]);

            return $payment;
        });
    }
}