<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\InventoryTransaction;
use App\Models\Mechanic;
use App\Models\Order;
use App\Models\OrderPart;
use App\Models\SparePart;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    private function staff(string $role): User
    {
        return User::create([
            'name' => ucfirst($role), 'username' => $role, 'email' => "$role@test.local",
            'password' => 'secret12345', 'role' => $role, 'is_active' => true,
        ]);
    }

    private function part(array $o = []): SparePart
    {
        $this->seq++;

        return SparePart::create(array_merge([
            'sku' => 'BUSI-'.$this->seq, 'name' => 'Busi '.$this->seq, 'vehicle_type' => 'semua',
            'price' => 25000, 'stock' => 10, 'min_stock' => 3, 'is_active' => true,
        ], $o));
    }

    private function payload(array $o = []): array
    {
        return array_merge([
            'sku' => 'oli-2l', 'name' => 'Oli 2L', 'vehicle_type' => 'semua',
            'price' => 120000, 'stock' => 8, 'min_stock' => 2, 'is_active' => 1,
        ], $o);
    }

    private function useInOrder(SparePart $part): void
    {
        $c = Customer::create(['name' => 'Rina', 'phone' => '6281234567890']);
        $v = Vehicle::create(['customer_id' => $c->id, 'type' => 'motor', 'brand' => 'Honda', 'model' => 'Beat', 'plate_number' => 'BL 1 AB']);
        $o = Order::create([
            'order_number' => 'BS-2026-001', 'customer_id' => $c->id, 'vehicle_id' => $v->id,
            'problem_description' => 'Mati total.', 'latitude' => 5.5, 'longitude' => 95.3,
            'status' => OrderStatus::SedangDikerjakan,
        ]);
        OrderPart::create(['order_id' => $o->id, 'spare_part_id' => $part->id, 'name' => $part->name, 'price' => 1000, 'qty' => 1]);
    }

    public function test_cashier_can_view_but_not_manage_master_data(): void
    {
        $part = $this->part(['name' => 'Kampas Rem']);
        $cashier = $this->staff('cashier');

        $this->actingAs($cashier)->get(route('admin.inventory.index'))->assertOk()->assertSee('Kampas Rem');
        $this->actingAs($cashier)->get(route('admin.inventory.create'))->assertForbidden();
        $this->actingAs($cashier)->post(route('admin.inventory.store'), $this->payload())->assertForbidden();
        $this->actingAs($cashier)->put(route('admin.inventory.update', $part), $this->payload())->assertForbidden();
        $this->actingAs($cashier)->delete(route('admin.inventory.destroy', $part))->assertForbidden();
        $this->assertDatabaseCount('spare_parts', 1);
    }

    public function test_mechanic_cannot_open_inventory(): void
    {
        $user = User::create([
            'name' => 'Budi', 'username' => 'budi', 'email' => 'budi@test.local',
            'password' => 'secret12345', 'role' => User::ROLE_MECHANIC, 'is_active' => true,
        ]);
        Mechanic::create(['user_id' => $user->id, 'phone' => '0812']);

        $this->actingAs($user)->get(route('admin.inventory.index'))->assertForbidden();
    }

    public function test_admin_creates_part_and_initial_stock_is_logged(): void
    {
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post(route('admin.inventory.store'), $this->payload())
            ->assertRedirect(route('admin.inventory.index'));

        $part = SparePart::where('sku', 'OLI-2L')->firstOrFail();
        $this->assertSame(8, $part->stock);
        $this->assertDatabaseHas('inventory_transactions', [
            'spare_part_id' => $part->id, 'type' => 'masuk', 'quantity' => 8, 'note' => 'Stok awal', 'user_id' => $admin->id,
        ]);
    }

    public function test_sku_must_be_unique(): void
    {
        $this->part(['sku' => 'OLI-2L']);

        $this->actingAs($this->staff('admin'))->post(route('admin.inventory.store'), $this->payload())
            ->assertSessionHasErrors('sku');
        $this->assertDatabaseCount('spare_parts', 1);
    }

    public function test_update_never_changes_stock(): void
    {
        $part = $this->part(['stock' => 10]);

        $this->actingAs($this->staff('admin'))->put(route('admin.inventory.update', $part), $this->payload([
            'sku' => $part->sku, 'price' => 30000, 'stock' => 999,
        ]))->assertRedirect(route('admin.inventory.index'));

        $part->refresh();
        $this->assertSame(10, $part->stock);
        $this->assertEquals(30000.0, (float) $part->price);
    }

    public function test_cashier_records_stock_in(): void
    {
        $part = $this->part(['stock' => 10]);
        $cashier = $this->staff('cashier');

        $this->actingAs($cashier)->post(route('admin.inventory.adjust', $part), ['type' => 'masuk', 'quantity' => 5])
            ->assertSessionHas('success');

        $this->assertSame(15, $part->fresh()->stock);
        $this->assertDatabaseHas('inventory_transactions', ['spare_part_id' => $part->id, 'type' => 'masuk', 'quantity' => 5, 'user_id' => $cashier->id]);
    }

    public function test_stock_out_cannot_exceed_stock(): void
    {
        $part = $this->part(['stock' => 10]);

        $this->actingAs($this->staff('admin'))
            ->post(route('admin.inventory.adjust', $part), ['type' => 'keluar', 'quantity' => 11, 'note' => 'Rusak'])
            ->assertSessionHas('error');

        $this->assertSame(10, $part->fresh()->stock);
        $this->assertSame(0, InventoryTransaction::count());
    }

    public function test_stock_out_and_correction_require_a_reason(): void
    {
        $part = $this->part(['stock' => 10]);
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post(route('admin.inventory.adjust', $part), ['type' => 'keluar', 'quantity' => 1])
            ->assertSessionHasErrors('note');
        $this->actingAs($admin)->post(route('admin.inventory.adjust', $part), ['type' => 'koreksi', 'quantity' => 5])
            ->assertSessionHasErrors('note');

        $this->assertSame(10, $part->fresh()->stock);
    }

    public function test_correction_logs_signed_delta(): void
    {
        $part = $this->part(['stock' => 10]);

        $this->actingAs($this->staff('admin'))
            ->post(route('admin.inventory.adjust', $part), ['type' => 'koreksi', 'quantity' => 7, 'note' => 'Stok opname'])
            ->assertSessionHas('success');

        $this->assertSame(7, $part->fresh()->stock);
        $this->assertDatabaseHas('inventory_transactions', ['spare_part_id' => $part->id, 'type' => 'koreksi', 'quantity' => -3]);
    }

    public function test_correction_to_same_stock_is_rejected(): void
    {
        $part = $this->part(['stock' => 10]);

        $this->actingAs($this->staff('admin'))
            ->post(route('admin.inventory.adjust', $part), ['type' => 'koreksi', 'quantity' => 10, 'note' => 'Cek'])
            ->assertSessionHas('error');
        $this->assertSame(0, InventoryTransaction::count());
    }

    public function test_low_stock_filter(): void
    {
        $this->part(['name' => 'Kampas Tipis', 'stock' => 2, 'min_stock' => 3]);
        $this->part(['name' => 'Oli Banyak', 'stock' => 50, 'min_stock' => 3]);

        $this->actingAs($this->staff('cashier'))->get(route('admin.inventory.index', ['stok' => 'menipis']))
            ->assertOk()->assertSee('Kampas Tipis')->assertDontSee('Oli Banyak');
    }

    public function test_part_used_in_orders_cannot_be_deleted(): void
    {
        $used = $this->part(['name' => 'Busi Terpakai']);
        $free = $this->part(['name' => 'Busi Bebas']);
        $this->useInOrder($used);
        $admin = $this->staff('admin');

        $this->actingAs($admin)->delete(route('admin.inventory.destroy', $used))->assertSessionHas('error');
        $this->assertDatabaseHas('spare_parts', ['id' => $used->id]);

        $this->actingAs($admin)->delete(route('admin.inventory.destroy', $free))
            ->assertRedirect(route('admin.inventory.index'));
        $this->assertDatabaseMissing('spare_parts', ['id' => $free->id]);
    }

    public function test_detail_page_shows_history_and_forms_render(): void
    {
        $part = $this->part();
        $admin = $this->staff('admin');
        $this->actingAs($admin)->post(route('admin.inventory.adjust', $part), ['type' => 'masuk', 'quantity' => 4, 'note' => 'Beli di toko']);

        $this->actingAs($admin)->get(route('admin.inventory.show', $part))
            ->assertOk()->assertSee('Beli di toko')->assertSee('Riwayat Mutasi');
        $this->actingAs($admin)->get(route('admin.inventory.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.inventory.edit', $part))->assertOk();
    }
}