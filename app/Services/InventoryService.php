<?php

namespace App\Services;

use App\Models\InventoryTransaction;
use App\Models\OrderPart;
use App\Models\SparePart;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public const MAX_STOCK = 10000000;

    /** @param array<string, mixed> $data */
    public function create(array $data, User $user): SparePart
    {
        return DB::transaction(function () use ($data, $user) {
            $stock = (int) ($data['stock'] ?? 0);

            $part = SparePart::create([
                'sku' => $data['sku'],
                'name' => $data['name'],
                'vehicle_type' => $data['vehicle_type'],
                'price' => $data['price'],
                'stock' => $stock,
                'min_stock' => $data['min_stock'],
                'is_active' => (bool) $data['is_active'],
            ]);

            if ($stock > 0) {
                InventoryTransaction::create([
                    'spare_part_id' => $part->id,
                    'type' => 'masuk',
                    'quantity' => $stock,
                    'note' => 'Stok awal',
                    'user_id' => $user->id,
                ]);
            }

            return $part;
        });
    }

    /**
     * Catat mutasi stok. Baris suku cadang dikunci agar dua petugas tidak saling menimpa.
     * quantity: jumlah (masuk/keluar) atau stok baru hasil hitung fisik (koreksi).
     */
    public function adjust(SparePart $part, string $type, int $quantity, ?string $note, User $user): SparePart
    {
        return DB::transaction(function () use ($part, $type, $quantity, $note, $user) {
            $locked = SparePart::lockForUpdate()->findOrFail($part->id);
            $current = (int) $locked->stock;

            switch ($type) {
                case 'masuk':
                    if ($quantity < 1) {
                        throw new DomainException('Jumlah stok masuk minimal 1.');
                    }
                    $new = $current + $quantity;
                    $delta = $quantity;
                    break;

                case 'keluar':
                    if ($quantity < 1) {
                        throw new DomainException('Jumlah stok keluar minimal 1.');
                    }
                    if ($quantity > $current) {
                        throw new DomainException("Stok tidak cukup. Stok saat ini {$current}.");
                    }
                    $new = $current - $quantity;
                    $delta = $quantity;
                    break;

                case 'koreksi':
                    $new = $quantity;
                    $delta = $new - $current; // bertanda: negatif jika stok dikurangi
                    if ($delta === 0) {
                        throw new DomainException('Stok baru sama dengan stok saat ini. Tidak ada yang diubah.');
                    }
                    break;

                default:
                    throw new DomainException('Jenis mutasi tidak valid.');
            }

            if ($new > self::MAX_STOCK) {
                throw new DomainException('Stok melebihi batas maksimal yang diizinkan.');
            }

            $locked->update(['stock' => $new]);

            InventoryTransaction::create([
                'spare_part_id' => $locked->id,
                'type' => $type,
                'quantity' => $delta,
                'note' => $note,
                'user_id' => $user->id,
            ]);

            return $locked;
        });
    }

    /** Hapus hanya jika belum pernah dipakai di order. Jika sudah, sarankan nonaktifkan. */
    public function delete(SparePart $part): void
    {
        DB::transaction(function () use ($part) {
            $locked = SparePart::lockForUpdate()->findOrFail($part->id);

            $used = OrderPart::where('spare_part_id', $locked->id)->exists()
                || InventoryTransaction::where('spare_part_id', $locked->id)->whereNotNull('order_id')->exists();

            if ($used) {
                throw new DomainException('Suku cadang ini pernah dipakai pada order dan tidak dapat dihapus. Nonaktifkan saja.');
            }

            $locked->delete(); // riwayat mutasi manual ikut terhapus (cascade)
        });
    }
}