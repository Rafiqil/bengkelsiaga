<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Mechanic;
use App\Models\Order;
use App\Services\AdminOrderService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly AdminOrderService $service)
    {
    }

    public function show(Order $order): View
    {
        $order->load([
            'customer', 'vehicle', 'category', 'mechanic.user',
            'histories', 'services', 'parts', 'photos', 'payment.confirmer', 'review',
        ]);

        $mechanics = collect();
        if ($order->status === OrderStatus::MenungguMekanik) {
            $mechanics = Mechanic::with('user')
                ->where('is_available', true)
                ->whereHas('user', fn ($q) => $q->where('is_active', true))
                ->get()
                ->sortBy(fn ($m) => $m->user->name)
                ->values();
        }

        $cancellable = in_array($order->status, AdminOrderService::cancellable(), true);

        return view('admin.orders.show', compact('order', 'mechanics', 'cancellable'));
    }

    public function assign(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'mechanic_id' => ['required', 'integer', 'exists:mechanics,id'],
        ], [
            'mechanic_id.required' => 'Pilih mekanik terlebih dahulu.',
            'mechanic_id.exists' => 'Mekanik tidak ditemukan.',
        ]);

        try {
            $this->service->assign($order, Mechanic::findOrFail($data['mechanic_id']), $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Mekanik berhasil ditugaskan.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:150'],
        ], ['reason.max' => 'Alasan maksimal :max karakter.']);

        try {
            $this->service->cancel($order, $request->user(), $data['reason'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Order '.$order->order_number.' dibatalkan.');
    }
}