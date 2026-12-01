<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\Geo;
use App\Support\OrderAccess;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders)
    {
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $order = $this->orders->create($request->validated());

        OrderAccess::grant($request, $order);

        return redirect()->route('orders.show', $order->order_number)
            ->with('success', 'Pesanan berhasil dibuat. Kami sedang mencarikan mekanik terdekat.');
    }

    /** Verifikasi nomor pesanan + nomor WhatsApp, lalu beri akses lewat session. */
    public function lookup(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('lookup', [
            'lookup_order_number' => ['required', 'string', 'max:30'],
            'lookup_phone' => ['required', 'string', 'max:20'],
        ], [
            'lookup_order_number.required' => 'Nomor pesanan wajib diisi.',
            'lookup_phone.required' => 'Nomor WhatsApp wajib diisi.',
        ]);

        $order = Order::where('order_number', strtoupper(trim($data['lookup_order_number'])))
            ->whereHas('customer', fn ($q) => $q->where('phone', Phone::normalize($data['lookup_phone'])))
            ->first();

        if (! $order) {
            // Pesan sama untuk nomor salah atau WhatsApp salah, agar nomor pesanan tidak bisa ditebak.
            throw ValidationException::withMessages([
                'lookup_order_number' => 'Nomor pesanan atau nomor WhatsApp tidak cocok.',
            ])->errorBag('lookup');
        }

        OrderAccess::grant($request, $order);

        return redirect()->route('orders.show', $order->order_number);
    }

    public function show(Request $request, string $orderNumber): View|RedirectResponse
    {
        $order = OrderAccess::resolve($request, $orderNumber);

        if (! $order) {
            return redirect(route('home').'#lacak')
                ->withInput(['lookup_order_number' => strtoupper($orderNumber)])
                ->withErrors(
                    ['lookup_order_number' => 'Masukkan nomor WhatsApp untuk membuka pesanan ini.'],
                    'lookup'
                );
        }

        $order->load([
            'customer', 'vehicle', 'category', 'mechanic.user',
            'histories', 'services', 'parts', 'photos',
            'payment', 'receipt', 'review',
        ]);

        return view('public.tracking', [
            'order' => $order,
            'steps' => OrderStatus::timeline(),
        ]);
    }

    /** Endpoint polling untuk halaman pelacakan. */
    public function status(Request $request, string $orderNumber): JsonResponse
    {
        $order = OrderAccess::resolve($request, $orderNumber);
        abort_if(! $order, 403, 'Akses ditolak.');

        $order->load('mechanic.user');

        $mechanic = null;
        $m = $order->mechanic;

        if ($m) {
            $mechanic = [
                'name' => $m->user->name,
                'phone' => $m->phone,
                'lat' => null,
                'lng' => null,
                'located_at' => null,
                'stale' => true,
                'distance_km' => null,
            ];

            // Lokasi mekanik hanya dibagikan selama perjalanan menuju pelanggan.
            $sharing = in_array($order->status->step(), [2, 3, 4], true);

            if ($sharing && $m->last_latitude !== null && $m->last_longitude !== null) {
                $stale = ! $m->last_located_at
                    || $m->last_located_at->lt(now()->subMinutes((int) config('bengkel.location_stale_minutes')));

                $mechanic['lat'] = $m->last_latitude;
                $mechanic['lng'] = $m->last_longitude;
                $mechanic['located_at'] = $m->last_located_at?->toIso8601String();
                $mechanic['stale'] = $stale;
                $mechanic['distance_km'] = round(
                    Geo::distanceKm($order->latitude, $order->longitude, $m->last_latitude, $m->last_longitude),
                    2
                );
            }
        }

        return response()->json([
            'status' => $order->status->value,
            'label' => $order->status->label(),
            'step' => $order->status->step(),
            'is_final' => ! $order->isActive(),
            'mechanic' => $mechanic,
        ]);
    }

    public function cancel(Request $request, string $orderNumber): RedirectResponse
    {
        $order = OrderAccess::resolve($request, $orderNumber);
        abort_if(! $order, 403, 'Akses ditolak.');

        if (! $this->orders->cancelByCustomer($order)) {
            return back()->with('error', 'Pesanan tidak dapat dibatalkan karena mekanik sudah menerimanya.');
        }

        return back()->with('success', 'Pesanan berhasil dibatalkan.');
    }
}