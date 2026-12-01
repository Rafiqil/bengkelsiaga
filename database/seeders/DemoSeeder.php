<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Mechanic;
use App\Models\Order;
use App\Models\OrderPart;
use App\Models\OrderService as OrderServiceItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\Review;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SparePart;
use App\Models\Vehicle;
use App\Support\Phone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh untuk demonstrasi dan tangkapan layar. Hanya untuk non-produksi.
 * Semua pembayaran ditandai DEMO. Stok suku cadang TIDAK dikurangi oleh seeder ini.
 *
 * Jalankan: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    private const NAMES = ['Rina Marlina', 'Doni Pratama', 'Siti Aminah', 'Fajar Nugroho', 'Lia Anggraini', 'Joko Santoso', 'Maya Putri', 'Teuku Rizki'];

    private const PROBLEMS = [
        'Motor mati total di pinggir jalan, starter tidak bunyi.',
        'Ban belakang bocor, tidak bisa dipakai jalan.',
        'Aki soak, mesin tidak mau menyala.',
        'Rem terasa blong dan berbunyi.',
        'Mesin overheat dan mengeluarkan asap.',
    ];

    private const COMMENTS = [
        'Mekanik cepat datang dan ramah.',
        'Pekerjaan rapi, harga sesuai.',
        'Penjelasan jelas, terima kasih.',
        'Lumayan, agak lama menunggu.',
    ];

    private int $seq = 0;

    private int $cust = 0;

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoSeeder tidak boleh dijalankan di produksi.');

            return;
        }

        $this->call([UserSeeder::class, CatalogSeeder::class]);

        if (Order::where('order_number', 'like', 'BS-DEMO-%')->exists()) {
            $this->command?->warn('Data demo sudah ada. Tidak ada yang ditambahkan.');

            return;
        }

        $mechanics = Mechanic::with('user')->get()->values();
        $services = Service::active()->orderBy('id')->get()->values();
        $parts = SparePart::active()->whereIn('vehicle_type', ['motor', 'semua'])->orderBy('id')->get()->values();
        $categories = ServiceCategory::orderBy('id')->get()->values();

        if ($mechanics->isEmpty() || $services->isEmpty() || $categories->isEmpty()) {
            $this->command?->error('Mekanik, jasa, atau kategori belum tersedia. Jalankan php artisan db:seed terlebih dahulu.');

            return;
        }

        [$number, $phone] = DB::transaction(fn () => $this->seedOrders($mechanics, $services, $parts, $categories));

        $this->command?->info('Data demo dibuat (19 order). Contoh pelacakan pelanggan: '.$number.' dengan WhatsApp '.Phone::display($phone));
    }

    /** @return array{0: string, 1: string} nomor order dan WhatsApp contoh untuk uji pelacakan */
    private function seedOrders(Collection $mechanics, Collection $services, Collection $parts, Collection $categories): array
    {
        // 14 order lunas, tersebar sekitar 2 bulan terakhir
        for ($i = 0; $i < 14; $i++) {
            [$customer, $vehicle] = $this->customer();
            $start = now()->subDays(2 + $i * 4)->setTime(8 + ($i % 9), 15 * ($i % 4), 0);
            $mechanic = $mechanics[$i % $mechanics->count()];
            $service = $services[$i % $services->count()];
            $part = ($i % 2 === 0 && $parts->isNotEmpty()) ? $parts[$i % $parts->count()] : null;
            $qty = 1 + ($i % 2);
            $labor = 10000 * ($i % 3);
            $partsTotal = $part ? (float) $part->price * $qty : 0.0;
            $total = (float) $service->price + $partsTotal + $labor;
            $paidAt = $start->copy()->addMinutes(80);

            $order = $this->order([
                'customer_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'mechanic_id' => $mechanic->id,
                'service_category_id' => $service->service_category_id,
                'problem_description' => self::PROBLEMS[$i % count(self::PROBLEMS)],
                'status' => OrderStatus::PembayaranSelesai,
                'labor_cost' => $labor,
                'parts_total' => $partsTotal,
                'total_amount' => $total,
                'mechanic_notes' => 'Pekerjaan selesai (data demo).',
                'payment_status' => 'lunas',
                'accepted_at' => $start->copy()->addMinutes(2),
                'arrived_at' => $start->copy()->addMinutes(25),
                'started_at' => $start->copy()->addMinutes(30),
                'completed_at' => $start->copy()->addMinutes(75),
                'paid_at' => $paidAt,
            ], $start);

            OrderServiceItem::create([
                'order_id' => $order->id, 'service_id' => $service->id,
                'name' => $service->name, 'price' => $service->price, 'qty' => 1,
            ]);

            if ($part) {
                OrderPart::create([
                    'order_id' => $order->id, 'spare_part_id' => $part->id,
                    'name' => $part->name, 'price' => $part->price, 'qty' => $qty,
                ]);
            }

            $this->history($order, $start, [
                [OrderStatus::MenungguMekanik, 0], [OrderStatus::MekanikDitemukan, 2],
                [OrderStatus::MenujuLokasi, 5], [OrderStatus::MekanikTiba, 25],
                [OrderStatus::SedangDikerjakan, 30], [OrderStatus::PekerjaanSelesai, 75],
                [OrderStatus::PembayaranSelesai, 80],
            ]);

            $payment = Payment::create([
                'order_id' => $order->id,
                'method' => ['tunai', 'transfer', 'qris'][$i % 3],
                'amount' => $total,
                'status' => 'berhasil',
                'reference' => 'DEMO-SEED-'.sprintf('%03d', $i + 1),
                'is_demo' => true,
                'paid_at' => $paidAt,
            ]);

            Receipt::create([
                'order_id' => $order->id,
                'payment_id' => $payment->id,
                'receipt_number' => sprintf('RC-%d-%05d', $paidAt->year, $payment->id),
                'issued_at' => $paidAt,
            ]);

            if ($i % 5 !== 4) {
                Review::create([
                    'order_id' => $order->id,
                    'mechanic_id' => $mechanic->id,
                    'rating' => [5, 5, 4, 5, 3, 4][$i % 6],
                    'comment' => self::COMMENTS[$i % count(self::COMMENTS)],
                ]);
            }
        }

        $now = now();
        $firstWaiting = null;

        // 2 order menunggu mekanik
        foreach ([5, 12] as $minutes) {
            [$customer, $vehicle] = $this->customer();
            $at = $now->copy()->subMinutes($minutes);
            $order = $this->order([
                'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
                'service_category_id' => $categories[$this->seq % $categories->count()]->id,
                'problem_description' => self::PROBLEMS[$this->seq % count(self::PROBLEMS)],
                'status' => OrderStatus::MenungguMekanik,
            ], $at);
            $this->history($order, $at, [[OrderStatus::MenungguMekanik, 0]]);
            $firstWaiting ??= [$order->order_number, $customer->phone];
        }

        // 1 order baru diterima mekanik
        [$customer, $vehicle] = $this->customer();
        $at = $now->copy()->subMinutes(30);
        $order = $this->order([
            'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id, 'mechanic_id' => $mechanics[0]->id,
            'service_category_id' => $categories[0]->id,
            'problem_description' => self::PROBLEMS[0],
            'status' => OrderStatus::MekanikDitemukan,
            'accepted_at' => $at->copy()->addMinutes(3),
        ], $at);
        $this->history($order, $at, [[OrderStatus::MenungguMekanik, 0], [OrderStatus::MekanikDitemukan, 3]]);

        // 1 order selesai dikerjakan, menunggu pembayaran
        [$customer, $vehicle] = $this->customer();
        $at = $now->copy()->subMinutes(90);
        $service = $services[0];
        $total = (float) $service->price + 10000;
        $order = $this->order([
            'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
            'mechanic_id' => $mechanics[$mechanics->count() > 1 ? 1 : 0]->id,
            'service_category_id' => $service->service_category_id,
            'problem_description' => self::PROBLEMS[2],
            'status' => OrderStatus::PekerjaanSelesai,
            'labor_cost' => 10000, 'total_amount' => $total,
            'accepted_at' => $at->copy()->addMinutes(2),
            'arrived_at' => $at->copy()->addMinutes(25),
            'started_at' => $at->copy()->addMinutes(30),
            'completed_at' => $now->copy()->subMinutes(20),
        ], $at);
        OrderServiceItem::create([
            'order_id' => $order->id, 'service_id' => $service->id,
            'name' => $service->name, 'price' => $service->price, 'qty' => 1,
        ]);
        $this->history($order, $at, [
            [OrderStatus::MenungguMekanik, 0], [OrderStatus::MekanikDitemukan, 2], [OrderStatus::MenujuLokasi, 5],
            [OrderStatus::MekanikTiba, 25], [OrderStatus::SedangDikerjakan, 30], [OrderStatus::PekerjaanSelesai, 70],
        ]);

        // 1 order dibatalkan
        [$customer, $vehicle] = $this->customer();
        $at = $now->copy()->subDays(2);
        $order = $this->order([
            'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
            'service_category_id' => $categories[0]->id,
            'problem_description' => self::PROBLEMS[1],
            'status' => OrderStatus::Dibatalkan,
            'cancelled_at' => $at->copy()->addMinutes(10),
        ], $at);
        $this->history($order, $at, [[OrderStatus::MenungguMekanik, 0], [OrderStatus::Dibatalkan, 10]]);

        return $firstWaiting;
    }

    /** @return array{0: Customer, 1: Vehicle} */
    private function customer(): array
    {
        $n = ++$this->cust;

        $customer = Customer::create([
            'name' => self::NAMES[($n - 1) % count(self::NAMES)],
            'phone' => '62811'.str_pad((string) $n, 7, '0', STR_PAD_LEFT),
        ]);

        $vehicle = Vehicle::create([
            'customer_id' => $customer->id, 'type' => 'motor', 'brand' => 'Honda',
            'model' => 'Beat '.(2018 + $n % 6), 'plate_number' => 'BL '.(5000 + $n).' DM',
        ]);

        return [$customer, $vehicle];
    }

    /** @param array<string, mixed> $attrs */
    private function order(array $attrs, Carbon $createdAt): Order
    {
        $order = new Order(array_merge([
            'order_number' => sprintf('BS-DEMO-%03d', ++$this->seq),
            'address' => 'Banda Aceh (data demo)',
            'latitude' => 5.5483 + ((($this->seq % 5) - 2) * 0.004),
            'longitude' => 95.3238 + ((($this->seq % 4) - 2) * 0.004),
        ], $attrs));

        $order->created_at = $createdAt;
        $order->updated_at = $createdAt;
        $order->save();

        return $order;
    }

    /** @param array<int, array{0: OrderStatus, 1: int}> $steps status dan menit sejak awal */
    private function history(Order $order, Carbon $start, array $steps): void
    {
        foreach ($steps as [$status, $minutes]) {
            $at = $start->copy()->addMinutes($minutes);

            $h = new OrderStatusHistory(['order_id' => $order->id, 'status' => $status->value, 'note' => 'Data demo.']);
            $h->created_at = $at;
            $h->updated_at = $at;
            $h->save();
        }
    }
}