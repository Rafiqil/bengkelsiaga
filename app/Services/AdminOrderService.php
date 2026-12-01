<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Mechanic;
use App\Models\Order;
use App\Models\OrderRejection;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminOrderService
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly MechanicJobService $jobs,
    ) {
    }

    /** Status yang masih boleh dibatalkan staf. Setelah selesai, stok sudah berkurang. */
    public static function cancellable(): array
    {
        return [
            OrderStatus::MenungguMekanik, OrderStatus::MekanikDitemukan, OrderStatus::MenujuLokasi,
            OrderStatus::MekanikTiba, OrderStatus::SedangDikerjakan,
        ];
    }

    /** Tugaskan order yang masih menunggu kepada mekanik tertentu. */
    public function assign(Order $order, Mechanic $mechanic, User $actor): void
    {
        $mechanic->loadMissing('user');

        if (! $mechanic->user->is_active) {
            throw new DomainException('Akun mekanik tidak aktif.');
        }
        if (! $mechanic->is_available) {
            throw new DomainException('Mekanik sedang berstatus Tidak Aktif.');
        }
        if ($this->jobs->ongoingCount($mechanic) >= (int) config('bengkel.max_active_jobs')) {
            throw new DomainException('Mekanik sudah mencapai batas pekerjaan berjalan.');
        }

        $ok = DB::transaction(function () use ($order, $mechanic, $actor) {
            // Atomik, sama seperti saat mekanik menerima sendiri.
            $affected = Order::where('id', $order->id)
                ->whereNull('mechanic_id')
                ->where('status', OrderStatus::MenungguMekanik->value)
                ->update([
                    'mechanic_id' => $mechanic->id,
                    'status' => OrderStatus::MekanikDitemukan->value,
                    'accepted_at' => now(),
                ]);

            if ($affected !== 1) {
                return false;
            }

            // Penugasan manual menimpa penolakan lama oleh mekanik ini.
            OrderRejection::where('order_id', $order->id)->where('mechanic_id', $mechanic->id)->delete();

            $this->orders->recordStatus(
                $order,
                OrderStatus::MekanikDitemukan,
                Str::limit("Ditugaskan oleh {$actor->name} kepada {$mechanic->user->name}.", 250),
                $actor->id
            );

            return true;
        });

        if (! $ok) {
            throw new DomainException('Order sudah tidak menunggu mekanik.');
        }
    }

    public function cancel(Order $order, User $actor, ?string $reason): void
    {
        DB::transaction(function () use ($order, $actor, $reason) {
            $locked = Order::lockForUpdate()->find($order->id);

            if (! $locked || ! in_array($locked->status, self::cancellable(), true)) {
                throw new DomainException('Order dengan status ini tidak dapat dibatalkan.');
            }

            $locked->update(['status' => OrderStatus::Dibatalkan, 'cancelled_at' => now()]);

            $note = "Dibatalkan oleh {$actor->name}".($reason ? ": {$reason}" : '.');
            $this->orders->recordStatus($locked, OrderStatus::Dibatalkan, Str::limit($note, 250), $actor->id);
        });
    }
}