<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Support\OrderAccess;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, string $orderNumber): RedirectResponse
    {
        $order = OrderAccess::resolve($request, $orderNumber);
        abort_if(! $order, 403, 'Akses ditolak.');

        $back = redirect(route('orders.show', $order->order_number).'#ulasan');

        if ($order->status !== OrderStatus::PembayaranSelesai || ! $order->mechanic_id) {
            return $back->with('error', 'Ulasan hanya dapat diberikan setelah pembayaran selesai.');
        }

        if ($order->review()->exists()) {
            return $back->with('error', 'Anda sudah memberikan ulasan untuk pesanan ini.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'mechanic_feedback' => ['nullable', 'string', 'max:500'],
        ], [
            'rating.required' => 'Pilih jumlah bintang.',
            'rating.integer' => 'Penilaian tidak valid.',
            'rating.between' => 'Penilaian harus antara 1 sampai 5 bintang.',
            'comment.max' => 'Ulasan maksimal :max karakter.',
            'mechanic_feedback.max' => 'Masukan untuk mekanik maksimal :max karakter.',
        ]);

        try {
            Review::create([
                'order_id' => $order->id,
                'mechanic_id' => $order->mechanic_id,
                'rating' => $data['rating'],
                'comment' => $data['comment'] ?? null,
                'mechanic_feedback' => $data['mechanic_feedback'] ?? null,
            ]);
        } catch (UniqueConstraintViolationException) {
            return $back->with('error', 'Anda sudah memberikan ulasan untuk pesanan ini.');
        }

        return $back->with('success', 'Terima kasih! Ulasan Anda berhasil dikirim.');
    }
}