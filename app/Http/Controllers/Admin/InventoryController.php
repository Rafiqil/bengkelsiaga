<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SparePartRequest;
use App\Models\SparePart;
use App\Services\InventoryService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(private readonly InventoryService $inventory)
    {
    }

    public function index(Request $request): View
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', 'in:motor,mobil,semua'],
            'stok' => ['nullable', 'in:menipis,habis'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
        ]);

        $q = trim((string) ($f['q'] ?? ''));

        $stats = [
            'items' => SparePart::count(),
            'menipis' => SparePart::lowStock()->where('stock', '>', 0)->count(),
            'habis' => SparePart::where('stock', 0)->count(),
            'nilai' => (float) SparePart::selectRaw('COALESCE(SUM(price * stock), 0) as v')->value('v'),
        ];

        $parts = SparePart::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', '%'.$q.'%')
                ->orWhere('sku', 'like', '%'.$q.'%')))
            ->when($f['jenis'] ?? null, fn ($query, $v) => $query->where('vehicle_type', $v))
            ->when(($f['stok'] ?? null) === 'menipis', fn ($query) => $query->lowStock()->where('stock', '>', 0))
            ->when(($f['stok'] ?? null) === 'habis', fn ($query) => $query->where('stock', 0))
            ->when($f['status'] ?? null, fn ($query, $v) => $query->where('is_active', $v === 'aktif'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.inventory.index', compact('parts', 'stats'));
    }

    public function show(SparePart $part): View
    {
        $transactions = $part->transactions()
            ->with(['user', 'order'])
            ->latest('id')
            ->paginate(15);

        return view('admin.inventory.show', compact('part', 'transactions'));
    }

    public function adjust(Request $request, SparePart $part): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:masuk,keluar,koreksi'],
            'quantity' => ['required', 'integer', 'between:0,'.InventoryService::MAX_STOCK],
            'note' => ['nullable', 'required_if:type,keluar,koreksi', 'string', 'max:150'],
        ], [
            'type.required' => 'Pilih jenis mutasi.',
            'type.in' => 'Jenis mutasi tidak valid.',
            'quantity.required' => 'Jumlah wajib diisi.',
            'quantity.integer' => 'Jumlah harus berupa bilangan bulat.',
            'quantity.between' => 'Jumlah tidak valid.',
            'note.required_if' => 'Alasan wajib diisi untuk stok keluar dan koreksi.',
            'note.max' => 'Catatan maksimal :max karakter.',
        ]);

        try {
            $updated = $this->inventory->adjust($part, $data['type'], (int) $data['quantity'], $data['note'] ?? null, $request->user());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', "Stok {$updated->name} sekarang {$updated->stock}.");
    }

    public function create(): View
    {
        return view('admin.inventory.form', ['part' => null]);
    }

    public function store(SparePartRequest $request): RedirectResponse
    {
        $part = $this->inventory->create(
            array_merge($request->validated(), ['is_active' => $request->boolean('is_active')]),
            $request->user()
        );

        return redirect()->route('admin.inventory.index')
            ->with('success', "Suku cadang {$part->name} berhasil ditambahkan.");
    }

    public function edit(SparePart $part): View
    {
        return view('admin.inventory.form', compact('part'));
    }

    public function update(SparePartRequest $request, SparePart $part): RedirectResponse
    {
        $d = $request->validated();

        $part->update([
            'sku' => $d['sku'],
            'name' => $d['name'],
            'vehicle_type' => $d['vehicle_type'],
            'price' => $d['price'],
            'min_stock' => $d['min_stock'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.inventory.index')->with('success', 'Suku cadang berhasil diperbarui.');
    }

    public function destroy(SparePart $part): RedirectResponse
    {
        try {
            $this->inventory->delete($part);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.inventory.index')->with('success', 'Suku cadang dihapus.');
    }
}