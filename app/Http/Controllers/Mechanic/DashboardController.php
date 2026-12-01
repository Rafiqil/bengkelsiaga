<?php

namespace App\Http\Controllers\Mechanic;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Mechanic;
use App\Models\Order;
use App\Services\MechanicJobService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly MechanicJobService $jobs)
    {
    }

    private function mechanic(Request $request): Mechanic
    {
        $mechanic = $request->user()->mechanic;
        abort_if(! $mechanic, 403, 'Profil mekanik tidak ditemukan.');

        return $mechanic;
    }

    public function index(Request $request): View
    {
        $mechanic = $this->mechanic($request);
        $tab = in_array($request->query('tab'), ['masuk', 'aktif', 'riwayat'], true)
            ? $request->query('tab') : 'masuk';

        $mine = fn () => Order::where('mechanic_id', $mechanic->id);
        $paid = OrderStatus::PembayaranSelesai->value;
        $inProgress = MechanicJobService::values([
            OrderStatus::MekanikDitemukan, OrderStatus::MenujuLokasi, OrderStatus::MekanikTiba,
            OrderStatus::SedangDikerjakan, OrderStatus::PekerjaanSelesai,
        ]);

        $paidTotal = (float) $mine()->where('status', $paid)->sum('total_amount');

        $stats = [
            'komisi' => $paidTotal * ((float) $mechanic->commission_rate / 100),
            'selesai' => $mine()->where('status', $paid)->count(),
            'aktif' => $mine()->whereIn('status', $inProgress)->count(),
            'rating' => $mechanic->reviews()->avg('rating'),
        ];

        $poolCount = $this->jobs->poolFor($mechanic)->count();
        $pool = collect();
        $active = collect();
        $history = null;

        if ($tab === 'masuk') {
            $pool = $this->jobs->poolFor($mechanic)
                ->with(['vehicle', 'category', 'customer'])
                ->oldest()->limit(20)->get();
        } elseif ($tab === 'aktif') {
            $active = $mine()->with(['vehicle', 'customer'])
                ->whereIn('status', $inProgress)->latest('id')->get();
        } else {
            $history = $mine()->with('vehicle')->where('status', $paid)
                ->latest('id')->paginate(10)->withQueryString();
        }

        return view('mechanic.dashboard', compact(
            'mechanic', 'tab', 'stats', 'poolCount', 'pool', 'active', 'history'
        ));
    }

    public function poolCount(Request $request): JsonResponse
    {
        return response()->json([
            'count' => $this->jobs->poolFor($this->mechanic($request))->count(),
        ]);
    }

    public function toggleAvailability(Request $request): RedirectResponse
    {
        $mechanic = $this->mechanic($request);
        $mechanic->update(['is_available' => ! $mechanic->is_available]);

        return back()->with('success', $mechanic->is_available
            ? 'Status Anda sekarang Aktif dan dapat menerima order.'
            : 'Status Anda sekarang Tidak Aktif. Anda tidak akan menerima order baru.');
    }
}