<?php

namespace App\Http\Controllers\Mechanic;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateBillRequest;
use App\Models\Mechanic;
use App\Models\Order;
use App\Models\OrderPhoto;
use App\Models\Service;
use App\Models\SparePart;
use App\Services\MechanicJobService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class JobController extends Controller
{
    private const MAX_PHOTOS = 6;

    public function __construct(private readonly MechanicJobService $jobs)
    {
    }

    private function mechanic(Request $request): Mechanic
    {
        $mechanic = $request->user()->mechanic;
        abort_if(! $mechanic, 403, 'Profil mekanik tidak ditemukan.');

        return $mechanic;
    }

    private function ownOrder(Request $request, Order $order): Mechanic
    {
        $mechanic = $this->mechanic($request);
        abort_unless($order->mechanic_id === $mechanic->id, 403, 'Pesanan ini bukan tugas Anda.');

        return $mechanic;
    }

    private function photoWindowOpen(Order $order): bool
    {
        return in_array($order->status, [OrderStatus::MekanikTiba, OrderStatus::SedangDikerjakan], true);
    }

    public function show(Request $request, Order $order): View
    {
        $mechanic = $this->mechanic($request);
        $mine = $order->mechanic_id === $mechanic->id;

        // Mekanik hanya boleh melihat order miliknya atau order yang masih di pool dan belum ditolaknya.
        abort_unless($mine || $this->jobs->isInPool($order, $mechanic), 403, 'Anda tidak memiliki akses ke order ini.');

        $order->load(['customer', 'vehicle', 'category', 'histories', 'services', 'parts', 'photos']);

        $existingServices = $order->services->pluck('qty', 'service_id')->all();
        $existingParts = $order->parts->pluck('qty', 'spare_part_id')->all();
        $editable = $mine && in_array($order->status, [OrderStatus::MekanikTiba, OrderStatus::SedangDikerjakan], true);

        $services = collect();
        $parts = collect();
        if ($editable) {
            $services = Service::active()->orderBy('name')->get();

            $usedIds = $order->parts->pluck('spare_part_id')->filter()->all();
            $parts = SparePart::active()
                ->whereIn('vehicle_type', [$order->vehicle->type, 'semua'])
                ->where(fn ($q) => $q->where('stock', '>', 0)->orWhereIn('id', $usedIds))
                ->orderBy('name')->get();
        }

        return view('mechanic.job', compact(
            'order', 'mine', 'editable', 'services', 'parts', 'existingServices', 'existingParts'
        ));
    }

    public function accept(Request $request, Order $order): RedirectResponse
    {
        $mechanic = $this->mechanic($request);

        try {
            $this->jobs->accept($order, $mechanic, $request->user());
        } catch (DomainException $e) {
            return redirect()->route('mechanic.dashboard')->with('error', $e->getMessage());
        }

        return redirect()->route('mechanic.jobs.show', $order)
            ->with('success', 'Order diterima. Hubungi pelanggan lalu berangkat ke lokasi.');
    }

    public function reject(Request $request, Order $order): RedirectResponse
    {
        $mechanic = $this->mechanic($request);

        try {
            $this->jobs->reject($order, $mechanic);
        } catch (DomainException $e) {
            return redirect()->route('mechanic.dashboard')->with('error', $e->getMessage());
        }

        return redirect()->route('mechanic.dashboard')
            ->with('success', 'Order disembunyikan dari daftar Anda.');
    }

    public function release(Request $request, Order $order): RedirectResponse
    {
        $mechanic = $this->ownOrder($request, $order);

        try {
            $this->jobs->release($order, $mechanic, $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('mechanic.dashboard')
            ->with('success', 'Tugas dilepas. Order kembali ke daftar mekanik.');
    }

    public function transition(Request $request, Order $order, string $action): RedirectResponse
    {
        $mechanic = $this->ownOrder($request, $order);

        try {
            $this->jobs->transition($order, $mechanic, $request->user(), $action);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $messages = [
            'berangkat' => 'Status diperbarui: menuju lokasi. Bagikan lokasi agar pelanggan dapat melacak Anda.',
            'tiba' => 'Status diperbarui: Anda sudah tiba. Isi tagihan setelah memeriksa kendaraan.',
            'mulai' => 'Pengerjaan dimulai.',
        ];

        return back()->with('success', $messages[$action]);
    }

    public function bill(UpdateBillRequest $request, Order $order): RedirectResponse
    {
        $mechanic = $this->ownOrder($request, $order);

        try {
            $this->jobs->saveBill($order, $mechanic, $request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Tagihan berhasil disimpan.');
    }

    public function complete(Request $request, Order $order): RedirectResponse
    {
        $mechanic = $this->ownOrder($request, $order);

        try {
            $this->jobs->complete($order, $mechanic, $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pekerjaan selesai. Tagihan dikirim ke pelanggan.');
    }

    public function storePhoto(Request $request, Order $order): RedirectResponse
    {
        $this->ownOrder($request, $order);

        if (! $this->photoWindowOpen($order)) {
            return back()->with('error', 'Foto hanya dapat diunggah saat Anda berada di lokasi dan pekerjaan belum selesai.');
        }

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'photo.required' => 'Pilih foto terlebih dahulu.',
            'photo.image' => 'Berkas harus berupa gambar.',
            'photo.mimes' => 'Format foto harus jpg, png, atau webp.',
            'photo.max' => 'Ukuran foto maksimal 4 MB.',
            'photo.uploaded' => 'Foto gagal diunggah. Periksa ukuran berkas (maksimal 4 MB).',
        ]);

        if ($order->photos()->count() >= self::MAX_PHOTOS) {
            return back()->with('error', 'Maksimal '.self::MAX_PHOTOS.' foto per order.');
        }

        $path = $request->file('photo')->store("order-photos/{$order->id}", 'public');

        OrderPhoto::create([
            'order_id' => $order->id,
            'path' => $path,
            'uploaded_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Foto berhasil diunggah.');
    }

    public function destroyPhoto(Request $request, OrderPhoto $photo): RedirectResponse
    {
        $order = $photo->order;
        $this->ownOrder($request, $order);

        if (! $this->photoWindowOpen($order)) {
            return back()->with('error', 'Foto tidak dapat dihapus setelah pekerjaan selesai.');
        }

        Storage::disk('public')->delete($photo->path);
        $photo->delete();

        return back()->with('success', 'Foto dihapus.');
    }

    /** Menerima lokasi GPS dari browser mekanik. */
    public function location(Request $request): JsonResponse
    {
        $mechanic = $this->mechanic($request);

        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
        ]);

        $shared = $this->jobs->updateLocation($mechanic, (float) $data['latitude'], (float) $data['longitude']);

        return response()->json(['shared' => $shared]);
    }
}