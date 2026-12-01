<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use App\Support\OrderAccess;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments)
    {
    }

    /** Pilih atau ganti metode pembayaran. */
    public function store(Request $request, string $orderNumber): RedirectResponse
    {
        $order = OrderAccess::resolve($request, $orderNumber);
        abort_if(! $order, 403, 'Akses ditolak.');

        $data = $request->validate([
            'method' => ['required', 'in:tunai,transfer,qris'],
        ], [
            'method.required' => 'Pilih metode pembayaran.',
            'method.in' => 'Metode pembayaran tidak valid.',
        ]);

        try {
            $payment = $this->payments->choose($order, $data['method']);
        } catch (DomainException $e) {
            return redirect()->route('orders.show', $order->order_number)->with('error', $e->getMessage());
        }

        $redirect = redirect()->route('orders.show', $order->order_number)
            ->with('success', 'Metode pembayaran dipilih: '.$payment->methodLabel().'.');

        // Modal QR dibuka otomatis setelah halaman dimuat.
        return $payment->method === 'qris' ? $redirect->with('open_qris', true) : $redirect;
    }

    /** Konfirmasi simulasi QRIS (hanya mode DEMO). */
    public function confirmQris(Request $request, string $orderNumber): RedirectResponse
    {
        $order = OrderAccess::resolve($request, $orderNumber);
        abort_if(! $order, 403, 'Akses ditolak.');

        try {
            $this->payments->confirmQrisDemo($order);
        } catch (DomainException $e) {
            return redirect()->route('orders.show', $order->order_number)->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order->order_number)
            ->with('success', 'Pembayaran QRIS (DEMO) dikonfirmasi. Struk Anda sudah tersedia.');
    }
}