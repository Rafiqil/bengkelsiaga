<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Mechanic;
use App\Models\Order;
use App\Models\Receipt;
use App\Models\Review;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    /** @return array{0: User, 1: Mechanic} */
    private function mechanicUser(string $name = 'budi'): array
    {
        $user = User::create([
            'name' => ucfirst($name), 'username' => $name, 'email' => "$name@test.local",
            'password' => 'secret12345', 'role' => User::ROLE_MECHANIC, 'is_active' => true,
        ]);
        $mech = Mechanic::create(['user_id' => $user->id, 'phone' => '081211110001', 'is_available' => true]);

        return [$user, $mech];
    }

    private function cashier(): User
    {
        return User::create([
            'name' => 'Kasir', 'username' => 'kasir', 'email' => 'kasir@test.local',
            'password' => 'secret12345', 'role' => User::ROLE_CASHIER, 'is_active' => true,
        ]);
    }

    private function finishedOrder(?Mechanic $mech = null, array $override = []): Order
    {
        $this->seq++;
        $customer = Customer::create(['name' => 'Rina', 'phone' => '6281234567890']);
        $vehicle = Vehicle::create([
            'customer_id' => $customer->id, 'type' => 'motor', 'brand' => 'Honda',
            'model' => 'Beat', 'plate_number' => 'BL '.(2000 + $this->seq).' AB',
        ]);

        return Order::create(array_merge([
            'order_number' => 'BS-2026-'.str_pad((string) $this->seq, 3, '0', STR_PAD_LEFT),
            'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
            'mechanic_id' => $mech?->id,
            'problem_description' => 'Motor mati total di pinggir jalan.',
            'latitude' => 5.5483, 'longitude' => 95.3238,
            'status' => OrderStatus::PekerjaanSelesai,
            'parts_total' => 0, 'total_amount' => 140000, 'completed_at' => now(),
        ], $override));
    }

    private function asCustomer(Order $order): static
    {
        return $this->withSession(['order_access' => [$order->order_number]]);
    }

    private function pay(Order $order, string $method)
    {
        return $this->asCustomer($order)->post(route('orders.pay', $order->order_number), ['method' => $method]);
    }

    /** Selesaikan pembayaran QRIS demo, mengembalikan order yang sudah lunas. */
    private function paidViaQris(?Mechanic $mech = null): Order
    {
        $order = $this->finishedOrder($mech);
        $this->pay($order, 'qris');
        $this->asCustomer($order)->post(route('orders.pay.qris', $order->order_number))->assertSessionHas('success');

        return $order->fresh();
    }

    public function test_tracking_page_shows_payment_options_when_work_is_done(): void
    {
        [, $mech] = $this->mechanicUser();
        $order = $this->finishedOrder($mech);

        $this->asCustomer($order)->get(route('orders.show', $order->order_number))
            ->assertOk()->assertSee('Bayar Tunai')->assertSee('Transfer Bank')->assertSee('E-Wallet (QRIS)');
    }

    public function test_customer_can_choose_cash_and_mechanic_confirms(): void
    {
        [$user, $mech] = $this->mechanicUser();
        $order = $this->finishedOrder($mech);

        $this->pay($order, 'tunai')->assertRedirect(route('orders.show', $order->order_number));
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'method' => 'tunai', 'status' => 'menunggu']);
        $this->assertSame('menunggu', $order->fresh()->payment_status);

        $this->actingAs($user)->post(route('mechanic.jobs.cash', $order))->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(OrderStatus::PembayaranSelesai, $order->status);
        $this->assertSame('lunas', $order->payment_status);
        $this->assertNotNull($order->paid_at);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'berhasil', 'confirmed_by' => $user->id]);
        $this->assertDatabaseCount('receipts', 1);
    }

    public function test_other_mechanic_cannot_confirm_cash(): void
    {
        [, $mechA] = $this->mechanicUser('budi');
        [$userB] = $this->mechanicUser('hendra');
        $order = $this->finishedOrder($mechA);
        $this->pay($order, 'tunai');

        $this->actingAs($userB)->post(route('mechanic.jobs.cash', $order))->assertForbidden();
        $this->assertSame(OrderStatus::PekerjaanSelesai, $order->fresh()->status);
    }

    public function test_cash_confirmation_is_rejected_for_other_methods(): void
    {
        [$user, $mech] = $this->mechanicUser();
        $order = $this->finishedOrder($mech);
        $this->pay($order, 'transfer');

        $this->actingAs($user)->post(route('mechanic.jobs.cash', $order))->assertSessionHas('error');
        $this->assertSame(OrderStatus::PekerjaanSelesai, $order->fresh()->status);
    }

    public function test_cashier_confirms_transfer_and_sees_it_in_pending_list(): void
    {
        [, $mech] = $this->mechanicUser();
        $cashier = $this->cashier();
        $order = $this->finishedOrder($mech);
        $this->pay($order, 'transfer');

        $this->actingAs($cashier)->get(route('admin.dashboard'))
            ->assertOk()->assertSee('Pembayaran Menunggu Konfirmasi')->assertSee($order->order_number);

        $payment = $order->payment()->first();
        $this->actingAs($cashier)->post(route('admin.payments.confirm', $payment))->assertSessionHas('success');

        $this->assertSame(OrderStatus::PembayaranSelesai, $order->fresh()->status);
        $this->assertDatabaseCount('receipts', 1);
    }

    public function test_mechanic_cannot_use_admin_confirmation(): void
    {
        [$user, $mech] = $this->mechanicUser();
        $order = $this->finishedOrder($mech);
        $this->pay($order, 'transfer');

        $this->actingAs($user)->post(route('admin.payments.confirm', $order->payment()->first()))->assertForbidden();
    }

    public function test_staff_cannot_confirm_qris_manually(): void
    {
        [, $mech] = $this->mechanicUser();
        $order = $this->finishedOrder($mech);
        $this->pay($order, 'qris');

        $this->actingAs($this->cashier())
            ->post(route('admin.payments.confirm', $order->payment()->first()))->assertSessionHas('error');
        $this->assertSame(OrderStatus::PekerjaanSelesai, $order->fresh()->status);
    }

    public function test_qris_modal_is_labeled_demo(): void
    {
        [, $mech] = $this->mechanicUser();
        $order = $this->finishedOrder($mech);
        $this->pay($order, 'qris');

        $this->asCustomer($order)->get(route('orders.show', $order->order_number))
            ->assertOk()->assertSee('MODE DEMO')->assertSee('Konfirmasi Pembayaran (DEMO)')
            ->assertSee('tidak dapat dipindai', false);
    }

    public function test_qris_demo_flow_marks_paid_and_issues_receipt(): void
    {
        [, $mech] = $this->mechanicUser();
        $order = $this->paidViaQris($mech);

        $this->assertSame(OrderStatus::PembayaranSelesai, $order->status);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'method' => 'qris', 'status' => 'berhasil', 'is_demo' => true]);

        $receipt = Receipt::firstOrFail();
        $this->assertMatchesRegularExpression('/^RC-\d{4}-\d{5}$/', $receipt->receipt_number);
    }

    public function test_qris_confirmation_cannot_run_twice(): void
    {
        [, $mech] = $this->mechanicUser();
        $order = $this->paidViaQris($mech);

        $this->asCustomer($order)->post(route('orders.pay.qris', $order->order_number))->assertSessionHas('error');
        $this->pay($order, 'tunai')->assertSessionHas('error');

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('receipts', 1);
        $this->assertSame('qris', $order->payment()->first()->method);
    }

    public function test_qris_confirmation_is_blocked_when_demo_mode_is_off(): void
    {
        config(['bengkel.demo_payment' => false]);
        [, $mech] = $this->mechanicUser();
        $order = $this->finishedOrder($mech);
        $this->pay($order, 'qris');

        $this->asCustomer($order)->post(route('orders.pay.qris', $order->order_number))->assertSessionHas('error');
        $this->assertSame(OrderStatus::PekerjaanSelesai, $order->fresh()->status);
        $this->assertDatabaseCount('receipts', 0);
    }

    public function test_cannot_pay_before_work_is_finished(): void
    {
        [, $mech] = $this->mechanicUser();
        $order = $this->finishedOrder($mech, ['status' => OrderStatus::SedangDikerjakan]);

        $this->pay($order, 'qris')->assertSessionHas('error');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_payment_requires_order_access_and_valid_method(): void
    {
        [, $mech] = $this->mechanicUser();
        $order = $this->finishedOrder($mech);

        $this->post(route('orders.pay', $order->order_number), ['method' => 'tunai'])->assertForbidden();
        $this->pay($order, 'bitcoin')->assertSessionHasErrors('method');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_receipt_and_pdf_are_available_after_payment(): void
    {
        [, $mech] = $this->mechanicUser();
        $order = $this->paidViaQris($mech);
        $number = Receipt::firstOrFail()->receipt_number;

        $this->asCustomer($order)->get(route('orders.receipt', $order->order_number))
            ->assertOk()->assertSee($number)->assertSee($order->order_number)->assertSee('LUNAS')->assertSee('MODE DEMO');

        $pdf = $this->asCustomer($order)->get(route('orders.receipt.pdf', $order->order_number));
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_receipt_is_protected_and_unavailable_before_payment(): void
    {
        [, $mech] = $this->mechanicUser();
        $unpaid = $this->finishedOrder($mech);
        $this->asCustomer($unpaid)->get(route('orders.receipt', $unpaid->order_number))->assertNotFound();

        $paid = $this->paidViaQris($mech);
        $this->flushSession();
        $this->get(route('orders.receipt', $paid->order_number))->assertRedirect(route('home').'#lacak');
        $this->get(route('orders.receipt.pdf', $paid->order_number))->assertRedirect(route('home').'#lacak');
    }

    public function test_customer_can_review_once_after_payment(): void
    {
        [, $mech] = $this->mechanicUser();
        $order = $this->paidViaQris($mech);
        $url = route('orders.review', $order->order_number);

        $this->asCustomer($order)->post($url, [
            'rating' => 5, 'comment' => 'Cepat dan ramah.', 'mechanic_feedback' => 'Mantap.',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('reviews', ['order_id' => $order->id, 'mechanic_id' => $mech->id, 'rating' => 5]);

        $this->asCustomer($order)->post($url, ['rating' => 1])->assertSessionHas('error');
        $this->assertSame(1, Review::count());
        $this->assertSame(5, Review::first()->rating);
    }

    public function test_review_validation_and_timing(): void
    {
        [, $mech] = $this->mechanicUser();
        $unpaid = $this->finishedOrder($mech);
        $this->asCustomer($unpaid)->post(route('orders.review', $unpaid->order_number), ['rating' => 5])
            ->assertSessionHas('error');
        $this->assertDatabaseCount('reviews', 0);

        $paid = $this->paidViaQris($mech);
        $this->asCustomer($paid)->post(route('orders.review', $paid->order_number), ['rating' => 9])
            ->assertSessionHasErrors('rating');
        $this->asCustomer($paid)->post(route('orders.review', $paid->order_number), [])
            ->assertSessionHasErrors('rating');
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_mechanic_dashboard_shows_commission_after_payment(): void
    {
        [$user, $mech] = $this->mechanicUser();
        $this->paidViaQris($mech);

        // Komisi bawaan 20% dari Rp 140.000
        $this->actingAs($user)->get(route('mechanic.dashboard', ['tab' => 'riwayat']))
            ->assertOk()->assertSee('Rp 28.000');
    }
}