<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Vehicle;
use App\Support\Phone;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Buat pesanan baru. Mengulang hingga 5 kali jika nomor pesanan bentrok
     * (dua pelanggan memesan pada detik yang sama).
     *
     * @param  array<string, mixed>  $data  data tervalidasi dari StoreOrderRequest
     */
    public function create(array $data): Order
    {
        $attempts = 0;

        while (true) {
            try {
                return DB::transaction(fn () => $this->persist($data));
            } catch (UniqueConstraintViolationException $e) {
                if (++$attempts >= 5) {
                    throw $e;
                }
            }
        }
    }

    /** @param array<string, mixed> $data */
    private function persist(array $data): Order
    {
        $customer = Customer::firstOrCreate(
            ['phone' => Phone::normalize($data['phone']), 'name' => $data['customer_name']],
            ['email' => $data['email'] ?? null],
        );

        $vehicle = Vehicle::firstOrCreate(
            ['customer_id' => $customer->id, 'plate_number' => $data['plate_number']],
            [
                'type' => $data['vehicle_type'],
                'brand' => $data['vehicle_brand'],
                'model' => $data['vehicle_model'],
            ],
        );

        $hasActive = Order::where('vehicle_id', $vehicle->id)
            ->whereNotIn('status', [
                OrderStatus::PembayaranSelesai->value,
                OrderStatus::Dibatalkan->value,
            ])->exists();

        if ($hasActive) {
            throw ValidationException::withMessages([
                'plate_number' => 'Kendaraan ini masih memiliki pesanan aktif. Silakan lacak pesanan tersebut.',
            ]);
        }

        $order = Order::create([
            'order_number' => $this->nextOrderNumber(),
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'service_category_id' => $data['service_category_id'],
            'problem_description' => $data['problem_description'],
            'notes' => $data['notes'] ?? null,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'address' => $data['address'] ?? null,
            'status' => OrderStatus::MenungguMekanik,
        ]);

        $this->recordStatus($order, OrderStatus::MenungguMekanik, 'Pesanan dibuat oleh pelanggan.');

        return $order;
    }

    /** Format BS-{tahun}-{urutan 3 digit}. Keunikan dijaga oleh unique index. */
    private function nextOrderNumber(): string
    {
        $prefix = 'BS-'.now()->year.'-';

        $last = Order::where('order_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('order_number');

        $seq = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }

    public function recordStatus(Order $order, OrderStatus $status, ?string $note = null, ?int $userId = null): void
    {
        OrderStatusHistory::create([
            'order_id' => $order->id,
            'status' => $status->value,
            'note' => $note,
            'changed_by' => $userId,
        ]);
    }

    /** Batalkan pesanan oleh pelanggan. Hanya bisa saat masih menunggu mekanik. */
    public function cancelByCustomer(Order $order): bool
    {
        return DB::transaction(function () use ($order) {
            $locked = Order::lockForUpdate()->find($order->id);

            if (! $locked || $locked->status !== OrderStatus::MenungguMekanik) {
                return false;
            }

            $locked->update([
                'status' => OrderStatus::Dibatalkan,
                'cancelled_at' => now(),
            ]);
            $this->recordStatus($locked, OrderStatus::Dibatalkan, 'Dibatalkan oleh pelanggan.');

            return true;
        });
    }
}