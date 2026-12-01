<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\InventoryTransaction;
use App\Models\Mechanic;
use App\Models\MechanicLocation;
use App\Models\Order;
use App\Models\OrderPhoto;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SparePart;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MechanicJobTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    /** @return array{0: User, 1: Mechanic} */
    private function mechanicUser(string $name = 'budi', bool $available = true): array
    {
        $user = User::create([
            'name' => ucfirst($name), 'username' => $name, 'email' => "$name@test.local",
            'password' => 'secret12345', 'role' => User::ROLE_MECHANIC, 'is_active' => true,
        ]);
        $mech = Mechanic::create([
            'user_id' => $user->id, 'phone' => '081211110001', 'is_available' => $available,
        ]);

        return [$user, $mech];
    }

    private function makeOrder(array $override = []): Order
    {
        $this->seq++;
        $cat = ServiceCategory::firstOrCreate(['slug' => 'mesin'], ['name' => 'Mesin']);
        $customer = Customer::create(['name' => 'Rina', 'phone' => '6281234567890']);
        $vehicle = Vehicle::create([
            'customer_id' => $customer->id, 'type' => 'motor', 'brand' => 'Honda',
            'model' => 'Beat', 'plate_number' => 'BL '.(1000 + $this->seq).' AB',
        ]);

        return Order::create(array_merge([
            'order_number' => 'BS-2026-'.str_pad((string) $this->seq, 3, '0', STR_PAD_LEFT),
            'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
            'service_category_id' => $cat->id,
            'problem_description' => 'Motor mati total di pinggir jalan.',
            'latitude' => 5.5483, 'longitude' => 95.3238, 'address' => 'Banda Aceh',
            'status' => OrderStatus::MenungguMekanik,
        ], $override));
    }

    /** @return array{0: Service, 1: SparePart} */
    private function catalog(): array
    {
        $cat = ServiceCategory::firstOrCreate(['slug' => 'mesin'], ['name' => 'Mesin']);

        $service = Service::create([
            'service_category_id' => $cat->id, 'name' => 'Panggilan Darurat', 'price' => 75000, 'is_active' => true,
        ]);
        $part = SparePart::create([
            'sku' => 'BUSI-1', 'name' => 'Busi', 'vehicle_type' => 'semua',
            'price' => 25000, 'stock' => 5, 'min_stock' => 1, 'is_active' => true,
        ]);

        return [$service, $part];
    }

    public function test_pool_order_is_visible_on_dashboard(): void
    {
        [$user] = $this->mechanicUser();
        $order = $this->makeOrder();

        $this->actingAs($user)->get(route('mechanic.dashboard'))
            ->assertOk()->assertSee($order->order_number);
    }

    public function test_mechanic_can_accept_order(): void
    {
        [$user, $mech] = $this->mechanicUser();
        $order = $this->makeOrder();

        $this->actingAs($user)->post(route('mechanic.jobs.accept', $order))
            ->assertRedirect(route('mechanic.jobs.show', $order));

        $order->refresh();
        $this->assertSame($mech->id, $order->mechanic_id);
        $this->assertSame(OrderStatus::MekanikDitemukan, $order->status);
        $this->assertNotNull($order->accepted_at);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'status' => 'mekanik_ditemukan']);
    }

    public function test_order_cannot_be_taken_twice(): void
    {
        [$userA, $mechA] = $this->mechanicUser('budi');
        [$userB] = $this->mechanicUser('hendra');
        $order = $this->makeOrder();

        $this->actingAs($userA)->post(route('mechanic.jobs.accept', $order));
        $this->actingAs($userB)->post(route('mechanic.jobs.accept', $order))->assertSessionHas('error');

        $this->assertSame($mechA->id, $order->fresh()->mechanic_id);
    }

    public function test_unavailable_mechanic_cannot_accept(): void
    {
        [$user] = $this->mechanicUser('budi', available: false);
        $order = $this->makeOrder();

        $this->actingAs($user)->post(route('mechanic.jobs.accept', $order))->assertSessionHas('error');
        $this->assertNull($order->fresh()->mechanic_id);
    }

    public function test_reject_hides_order_only_for_that_mechanic(): void
    {
        [$userA] = $this->mechanicUser('budi');
        [$userB] = $this->mechanicUser('hendra');
        $order = $this->makeOrder();

        $this->actingAs($userA)->post(route('mechanic.jobs.reject', $order))->assertSessionHas('success');

        $this->actingAs($userA)->get(route('mechanic.dashboard'))->assertDontSee($order->order_number);
        $this->actingAs($userB)->get(route('mechanic.dashboard'))->assertSee($order->order_number);
        $this->actingAs($userA)->get(route('mechanic.jobs.show', $order))->assertForbidden();
    }

    public function test_mechanic_cannot_open_or_change_another_mechanics_job(): void
    {
        [, $mechA] = $this->mechanicUser('budi');
        [$userB] = $this->mechanicUser('hendra');
        $order = $this->makeOrder(['mechanic_id' => $mechA->id, 'status' => OrderStatus::MekanikDitemukan]);

        $this->actingAs($userB)->get(route('mechanic.jobs.show', $order))->assertForbidden();
        $this->actingAs($userB)->post(route('mechanic.jobs.status', [$order, 'berangkat']))->assertForbidden();
        $this->assertSame(OrderStatus::MekanikDitemukan, $order->fresh()->status);
    }

    public function test_job_page_renders_for_every_status(): void
    {
        [$user, $mech] = $this->mechanicUser();

        foreach ([
            OrderStatus::MekanikDitemukan, OrderStatus::MenujuLokasi, OrderStatus::MekanikTiba,
            OrderStatus::SedangDikerjakan, OrderStatus::PekerjaanSelesai,
        ] as $status) {
            $order = $this->makeOrder(['status' => $status, 'mechanic_id' => $mech->id]);
            $this->actingAs($user)->get(route('mechanic.jobs.show', $order))
                ->assertOk()->assertSee($order->order_number);
        }

        $pool = $this->makeOrder();
        $this->actingAs($user)->get(route('mechanic.jobs.show', $pool))->assertOk()->assertSee('Terima Pekerjaan');
    }

    public function test_status_flow_in_order(): void
    {
        [$user, $mech] = $this->mechanicUser();
        $order = $this->makeOrder(['mechanic_id' => $mech->id, 'status' => OrderStatus::MekanikDitemukan]);

        $this->actingAs($user);
        $this->post(route('mechanic.jobs.status', [$order, 'berangkat']))->assertSessionHas('success');
        $this->assertSame(OrderStatus::MenujuLokasi, $order->fresh()->status);

        $this->post(route('mechanic.jobs.status', [$order, 'tiba']))->assertSessionHas('success');
        $this->assertSame(OrderStatus::MekanikTiba, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->arrived_at);

        $this->post(route('mechanic.jobs.status', [$order, 'mulai']))->assertSessionHas('success');
        $this->assertSame(OrderStatus::SedangDikerjakan, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->started_at);
    }

    public function test_status_steps_cannot_be_skipped(): void
    {
        [$user, $mech] = $this->mechanicUser();
        $order = $this->makeOrder(['mechanic_id' => $mech->id, 'status' => OrderStatus::MekanikDitemukan]);

        $this->actingAs($user)->post(route('mechanic.jobs.status', [$order, 'mulai']))->assertSessionHas('error');
        $this->assertSame(OrderStatus::MekanikDitemukan, $order->fresh()->status);
    }

    public function test_release_returns_order_to_pool_and_blocks_same_mechanic(): void
    {
        [$user, $mech] = $this->mechanicUser();
        $order = $this->makeOrder(['mechanic_id' => $mech->id, 'status' => OrderStatus::MenujuLokasi]);

        $this->actingAs($user)->post(route('mechanic.jobs.release', $order))->assertSessionHas('success');

        $order->refresh();
        $this->assertNull($order->mechanic_id);
        $this->assertSame(OrderStatus::MenungguMekanik, $order->status);
        $this->actingAs($user)->post(route('mechanic.jobs.accept', $order))->assertSessionHas('error');
    }

    public function test_bill_totals_are_calculated_on_server(): void
    {
        [$user, $mech] = $this->mechanicUser();
        [$service, $part] = $this->catalog();
        $order = $this->makeOrder(['mechanic_id' => $mech->id, 'status' => OrderStatus::SedangDikerjakan]);

        $this->actingAs($user)->put(route('mechanic.jobs.bill', $order), [
            'services' => [$service->id => 1],
            'parts' => [$part->id => 2],
            'labor_cost' => 10000,
            'additional_cost' => 5000,
            'additional_cost_note' => 'Transport',
            'mechanic_notes' => 'Busi diganti.',
        ])->assertSessionHas('success');

        $order->refresh();
        $this->assertEquals(140000.0, (float) $order->total_amount); // 75.000 + 2x25.000 + 10.000 + 5.000
        $this->assertEquals(50000.0, (float) $order->parts_total);
        $this->assertDatabaseCount('order_services', 1);
        $this->assertDatabaseCount('order_parts', 1);
    }

    public function test_bill_rejects_quantity_above_stock(): void
    {
        [$user, $mech] = $this->mechanicUser();
        [, $part] = $this->catalog();
        $order = $this->makeOrder(['mechanic_id' => $mech->id, 'status' => OrderStatus::SedangDikerjakan]);

        $this->actingAs($user)->put(route('mechanic.jobs.bill', $order), [
            'parts' => [$part->id => 9],
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('order_parts', 0);
        $this->assertSame(5, $part->fresh()->stock);
    }

    public function test_complete_deducts_stock_once_and_logs_movement(): void
    {
        [$user, $mech] = $this->mechanicUser();
        [$service, $part] = $this->catalog();
        $order = $this->makeOrder(['mechanic_id' => $mech->id, 'status' => OrderStatus::SedangDikerjakan]);

        $this->actingAs($user);
        $this->put(route('mechanic.jobs.bill', $order), [
            'services' => [$service->id => 1], 'parts' => [$part->id => 2],
        ])->assertSessionHas('success');

        $this->post(route('mechanic.jobs.complete', $order))->assertSessionHas('success');
        $this->assertSame(OrderStatus::PekerjaanSelesai, $order->fresh()->status);
        $this->assertSame(3, $part->fresh()->stock);
        $this->assertSame(1, InventoryTransaction::where('type', 'keluar')->count());

        // Permintaan kedua (klik ganda) ditolak dan stok tidak berkurang lagi.
        $this->post(route('mechanic.jobs.complete', $order))->assertSessionHas('error');
        $this->assertSame(3, $part->fresh()->stock);
        $this->assertSame(1, InventoryTransaction::count());
    }

    public function test_complete_requires_a_saved_bill(): void
    {
        [$user, $mech] = $this->mechanicUser();
        $order = $this->makeOrder(['mechanic_id' => $mech->id, 'status' => OrderStatus::SedangDikerjakan]);

        $this->actingAs($user)->post(route('mechanic.jobs.complete', $order))->assertSessionHas('error');
        $this->assertSame(OrderStatus::SedangDikerjakan, $order->fresh()->status);
    }

    public function test_location_is_stored_only_during_transit(): void
    {
        [$user, $mech] = $this->mechanicUser();

        // Tanpa order aktif: tidak disimpan.
        $this->actingAs($user)->postJson(route('mechanic.location'), ['latitude' => 5.55, 'longitude' => 95.32])
            ->assertOk()->assertJson(['shared' => false]);
        $this->assertNull($mech->fresh()->last_latitude);

        $this->makeOrder(['mechanic_id' => $mech->id, 'status' => OrderStatus::MenujuLokasi]);

        $this->actingAs($user)->postJson(route('mechanic.location'), ['latitude' => 5.55, 'longitude' => 95.32, 'accuracy' => 12])
            ->assertOk()->assertJson(['shared' => true]);

        $this->assertEqualsWithDelta(5.55, $mech->fresh()->last_latitude, 0.00001);
        $this->assertSame(1, MechanicLocation::count());
    }

    public function test_location_rejects_invalid_coordinates(): void
    {
        [$user] = $this->mechanicUser();

        $this->actingAs($user)->postJson(route('mechanic.location'), ['latitude' => 999, 'longitude' => 95])
            ->assertStatus(422);
    }

    public function test_photo_upload_and_validation(): void
    {
        Storage::fake('public');
        [$user, $mech] = $this->mechanicUser();
        $order = $this->makeOrder(['mechanic_id' => $mech->id, 'status' => OrderStatus::SedangDikerjakan]);

        $this->actingAs($user)->post(route('mechanic.jobs.photos.store', $order), [
            'photo' => UploadedFile::fake()->image('kerja.jpg', 600, 400),
        ])->assertSessionHas('success');

        $this->assertDatabaseCount('order_photos', 1);
        Storage::disk('public')->assertExists(OrderPhoto::first()->path);

        $this->post(route('mechanic.jobs.photos.store', $order), [
            'photo' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('photo');
        $this->assertDatabaseCount('order_photos', 1);
    }
}