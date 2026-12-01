<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\MechanicRequest;
use App\Models\Mechanic;
use App\Models\User;
use App\Services\MechanicJobService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MechanicController extends Controller
{
    public function __construct(private readonly MechanicJobService $jobs)
    {
    }

    public function index(Request $request): View
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
        ]);

        $q = trim((string) ($f['q'] ?? ''));

        $mechanics = Mechanic::query()
            ->with('user')
            ->withAvg('reviews', 'rating')
            ->withCount([
                'reviews',
                'orders as completed_orders_count' => fn ($o) => $o->where('status', OrderStatus::PembayaranSelesai->value),
            ])
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(function ($w) use ($like) {
                    $w->where('phone', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u->where(fn ($x) => $x
                            ->where('name', 'like', $like)
                            ->orWhere('email', 'like', $like)
                            ->orWhere('username', 'like', $like)));
                });
            })
            ->when($f['status'] ?? null, fn ($query, $v) => $query->whereHas(
                'user', fn ($u) => $u->where('is_active', $v === 'aktif')
            ))
            ->orderBy(User::select('name')->whereColumn('users.id', 'mechanics.user_id'))
            ->paginate(12)
            ->withQueryString();

        return view('admin.mechanics.index', compact('mechanics'));
    }

    public function create(): View
    {
        return view('admin.mechanics.form', ['mechanic' => null]);
    }

    public function store(MechanicRequest $request): RedirectResponse
    {
        $d = $request->validated();

        DB::transaction(function () use ($d, $request) {
            $user = User::create([
                'name' => $d['name'],
                'username' => $d['username'],
                'email' => $d['email'],
                'password' => $d['password'],
                'role' => User::ROLE_MECHANIC,
                'is_active' => $request->boolean('is_active', true),
            ]);

            Mechanic::create([
                'user_id' => $user->id,
                'phone' => Phone::display($d['phone']),
                'address' => $d['address'] ?? null,
                'specialization' => $d['specialization'] ?? null,
                'commission_rate' => $d['commission_rate'],
                'is_available' => $request->boolean('is_available', true),
            ]);
        });

        return redirect()->route('admin.mechanics.index')
            ->with('success', 'Akun mekanik '.$d['name'].' berhasil dibuat.');
    }

    public function show(Mechanic $mechanic): View
    {
        $mechanic->load('user');
        $paid = OrderStatus::PembayaranSelesai->value;
        $revenue = (float) $mechanic->orders()->where('status', $paid)->sum('total_amount');

        $stats = [
            'selesai' => $mechanic->orders()->where('status', $paid)->count(),
            'aktif' => $this->jobs->ongoingCount($mechanic),
            'revenue' => $revenue,
            'komisi' => $revenue * (float) $mechanic->commission_rate / 100,
            'rating' => $mechanic->reviews()->avg('rating'),
            'ulasan' => $mechanic->reviews()->count(),
        ];

        $reviews = $mechanic->reviews()->with('order')->latest('id')->limit(10)->get();
        $orders = $mechanic->orders()->with(['vehicle', 'customer'])->latest('id')->paginate(10);

        return view('admin.mechanics.show', compact('mechanic', 'stats', 'reviews', 'orders'));
    }

    public function edit(Mechanic $mechanic): View
    {
        $mechanic->load('user');

        return view('admin.mechanics.form', compact('mechanic'));
    }

    public function update(MechanicRequest $request, Mechanic $mechanic): RedirectResponse
    {
        $user = $mechanic->user;
        $d = $request->validated();
        $active = $request->boolean('is_active', $user->is_active);

        if (! $active && $user->is_active && $this->jobs->ongoingCount($mechanic) > 0) {
            return back()->withInput()
                ->with('error', 'Mekanik masih memiliki pekerjaan berjalan, sehingga belum dapat dinonaktifkan.');
        }

        DB::transaction(function () use ($user, $mechanic, $d, $request, $active) {
            $attrs = [
                'name' => $d['name'],
                'username' => $d['username'],
                'email' => $d['email'],
                'is_active' => $active,
            ];
            if (! empty($d['password'])) {
                $attrs['password'] = $d['password'];
            }
            $user->update($attrs);

            $mechanic->update([
                'phone' => Phone::display($d['phone']),
                'address' => $d['address'] ?? null,
                'specialization' => $d['specialization'] ?? null,
                'commission_rate' => $d['commission_rate'],
                'is_available' => $active ? $request->boolean('is_available', $mechanic->is_available) : false,
            ]);
        });

        return redirect()->route('admin.mechanics.index')
            ->with('success', 'Data mekanik berhasil diperbarui.');
    }

    public function toggle(Mechanic $mechanic): RedirectResponse
    {
        $user = $mechanic->user;

        if ($user->is_active && $this->jobs->ongoingCount($mechanic) > 0) {
            return back()->with('error', 'Mekanik masih memiliki pekerjaan berjalan, sehingga belum dapat dinonaktifkan.');
        }

        $user->update(['is_active' => ! $user->is_active]);
        if (! $user->is_active) {
            $mechanic->update(['is_available' => false]);
        }

        return back()->with('success', $user->is_active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }

    public function destroy(Mechanic $mechanic): RedirectResponse
    {
        if ($mechanic->orders()->exists()) {
            return back()->with('error', 'Mekanik memiliki riwayat order dan tidak dapat dihapus. Nonaktifkan akunnya saja.');
        }

        $name = $mechanic->user->name;
        DB::transaction(fn () => $mechanic->user->delete()); // mekanik ikut terhapus (cascade)

        return redirect()->route('admin.mechanics.index')->with('success', "Akun {$name} dihapus.");
    }
}