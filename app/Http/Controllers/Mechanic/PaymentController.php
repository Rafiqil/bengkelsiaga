<?php

namespace App\Http\Controllers\Mechanic;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\PaymentService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments)
    {
    }

    public function confirmCash(Request $request, Order $order): RedirectResponse
    {
        $mechanic = $request->user()->mechanic;
        abort_if(! $mechanic, 403, 'Profil mekanik tidak ditemukan.');
        abort_unless($order->mechanic_id === $mechanic->id, 403, 'Pesanan ini bukan tugas Anda.');

        try {
            $this->payments->confirmCashByMechanic($order, $mechanic, $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pembayaran tunai dikonfirmasi. Struk dikirim ke pelanggan.');
    }
}