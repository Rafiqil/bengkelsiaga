<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\InventoryTransaction;
use App\Models\Mechanic;
use App\Models\MechanicLocation;
use App\Models\Order;
use App\Models\OrderPart;
use App\Models\OrderRejection;
use App\Models\OrderService as OrderServiceItem;
use App\Models\Service;
use App\Models\SparePart;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class MechanicJobService
{
    private const TRANSITIONS = [
        'berangkat' => [
            'from' => OrderStatus::MekanikDitemukan, 'to' => OrderStatus::MenujuLokasi,
            'note' => 'Mekanik berangkat menuju lokasi pelanggan.', 'stamp' => null,
        ],
        'tiba' => [
            'from' => OrderStatus::MenujuLokasi, 'to' => OrderStatus::MekanikTiba,
            'note' => 'Mekanik tiba di lokasi.', 'stamp' => 'arrived_at',
        ],
        'mulai' => [
            'from' => OrderStatus::MekanikTiba, 'to' => OrderStatus::SedangDikerjakan,
            'note' => 'Pengerjaan dimulai.', 'stamp' => 'started_at',
        ],
    ];

    public function __construct(private readonly OrderService $orders)
    {
    }

    /** @param array<int, OrderStatus> $cases @return array<int, string> */
    public static function values(array $cases): array
    {
        return array_map(fn (OrderStatus $c) => $c->value, $cases);
    }

    /** Status pekerjaan yang sedang berjalan (dihitung untuk batas pekerjaan). */
    public static function ongoing(): array
    {
        return [
            OrderStatus::MekanikDitemukan, OrderStatus::MenujuLokasi,
            OrderStatus::MekanikTiba, OrderStatus::SedangDikerjakan,
        ];
    }

    public function ongoingCount(Mechanic $mechanic): int
    {
        return Order::where('mechanic_id', $mechanic->id)
            ->whereIn('status', self::values(self::ongoing()))
            ->count();
    }

    /** Order yang masih menunggu mekanik dan belum ditolak oleh mekanik ini. */
    public function poolFor(Mechanic $mechanic): Builder
    {
        return Order::query()
            ->where('status', OrderStatus::MenungguMekanik->value)
            ->whereNull('mechanic_id')
            ->whereDoesntHave('rejections', fn ($q) => $q->where('mechanic_id', $mechanic->id));
    }

    public function isInPool(Order $order, Mechanic $mechanic): bool
    {
        return $this->poolFor($mechanic)->whereKey($order->id)->exists();
    }

    public function accept(Order $order, Mechanic $mechanic, User $user): void
    {
        if (! $mechanic->is_available) {
            throw new DomainException('Ubah status Anda menjadi Aktif terlebih dahulu untuk menerima order.');
        }

        if ($this->ongoingCount($mechanic) >= (int) config('bengkel.max_active_jobs')) {
            throw new DomainException('Batas pekerjaan berjalan tercapai. Selesaikan pekerjaan Anda terlebih dahulu.');
        }

        if (OrderRejection::where('order_id', $order->id)->where('mechanic_id', $mechanic->id)->exists()) {
            throw new DomainException('Anda sudah menolak order ini.');
        }

        $ok = DB::transaction(function () use ($order, $mechanic, $user) {
            // Atomik: hanya satu mekanik yang bisa membuat baris ini berubah.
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

            $this->orders->recordStatus(
                $order, OrderStatus::MekanikDitemukan, "Order diterima oleh {$user->name}.", $user->id
            );

            return true;
        });

        if (! $ok) {
            throw new DomainException('Order sudah diambil mekanik lain atau dibatalkan pelanggan.');
        }
    }

    public function reject(Order $order, Mechanic $mechanic): void
    {
        if (! $this->isInPool($order, $mechanic)) {
            throw new DomainException('Order ini tidak lagi tersedia.');
        }

        OrderRejection::firstOrCreate(['order_id' => $order->id, 'mechanic_id' => $mechanic->id]);
    }

    /** Mekanik melepas tugas sebelum tiba. Order kembali ke pool. */
    public function release(Order $order, Mechanic $mechanic, User $user): void
    {
        DB::transaction(function () use ($order, $mechanic, $user) {
            $locked = $this->lockOwned($order, $mechanic);

            if (! in_array($locked->status, [OrderStatus::MekanikDitemukan, OrderStatus::MenujuLokasi], true)) {
                throw new DomainException('Tugas tidak dapat dilepas setelah Anda tiba di lokasi.');
            }

            $locked->update([
                'mechanic_id' => null,
                'status' => OrderStatus::MenungguMekanik,
                'accepted_at' => null,
            ]);

            OrderRejection::firstOrCreate(['order_id' => $locked->id, 'mechanic_id' => $mechanic->id]);

            $this->orders->recordStatus(
                $locked, OrderStatus::MenungguMekanik, 'Mekanik melepas tugas. Mencari mekanik lain.', $user->id
            );
        });
    }

    public function transition(Order $order, Mechanic $mechanic, User $user, string $action): void
    {
        $t = self::TRANSITIONS[$action] ?? null;
        if (! $t) {
            throw new DomainException('Aksi tidak dikenal.');
        }

        DB::transaction(function () use ($order, $mechanic, $user, $t) {
            $locked = $this->lockOwned($order, $mechanic);

            if ($locked->status !== $t['from']) {
                throw new DomainException('Status pesanan tidak sesuai. Muat ulang halaman lalu coba lagi.');
            }

            $attrs = ['status' => $t['to']];
            if ($t['stamp']) {
                $attrs[$t['stamp']] = now();
            }

            $locked->update($attrs);
            $this->orders->recordStatus($locked, $t['to'], $t['note'], $user->id);
        });
    }

    /**
     * Simpan tagihan. Stok hanya divalidasi di sini dan baru dikurangi saat pekerjaan selesai.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveBill(Order $order, Mechanic $mechanic, array $data): Order
    {
        return DB::transaction(function () use ($order, $mechanic, $data) {
            $locked = $this->lockOwned($order, $mechanic);

            if (! in_array($locked->status, [OrderStatus::MekanikTiba, OrderStatus::SedangDikerjakan], true)) {
                throw new DomainException('Tagihan hanya dapat diubah setelah Anda tiba dan sebelum pekerjaan diselesaikan.');
            }

            $vehicleType = $locked->vehicle->type;
            $serviceQty = $this->cleanQty($data['services'] ?? []);
            $partQty = $this->cleanQty($data['parts'] ?? []);

            $services = Service::active()->whereIn('id', array_keys($serviceQty))->get();
            if ($services->count() !== count($serviceQty)) {
                throw new DomainException('Ada jasa yang sudah tidak tersedia. Muat ulang halaman.');
            }

            $parts = SparePart::active()
                ->whereIn('id', array_keys($partQty))
                ->whereIn('vehicle_type', [$vehicleType, 'semua'])
                ->lockForUpdate()
                ->get();
            if ($parts->count() !== count($partQty)) {
                throw new DomainException('Ada suku cadang yang tidak tersedia atau tidak cocok. Muat ulang halaman.');
            }

            $locked->services()->delete();
            $locked->parts()->delete();

            $servicesSum = 0.0;
            foreach ($services as $s) {
                $qty = $serviceQty[$s->id];
                OrderServiceItem::create([
                    'order_id' => $locked->id, 'service_id' => $s->id,
                    'name' => $s->name, 'price' => $s->price, 'qty' => $qty,
                ]);
                $servicesSum += (float) $s->price * $qty;
            }

            $partsSum = 0.0;
            foreach ($parts as $p) {
                $qty = $partQty[$p->id];
                if ($p->stock < $qty) {
                    throw new DomainException("Stok {$p->name} tidak cukup (tersisa {$p->stock}).");
                }
                OrderPart::create([
                    'order_id' => $locked->id, 'spare_part_id' => $p->id,
                    'name' => $p->name, 'price' => $p->price, 'qty' => $qty,
                ]);
                $partsSum += (float) $p->price * $qty;
            }

            $labor = round((float) ($data['labor_cost'] ?? 0), 2);
            $extra = round((float) ($data['additional_cost'] ?? 0), 2);

            $locked->update([
                'labor_cost' => $labor,
                'additional_cost' => $extra,
                'additional_cost_note' => $extra > 0 ? ($data['additional_cost_note'] ?? null) : null,
                'parts_total' => $partsSum,
                'total_amount' => $servicesSum + $partsSum + $labor + $extra,
                'mechanic_notes' => $data['mechanic_notes'] ?? null,
            ]);

            return $locked;
        });
    }

    /** Selesaikan pekerjaan: kurangi stok dengan kunci baris, catat mutasi, ubah status. */
    public function complete(Order $order, Mechanic $mechanic, User $user): void
    {
        DB::transaction(function () use ($order, $mechanic, $user) {
            $locked = $this->lockOwned($order, $mechanic);

            if ($locked->status !== OrderStatus::SedangDikerjakan) {
                throw new DomainException('Pekerjaan hanya dapat diselesaikan saat status "Sedang Dikerjakan".');
            }

            if ((float) $locked->total_amount <= 0) {
                throw new DomainException('Isi dan simpan tagihan terlebih dahulu sebelum menyelesaikan pekerjaan.');
            }

            $locked->load('parts');
            $ids = $locked->parts->pluck('spare_part_id')->filter()->unique()->all();
            $stocks = SparePart::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');

            foreach ($locked->parts as $line) {
                if (! $line->spare_part_id) {
                    continue;
                }

                $part = $stocks->get($line->spare_part_id);
                if (! $part) {
                    continue;
                }

                if ($part->stock < $line->qty) {
                    throw new DomainException("Stok {$part->name} tidak cukup (tersisa {$part->stock}).");
                }

                $part->decrement('stock', $line->qty);

                InventoryTransaction::create([
                    'spare_part_id' => $part->id,
                    'order_id' => $locked->id,
                    'type' => 'keluar',
                    'quantity' => $line->qty,
                    'note' => "Dipakai pada order {$locked->order_number}",
                    'user_id' => $user->id,
                ]);
            }

            $locked->update(['status' => OrderStatus::PekerjaanSelesai, 'completed_at' => now()]);
            $this->orders->recordStatus(
                $locked, OrderStatus::PekerjaanSelesai, 'Pekerjaan selesai. Menunggu pembayaran.', $user->id
            );
        });
    }

    /**
     * Simpan lokasi mekanik hanya jika ia punya order dalam fase menuju/tiba.
     * Mengembalikan false jika tidak ada order yang berhak menerima lokasi.
     */
    public function updateLocation(Mechanic $mechanic, float $lat, float $lng): bool
    {
        $order = Order::where('mechanic_id', $mechanic->id)
            ->whereIn('status', self::values([
                OrderStatus::MekanikDitemukan, OrderStatus::MenujuLokasi, OrderStatus::MekanikTiba,
            ]))
            ->latest('id')
            ->first();

        if (! $order) {
            return false;
        }

        $prev = $mechanic->last_located_at;

        $mechanic->update([
            'last_latitude' => $lat,
            'last_longitude' => $lng,
            'last_located_at' => now(),
        ]);

        if (! $prev || $prev->lt(now()->subSeconds(5))) {
            MechanicLocation::create([
                'mechanic_id' => $mechanic->id,
                'order_id' => $order->id,
                'latitude' => $lat,
                'longitude' => $lng,
                'recorded_at' => now(),
            ]);
        }

        return true;
    }

    private function lockOwned(Order $order, Mechanic $mechanic): Order
    {
        $locked = Order::lockForUpdate()->find($order->id);

        if (! $locked || $locked->mechanic_id !== $mechanic->id) {
            throw new DomainException('Pesanan ini bukan tugas Anda.');
        }

        return $locked;
    }

    /** @param array<int|string, mixed> $input @return array<int, int> id => qty (qty > 0) */
    private function cleanQty(array $input): array
    {
        $out = [];
        foreach ($input as $id => $qty) {
            $id = (int) $id;
            $qty = (int) $qty;
            if ($id > 0 && $qty > 0) {
                $out[$id] = $qty;
            }
        }

        return $out;
    }
}