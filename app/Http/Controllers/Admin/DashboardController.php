<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'payment' => ['nullable', 'in:belum_bayar,menunggu,lunas'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ], [
            'status.enum' => 'Status tidak valid.',
            'payment.in' => 'Status pembayaran tidak valid.',
            'from.date' => 'Tanggal awal tidak valid.',
            'to.date' => 'Tanggal akhir tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $stats = [
            'total' => Order::count(),
            'menunggu' => Order::where('status', OrderStatus::MenungguMekanik)->count(),
            'aktif' => Order::whereIn('status', [
                OrderStatus::MekanikDitemukan, OrderStatus::MenujuLokasi,
                OrderStatus::MekanikTiba, OrderStatus::SedangDikerjakan,
                OrderStatus::PekerjaanSelesai,
            ])->count(),
            'selesai' => Order::where('status', OrderStatus::PembayaranSelesai)->count(),
            'transaksi' => (float) Payment::where('status', 'berhasil')->sum('amount'),
        ];

        // QRIS tidak ditampilkan: tidak boleh dikonfirmasi manual oleh staf.
        $pendingPayments = Payment::with(['order.customer', 'order.vehicle'])
            ->where('status', 'menunggu')
            ->whereIn('method', ['tunai', 'transfer'])
            ->oldest()
            ->get();

        $q = trim((string) ($f['q'] ?? ''));

        $orders = Order::query()
            ->with(['customer', 'mechanic.user', 'vehicle', 'category'])
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $digits = preg_replace('/\D+/', '', $q) ?? '';

                $query->where(function ($w) use ($like, $digits) {
                    $w->where('order_number', 'like', $like)
                        ->orWhereHas('vehicle', fn ($v) => $v->where('plate_number', 'like', $like))
                        ->orWhereHas('mechanic.user', fn ($u) => $u->where('name', 'like', $like))
                        ->orWhereHas('customer', function ($c) use ($like, $digits) {
                            $c->where('name', 'like', $like)->orWhere('phone', 'like', $like);
                            if (strlen($digits) >= 4) {
                                $c->orWhere('phone', 'like', '%'.Phone::normalize($digits).'%');
                            }
                        });
                });
            })
            ->when($f['status'] ?? null, fn ($query, $v) => $query->where('status', $v))
            ->when($f['payment'] ?? null, fn ($query, $v) => $query->where('payment_status', $v))
            ->when($f['from'] ?? null, fn ($query, $v) => $query->whereDate('created_at', '>=', $v))
            ->when($f['to'] ?? null, fn ($query, $v) => $query->whereDate('created_at', '<=', $v))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.dashboard', compact('stats', 'orders', 'pendingPayments'));
    }
}