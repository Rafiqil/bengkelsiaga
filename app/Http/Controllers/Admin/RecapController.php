<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Mechanic;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class RecapController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2020,2100'],
            'q' => ['nullable', 'string', 'max:100'],
            'mekanik' => ['nullable', 'integer'],
        ]);

        $month = (int) ($f['bulan'] ?? now()->month);
        $year = (int) ($f['tahun'] ?? now()->year);
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $paid = OrderStatus::PembayaranSelesai->value;
        $q = trim((string) ($f['q'] ?? ''));

        $agg = Order::query()
            ->where('status', $paid)
            ->whereNotNull('mechanic_id')
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw('mechanic_id, COUNT(*) as jobs, SUM(total_amount) as revenue')
            ->groupBy('mechanic_id')
            ->get()
            ->keyBy('mechanic_id');

        $mechanics = Mechanic::with('user')
            ->when($q !== '', fn ($query) => $query->whereHas(
                'user', fn ($u) => $u->where('name', 'like', '%'.$q.'%')
            ))
            ->get()
            ->sortBy(fn ($m) => $m->user->name)
            ->values();

        $rows = $mechanics->map(function (Mechanic $m) use ($agg) {
            $a = $agg->get($m->id);
            $revenue = (float) ($a->revenue ?? 0);
            $rate = (float) $m->commission_rate;

            return [
                'mechanic' => $m,
                'jobs' => (int) ($a->jobs ?? 0),
                'revenue' => $revenue,
                'rate' => $rate,
                'commission' => $revenue * $rate / 100,
            ];
        });

        $totals = [
            'jobs' => $rows->sum('jobs'),
            'revenue' => $rows->sum('revenue'),
            'commission' => $rows->sum('commission'),
        ];

        $selected = null;
        $detail = null;
        if (! empty($f['mekanik'])) {
            $selected = Mechanic::with('user')->find($f['mekanik']);
            if ($selected) {
                $detail = Order::with(['vehicle', 'payment'])
                    ->where('mechanic_id', $selected->id)
                    ->where('status', $paid)
                    ->whereBetween('paid_at', [$start, $end])
                    ->latest('paid_at')
                    ->paginate(15)
                    ->withQueryString();
            }
        }

        $years = range(max($year, now()->year), min($year, now()->year - 5));

        return view('admin.recap', compact('rows', 'totals', 'month', 'year', 'years', 'q', 'selected', 'detail'));
    }
}