<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_creates_consistent_data(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(19, Order::where('order_number', 'like', 'BS-DEMO-%')->count());
        $this->assertSame(14, Payment::count());
        $this->assertSame(14, Receipt::count());
        $this->assertSame(12, Review::count());
        $this->assertSame(14, Payment::where('is_demo', true)->count());

        $admin = User::where('username', 'admin')->firstOrFail();

        // Dashboard menampilkan 15 order terbaru per halaman, jadi yang terbaru (019) ada di halaman 1.
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('BS-DEMO-019');

        // Order tertua ditemukan lewat pencarian.
        $this->actingAs($admin)->get(route('admin.dashboard', ['q' => 'BS-DEMO-001']))
            ->assertOk()->assertSee('BS-DEMO-001')->assertDontSee('BS-DEMO-019');

        $this->actingAs($admin)->get(route('admin.reports'))->assertOk();
        $this->actingAs($admin)->get(route('admin.recap'))->assertOk();
    }

    public function test_demo_seeder_is_idempotent(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(19, Order::count());
        $this->assertSame(14, Receipt::count());
    }

    public function test_demo_seeder_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        // Dipanggil langsung: perintah db:seed di produksi meminta konfirmasi interaktif.
        $this->app->make(DemoSeeder::class)->run();

        $this->assertSame(0, Order::count());
        $this->assertSame(0, User::count());
    }
}