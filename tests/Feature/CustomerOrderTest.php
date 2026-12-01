<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\ServiceCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOrderTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        $cat = ServiceCategory::firstOrCreate(['slug' => 'mesin'], ['name' => 'Mesin']);

        return array_merge([
            'customer_name' => 'Rina Marlina',
            'phone' => '0812-3456-7890',
            'email' => '',
            'vehicle_type' => 'motor',
            'vehicle_brand' => 'Honda',
            'vehicle_model' => 'Beat 2020',
            'plate_number' => 'bl 1234 ab',
            'service_category_id' => $cat->id,
            'problem_description' => 'Motor mati total di pinggir jalan, starter tidak bunyi.',
            'notes' => '',
            'latitude' => '5.5483000',
            'longitude' => '95.3238000',
            'address' => 'Jl. Teuku Umar, Banda Aceh',
        ], $override);
    }

    private function createOrder(): Order
    {
        $this->post(route('orders.store'), $this->payload())->assertRedirect();

        return Order::firstOrFail();
    }

    public function test_home_page_shows_headline_and_form(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Kendaraan Mogok?')
            ->assertSee('Pesan Bantuan Darurat');
    }

    public function test_customer_can_create_order(): void
    {
        $order = $this->createOrder();

        $this->assertMatchesRegularExpression('/^BS-\d{4}-\d{3}$/', $order->order_number);
        $this->assertSame(OrderStatus::MenungguMekanik, $order->status);
        $this->assertDatabaseHas('customers', ['phone' => '6281234567890']);
        $this->assertDatabaseHas('vehicles', ['plate_number' => 'BL 1234 AB']);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'status' => 'menunggu_mekanik']);

        $this->get(route('orders.show', $order->order_number))
            ->assertOk()->assertSee($order->order_number)->assertSee('Mencari mekanik terdekat');
    }

    public function test_location_is_required(): void
    {
        $data = $this->payload();
        unset($data['latitude'], $data['longitude']);

        $this->post(route('orders.store'), $data)->assertSessionHasErrors(['latitude', 'longitude']);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_invalid_phone_and_plate_are_rejected(): void
    {
        $this->post(route('orders.store'), $this->payload(['phone' => '12345', 'plate_number' => '###']))
            ->assertSessionHasErrors(['phone', 'plate_number']);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_vehicle_with_active_order_cannot_order_again(): void
    {
        $this->createOrder();

        $this->post(route('orders.store'), $this->payload())->assertSessionHasErrors('plate_number');
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_tracking_page_requires_access(): void
    {
        $order = $this->createOrder();
        $this->flushSession();

        $this->get(route('orders.show', $order->order_number))->assertRedirect(route('home').'#lacak');
        $this->getJson(route('orders.status', $order->order_number))->assertForbidden();
    }

    public function test_lookup_requires_matching_whatsapp_number(): void
    {
        $order = $this->createOrder();
        $this->flushSession();

        $this->post(route('orders.lookup'), [
            'lookup_order_number' => $order->order_number, 'lookup_phone' => '081999999999',
        ])->assertSessionHasErrors('lookup_order_number', errorBag: 'lookup');

        $this->post(route('orders.lookup'), [
            'lookup_order_number' => strtolower($order->order_number), 'lookup_phone' => '+62 812-3456-7890',
        ])->assertRedirect(route('orders.show', $order->order_number));

        $this->get(route('orders.show', $order->order_number))->assertOk();
    }

    public function test_status_endpoint_returns_json(): void
    {
        $order = $this->createOrder();

        $this->getJson(route('orders.status', $order->order_number))
            ->assertOk()
            ->assertJson(['status' => 'menunggu_mekanik', 'step' => 1, 'is_final' => false, 'mechanic' => null]);
    }

    public function test_customer_can_cancel_only_while_waiting(): void
    {
        $order = $this->createOrder();

        $this->post(route('orders.cancel', $order->order_number))->assertSessionHas('success');
        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status);

        $this->post(route('orders.cancel', $order->order_number))->assertSessionHas('error');
    }
}