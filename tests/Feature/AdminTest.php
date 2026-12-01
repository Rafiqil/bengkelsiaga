<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Mechanic;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Review;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTest extends TestCase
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

    /** @return array{0: User, 1: Mechanic} */
    private function mechanicUser(string $name = 'budi', bool $available = true): array
    {
        $user = User::create([
            'name' => ucfirst($name), 'username' => $name, 'email' => "$name@test.local",
            'password' => 'secret12345', 'role' => User::ROLE_MECHANIC, 'is_active' => true,
        ]);
        $mech = Mechanic::create(['user_id' => $user->id, 'phone' => '081211110001', 'is_available' => $available]);

        return [$user, $mech];
    }

    private function makeOrder(
        OrderStatus $status = OrderStatus::MenungguMekanik,
        ?Mechanic $mech = null,
        array $override = [],
        string $customerName = 'Rina',
    ): Order {
        $this->seq++;
        $customer = Customer::create(['name' => $customerName, 'phone' => '62812345678'.str_pad((string) $this->seq, 2, '0', STR_PAD_LEFT)]);
        $vehicle = Vehicle::create([
            'customer_id' => $customer->id, 'type' => 'motor', 'brand' => 'Honda',
            'model' => 'Beat', 'plate_number' => 'BL '.(3000 + $this->seq).' AB',
        ]);

        return Order::create(array_merge([
            'order_number' => 'BS-2026-'.str_pad((string) $this->seq, 3, '0', STR_PAD_LEFT),
            'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id, 'mechanic_id' => $mech?->id,
            'problem_description' => 'Motor mati total di pinggir jalan.',
            'latitude' => 5.5483, 'longitude' => 95.3238, 'status' => $status,
        ], $override));
    }

    private function mechanicPayload(array $override = []): array
    {
        return array_merge([
            'name' => 'Joko Susilo', 'username' => 'joko', 'email' => 'joko@test.local',
            'phone' => '0812-1111-0009', 'specialization' => 'Motor', 'address' => 'Banda Aceh',
            'commission_rate' => 15, 'password' => 'Rahasia123', 'is_active' => 1, 'is_available' => 1,
        ], $override);
    }

    // ---------- Transaksi ----------

    public function test_dashboard_lists_orders_with_stats(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->staff('cashier'))->get(route('admin.dashboard'))
            ->assertOk()->assertSee($order->order_number)->assertSee('Total Order')->assertSee('Total Transaksi');
    }

    public function test_search_filters_by_customer_name(): void
    {
        $a = $this->makeOrder(customerName: 'Rina Marlina');
        $b = $this->makeOrder(customerName: 'Doni Pratama');

        $this->actingAs($this->staff('admin'))->get(route('admin.dashboard', ['q' => 'Rina']))
            ->assertOk()->assertSee($a->order_number)->assertDontSee($b->order_number);
    }

    public function test_filter_by_status_and_payment(): void
    {
        $waiting = $this->makeOrder();
        $paid = $this->makeOrder(OrderStatus::PembayaranSelesai, null, ['payment_status' => 'lunas']);
        $admin = $this->staff('admin');

        $this->actingAs($admin)->get(route('admin.dashboard', ['status' => 'menunggu_mekanik']))
            ->assertSee($waiting->order_number)->assertDontSee($paid->order_number);

        $this->actingAs($admin)->get(route('admin.dashboard', ['payment' => 'lunas']))
            ->assertSee($paid->order_number)->assertDontSee($waiting->order_number);
    }

    public function test_invalid_filter_values_are_rejected(): void
    {
        $this->actingAs($this->staff('admin'))->get(route('admin.dashboard', ['status' => 'ngawur']))
            ->assertSessionHasErrors('status');
    }

    public function test_mechanic_cannot_open_admin_order_pages(): void
    {
        [$user] = $this->mechanicUser();
        $order = $this->makeOrder();

        $this->actingAs($user)->get(route('admin.orders.show', $order))->assertForbidden();
        $this->actingAs($user)->post(route('admin.orders.cancel', $order))->assertForbidden();
        $this->assertSame(OrderStatus::MenungguMekanik, $order->fresh()->status);
    }

    public function test_order_detail_renders_for_every_status(): void
    {
        $cashier = $this->staff('cashier');

        foreach (OrderStatus::cases() as $status) {
            $order = $this->makeOrder($status);
            $this->actingAs($cashier)->get(route('admin.orders.show', $order))
                ->assertOk()->assertSee($order->order_number);
        }
    }

    public function test_order_detail_shows_pending_payment_confirmation(): void
    {
        [, $mech] = $this->mechanicUser();
        $order = $this->makeOrder(OrderStatus::PekerjaanSelesai, $mech, ['total_amount' => 100000, 'payment_status' => 'menunggu']);
        Payment::create(['order_id' => $order->id, 'method' => 'transfer', 'amount' => 100000, 'status' => 'menunggu', 'is_demo' => false]);

        $this->actingAs($this->staff('cashier'))->get(route('admin.orders.show', $order))
            ->assertOk()->assertSee('Konfirmasi Pembayaran Diterima')->assertSee('Transfer Bank');
    }

    // ---------- Tugaskan & batalkan ----------

    public function test_cashier_can_assign_available_mechanic(): void
    {
        [, $mech] = $this->mechanicUser();
        $order = $this->makeOrder();

        $this->actingAs($this->staff('cashier'))
            ->post(route('admin.orders.assign', $order), ['mechanic_id' => $mech->id])
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame($mech->id, $order->mechanic_id);
        $this->assertSame(OrderStatus::MekanikDitemukan, $order->status);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'status' => 'mekanik_ditemukan']);
    }

    public function test_unavailable_mechanic_cannot_be_assigned(): void
    {
        [, $mech] = $this->mechanicUser('budi', available: false);
        $order = $this->makeOrder();

        $this->actingAs($this->staff('admin'))
            ->post(route('admin.orders.assign', $order), ['mechanic_id' => $mech->id])
            ->assertSessionHas('error');
        $this->assertNull($order->fresh()->mechanic_id);
    }

    public function test_assigned_order_cannot_be_assigned_again(): void
    {
        [, $a] = $this->mechanicUser('budi');
        [, $b] = $this->mechanicUser('hendra');
        $order = $this->makeOrder(OrderStatus::MekanikDitemukan, $a);

        $this->actingAs($this->staff('admin'))
            ->post(route('admin.orders.assign', $order), ['mechanic_id' => $b->id])
            ->assertSessionHas('error');
        $this->assertSame($a->id, $order->fresh()->mechanic_id);
    }

    public function test_staff_can_cancel_active_order_but_not_finished_one(): void
    {
        $admin = $this->staff('admin');
        $order = $this->makeOrder();

        $this->actingAs($admin)->post(route('admin.orders.cancel', $order), ['reason' => 'Pelanggan tidak bisa dihubungi'])
            ->assertSessionHas('success');
        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->cancelled_at);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'status' => 'dibatalkan']);

        $finished = $this->makeOrder(OrderStatus::PekerjaanSelesai);
        $this->actingAs($admin)->post(route('admin.orders.cancel', $finished))->assertSessionHas('error');
        $this->assertSame(OrderStatus::PekerjaanSelesai, $finished->fresh()->status);
    }

    // ---------- Akun mekanik ----------

    public function test_cashier_cannot_manage_mechanic_accounts(): void
    {
        $cashier = $this->staff('cashier');

        $this->actingAs($cashier)->get(route('admin.mechanics.index'))->assertForbidden();
        $this->actingAs($cashier)->post(route('admin.mechanics.store'), $this->mechanicPayload())->assertForbidden();
        $this->assertDatabaseMissing('users', ['username' => 'joko']);
    }

    public function test_admin_can_create_mechanic(): void
    {
        $this->actingAs($this->staff('admin'))
            ->post(route('admin.mechanics.store'), $this->mechanicPayload())
            ->assertRedirect(route('admin.mechanics.index'));

        $user = User::where('username', 'joko')->firstOrFail();
        $this->assertSame(User::ROLE_MECHANIC, $user->role);
        $this->assertTrue(Hash::check('Rahasia123', $user->password));
        $this->assertDatabaseHas('mechanics', ['user_id' => $user->id, 'phone' => '081211110009']);
    }

    public function test_create_mechanic_validation(): void
    {
        $this->mechanicUser('joko'); // email joko@test.local sudah dipakai
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post(route('admin.mechanics.store'), $this->mechanicPayload(['username' => 'baru']))
            ->assertSessionHasErrors('email');

        $this->actingAs($admin)->post(route('admin.mechanics.store'), $this->mechanicPayload([
            'username' => 'baru', 'email' => 'baru@test.local', 'password' => 'pendek',
        ]))->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['username' => 'baru']);
    }

    public function test_update_without_password_keeps_old_password(): void
    {
        [$user, $mech] = $this->mechanicUser('joko');
        $oldHash = $user->password;

        $this->actingAs($this->staff('admin'))->put(route('admin.mechanics.update', $mech), [
            'name' => 'Joko Baru', 'username' => 'joko', 'email' => 'joko@test.local',
            'phone' => '081211110009', 'commission_rate' => 25, 'is_active' => 1, 'is_available' => 1,
        ])->assertRedirect(route('admin.mechanics.index'));

        $user->refresh();
        $this->assertSame('Joko Baru', $user->name);
        $this->assertSame($oldHash, $user->password);
        $this->assertEquals(25.0, (float) $mech->fresh()->commission_rate);
    }

    public function test_mechanic_with_ongoing_job_cannot_be_deactivated(): void
    {
        [$user, $mech] = $this->mechanicUser();
        $this->makeOrder(OrderStatus::MenujuLokasi, $mech);

        $this->actingAs($this->staff('admin'))->post(route('admin.mechanics.toggle', $mech))
            ->assertSessionHas('error');
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_mechanic_without_jobs_can_be_deactivated_and_reactivated(): void
    {
        [$user, $mech] = $this->mechanicUser();
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post(route('admin.mechanics.toggle', $mech))->assertSessionHas('success');
        $this->assertFalse($user->fresh()->is_active);
        $this->assertFalse($mech->fresh()->is_available);

        $this->actingAs($admin)->post(route('admin.mechanics.toggle', $mech))->assertSessionHas('success');
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_mechanic_with_history_cannot_be_deleted_but_unused_one_can(): void
    {
        [, $used] = $this->mechanicUser('budi');
        [$freeUser, $free] = $this->mechanicUser('hendra');
        $this->makeOrder(OrderStatus::PembayaranSelesai, $used);
        $admin = $this->staff('admin');

        $this->actingAs($admin)->delete(route('admin.mechanics.destroy', $used))->assertSessionHas('error');
        $this->assertDatabaseHas('mechanics', ['id' => $used->id]);

        $this->actingAs($admin)->delete(route('admin.mechanics.destroy', $free))
            ->assertRedirect(route('admin.mechanics.index'));
        $this->assertDatabaseMissing('users', ['id' => $freeUser->id]);
        $this->assertDatabaseMissing('mechanics', ['id' => $free->id]);
    }

    public function test_mechanic_pages_render_with_reviews(): void
    {
        [, $mech] = $this->mechanicUser();
        $order = $this->makeOrder(OrderStatus::PembayaranSelesai, $mech, ['total_amount' => 100000]);
        Review::create(['order_id' => $order->id, 'mechanic_id' => $mech->id, 'rating' => 4, 'comment' => 'Mantap sekali.']);
        $admin = $this->staff('admin');

        $this->actingAs($admin)->get(route('admin.mechanics.index'))->assertOk()->assertSee('Budi')->assertSee('4,0');
        $this->actingAs($admin)->get(route('admin.mechanics.show', $mech))->assertOk()->assertSee('Mantap sekali.')->assertSee($order->order_number);
        $this->actingAs($admin)->get(route('admin.mechanics.edit', $mech))->assertOk();
        $this->actingAs($admin)->get(route('admin.mechanics.create'))->assertOk();
    }

    // ---------- Rekap ----------

    public function test_recap_counts_only_selected_month_with_commission(): void
    {
        [, $mech] = $this->mechanicUser();
        $this->makeOrder(OrderStatus::PembayaranSelesai, $mech, ['total_amount' => 100000, 'paid_at' => now(), 'payment_status' => 'lunas']);
        $this->makeOrder(OrderStatus::PembayaranSelesai, $mech, ['total_amount' => 300000, 'paid_at' => now()->subMonths(2), 'payment_status' => 'lunas']);

        // Komisi bawaan 20%
        $this->actingAs($this->staff('cashier'))->get(route('admin.recap'))
            ->assertOk()->assertSee('Rp 100.000')->assertSee('Rp 20.000')->assertDontSee('Rp 300.000');
    }

    public function test_recap_detail_lists_orders_of_selected_mechanic(): void
    {
        [, $mech] = $this->mechanicUser();
        $order = $this->makeOrder(OrderStatus::PembayaranSelesai, $mech, ['total_amount' => 100000, 'paid_at' => now(), 'payment_status' => 'lunas']);

        $this->actingAs($this->staff('admin'))->get(route('admin.recap', ['mekanik' => $mech->id]))
            ->assertOk()->assertSee($order->order_number)->assertSee('Rincian Budi');
    }

    public function test_recap_is_closed_to_mechanics(): void
    {
        [$user] = $this->mechanicUser();

        $this->actingAs($user)->get(route('admin.recap'))->assertForbidden();
    }
}