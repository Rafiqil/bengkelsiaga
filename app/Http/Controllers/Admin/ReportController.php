<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderService as OrderServiceItem;
use App\Models\Payment;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const MONTH_NAMES = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    private const MONTH_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    /** @return array{0: int, 1: int, 2: Carbon, 3: Carbon} */
    private function period(Request $request): array
    {
        $f = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2020,2100'],
        ], [
            'bulan.between' => 'Bulan tidak valid.',
            'tahun.between' => 'Tahun tidak valid.',
            'bulan.integer' => 'Bulan tidak valid.',
            'tahun.integer' => 'Tahun tidak valid.',
        ]);

        $month = (int) ($f['bulan'] ?? now()->month);
        $year = (int) ($f['tahun'] ?? now()->year);
        $start = Carbon::create($year, $month, 1)->startOfMonth();

        return [$month, $year, $start, $start->copy()->endOfMonth()];
    }

    /** Ekspresi SQL bulan/hari yang jalan di MySQL (produksi) dan SQLite (tes). Kolom adalah konstanta. */
    private function datePart(string $column, string $part): string
    {
        $sqlite = DB::connection()->getDriverName() === 'sqlite';

        return match ($part) {
            'month' => $sqlite ? "CAST(strftime('%m', {$column}) AS INTEGER)" : "MONTH({$column})",
            'day' => $sqlite ? "CAST(strftime('%d', {$column}) AS INTEGER)" : "DAY({$column})",
        };
    }

    public function index(Request $request): View
    {
        [$month, $year, $start, $end] = $this->period($request);

        $paid = fn () => Payment::where('status', 'berhasil')->whereBetween('paid_at', [$start, $end]);

        $revenue = (float) $paid()->sum('amount');
        $count = $paid()->count();
        $demoRevenue = (float) $paid()->where('is_demo', true)->sum('amount');

        $finishedStatuses = [OrderStatus::PekerjaanSelesai->value, OrderStatus::PembayaranSelesai->value];
        $stats = [
            'revenue' => $revenue,
            'count' => $count,
            'average' => $count > 0 ? $revenue / $count : 0.0,
            'completed' => Order::whereIn('status', $finishedStatuses)->whereBetween('completed_at', [$start, $end])->count(),
            'cancelled' => Order::whereBetween('cancelled_at', [$start, $end])->count(),
            'demo' => $demoRevenue,
        ];

        // Pendapatan per bulan sepanjang tahun terpilih
        $monthExpr = $this->datePart('paid_at', 'month');
        $byMonth = Payment::where('status', 'berhasil')
            ->whereBetween('paid_at', [Carbon::create($year, 1, 1)->startOfYear(), Carbon::create($year, 12, 31)->endOfYear()])
            ->selectRaw("{$monthExpr} as m, SUM(amount) as total")
            ->groupBy('m')
            ->pluck('total', 'm');

        $monthly = [];
        for ($i = 1; $i <= 12; $i++) {
            $monthly[] = (float) ($byMonth[$i] ?? 0);
        }

        // Transaksi per hari pada bulan terpilih
        $dayExpr = $this->datePart('paid_at', 'day');
        $byDay = $paid()
            ->selectRaw("{$dayExpr} as d, COUNT(*) as trx, SUM(amount) as total")
            ->groupBy('d')
            ->get()
            ->keyBy('d');

        $days = range(1, $start->daysInMonth);
        $dayCount = [];
        $dayRevenue = [];
        foreach ($days as $d) {
            $row = $byDay->get($d);
            $dayCount[] = (int) ($row->trx ?? 0);
            $dayRevenue[] = (float) ($row->total ?? 0);
        }

        // Statistik kategori layanan (order lunas pada periode)
        $categoryNames = ServiceCategory::pluck('name', 'id');
        $categoryRows = Order::where('status', OrderStatus::PembayaranSelesai->value)
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw('service_category_id, COUNT(*) as jobs, SUM(total_amount) as total')
            ->groupBy('service_category_id')
            ->orderByDesc('jobs')
            ->get()
            ->map(fn ($r) => [
                'name' => $r->service_category_id ? ($categoryNames[$r->service_category_id] ?? 'Lainnya') : 'Tanpa Kategori',
                'jobs' => (int) $r->jobs,
                'total' => (float) $r->total,
            ]);

        $byMethod = $paid()
            ->selectRaw('method, COUNT(*) as trx, SUM(amount) as total')
            ->groupBy('method')
            ->get();

        $topServices = OrderServiceItem::query()
            ->join('orders', 'orders.id', '=', 'order_services.order_id')
            ->where('orders.status', OrderStatus::PembayaranSelesai->value)
            ->whereBetween('orders.paid_at', [$start, $end])
            ->selectRaw('order_services.name as name, SUM(order_services.qty) as qty, SUM(order_services.price * order_services.qty) as total')
            ->groupBy('order_services.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $transactions = $paid()
            ->with(['order.customer', 'order.mechanic.user', 'order.vehicle', 'order.category'])
            ->latest('paid_at')
            ->paginate(15)
            ->withQueryString();

        $chart = [
            'months' => [
                'labels' => self::MONTH_SHORT,
                'revenue' => $monthly,
                'selected' => $month - 1,
                'year' => $year,
            ],
            'days' => ['labels' => $days, 'count' => $dayCount, 'revenue' => $dayRevenue],
            'categories' => [
                'labels' => $categoryRows->pluck('name')->all(),
                'count' => $categoryRows->pluck('jobs')->all(),
            ],
        ];

        $years = range(max($year, now()->year), min($year, now()->year - 5));
        $monthNames = self::MONTH_NAMES;

        return view('admin.reports', compact(
            'month', 'year', 'years', 'monthNames', 'stats', 'chart', 'categoryRows',
            'byMethod', 'topServices', 'transactions'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        [$month, $year, $start, $end] = $this->period($request);

        $query = Payment::where('status', 'berhasil')
            ->whereBetween('paid_at', [$start, $end])
            ->with(['order.customer', 'order.mechanic.user', 'order.vehicle', 'order.category', 'order.receipt'])
            ->orderBy('paid_at')
            ->orderBy('id');

        $filename = sprintf('laporan-transaksi-%d-%02d.csv', $year, $month);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            $row = fn (array $r) => fputcsv($out, $r, ';', '"', '\\');

            $row([
                'Tanggal Bayar', 'No. Struk', 'No. Order', 'Pelanggan', 'Mekanik', 'Kendaraan',
                'Nomor Polisi', 'Kategori', 'Metode', 'Referensi', 'Nominal (Rp)', 'Mode DEMO',
            ]);

            foreach ($query->lazy(500) as $p) {
                $o = $p->order;
                $row([
                    $p->paid_at->format('Y-m-d H:i'),
                    $this->safe($o->receipt?->receipt_number),
                    $this->safe($o->order_number),
                    $this->safe($o->customer->name),
                    $this->safe($o->mechanic?->user->name),
                    $this->safe($o->vehicle->label()),
                    $this->safe($o->vehicle->plate_number),
                    $this->safe($o->category?->name),
                    $p->methodLabel(),
                    $this->safe($p->reference),
                    (int) $p->amount,
                    $p->is_demo ? 'Ya' : 'Tidak',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Cegah CSV/formula injection: sel teks yang diawali karakter rumus diberi apostrof. */
    private function safe(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}