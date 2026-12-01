<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Http\Request;

/** Akses pelanggan (tanpa login) ke pesanan, disimpan di session setelah verifikasi. */
final class OrderAccess
{
    private const KEY = 'order_access';

    public static function grant(Request $request, Order $order): void
    {
        $list = $request->session()->get(self::KEY, []);
        $list[] = $order->order_number;

        $request->session()->put(self::KEY, array_slice(array_values(array_unique($list)), -10));
    }

    /** Hanya mengembalikan pesanan jika nomornya ada di session pengunjung ini. */
    public static function resolve(Request $request, string $orderNumber): ?Order
    {
        $number = strtoupper($orderNumber);

        if (! in_array($number, $request->session()->get(self::KEY, []), true)) {
            return null;
        }

        return Order::where('order_number', $number)->first();
    }
}