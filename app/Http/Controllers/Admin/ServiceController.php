<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequest;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'integer', 'exists:service_categories,id'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
        ]);

        $q = trim((string) ($f['q'] ?? ''));

        $stats = [
            'total' => Service::count(),
            'aktif' => Service::where('is_active', true)->count(),
            'nonaktif' => Service::where('is_active', false)->count(),
        ];

        $services = Service::query()
            ->with('category')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', '%'.$q.'%')
                ->orWhere('description', 'like', '%'.$q.'%')))
            ->when($f['kategori'] ?? null, fn ($query, $v) => $query->where('service_category_id', $v))
            ->when($f['status'] ?? null, fn ($query, $v) => $query->where('is_active', $v === 'aktif'))
            ->orderBy('service_category_id')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $categories = ServiceCategory::orderBy('name')->get(['id', 'name']);

        return view('admin.services.index', compact('services', 'categories', 'stats'));
    }

    public function create(): View
    {
        return view('admin.services.form', [
            'service' => null,
            'categories' => ServiceCategory::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        $service = Service::create(array_merge($request->validated(), ['is_active' => $request->boolean('is_active')]));

        return redirect()->route('admin.services.index')
            ->with('success', "Jasa {$service->name} berhasil ditambahkan.");
    }

    public function edit(Service $service): View
    {
        return view('admin.services.form', [
            'service' => $service,
            'categories' => ServiceCategory::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        $service->update(array_merge($request->validated(), ['is_active' => $request->boolean('is_active')]));

        return redirect()->route('admin.services.index')->with('success', 'Jasa berhasil diperbarui.');
    }

    public function toggle(Service $service): RedirectResponse
    {
        $service->update(['is_active' => ! $service->is_active]);

        return back()->with('success', $service->is_active ? 'Jasa diaktifkan.' : 'Jasa dinonaktifkan.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        // Baris tagihan lama menyimpan nama dan harga sendiri, jadi riwayat order tetap utuh.
        $name = $service->name;
        $service->delete();

        return redirect()->route('admin.services.index')->with('success', "Jasa {$name} dihapus.");
    }
}