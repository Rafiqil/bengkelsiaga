<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Mechanic;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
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

    private function paid(int $amount, $paidAt, bool $demo = false, string $name = 'Rina', ?ServiceCategory $cat = null): Order
    {
        $this->seq++;
        $customer = Customer::create(['name' => $name, 'phone' => '62812000'.str_pad((string) $this->seq, 4, '0', STR_PAD_LEFT)]);
        $vehicle = Vehicle::create([
            'customer_id' => $customer->id, 'type' => 'motor', 'brand' => 'Honda',
            'model' => 'Beat', 'plate_number' => 'BL '.(4000 + $this->seq).' AB',
        ]);

        $order = Order::create([
            'order_number' => 'BS-2026-'.str_pad((string) $this->seq, 3, '0', STR_PAD_LEFT),
            'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
            'service_category_id' => $cat?->id,
            'problem_description' => 'Motor mati total di pinggir jalan.',
            'latitude' => 5.5483, 'longitude' => 95.3238,
            'status' => OrderStatus::PembayaranSelesai, 'payment_status' => 'lunas',
            'total_amount' => $amount, 'completed_at' => $paidAt, 'paid_at' => $paidAt,
        ]);

        Payment::create([
            'order_id' => $order->id, 'method' => 'tunai', 'amount' => $amount, 'status' => 'berhasil',
            'reference' => 'REF-'.$this->seq, 'is_demo' => $demo, 'paid_at' => $paidAt,
        ]);

        return $order;
    }

    public function test_report_shows_totals_and_average_for_current_month(): void
    {
        $this->paid(100000, now());
        $this->paid(200000, now());

        $this->actingAs($this->staff('cashier'))->get(route('admin.reports'))
            ->assertOk()
            ->assertSee('Laporan Bulanan')
            ->assertSee('Rp 300.000')   // total pendapatan
            ->assertSee('Rp 150.000');  // rata-rata
    }

    public function test_report_excludes_other_months(): void
    {
        $this->paid(100000, now());
        $this->paid(400000, now()->subMonths(2));

        $this->actingAs($this->staff('admin'))->get(route('admin.reports'))
            ->assertOk()->assertSee('Rp 100.000')->assertDontSee('Rp 400.000');
    }

    public function test_report_can_switch_period(): void
    {
        $old = now()->subMonths(2);
        $this->paid(400000, $old);

        $this->actingAs($this->staff('admin'))
            ->get(route('admin.reports', ['bulan' => $old->month, 'tahun' => $old->year]))
            ->assertOk()->assertSee('Rp 400.000');
    }

    public function test_demo_revenue_is_flagged(): void
    {
        $this->paid(100000, now(), demo: true);

        $this->actingAs($this->staff('admin'))->get(route('admin.reports'))
            ->assertOk()->assertSee('mode DEMO');
    }

    public function test_category_statistics_are_listed(): void
    {
        $cat = ServiceCategory::create(['name' => 'Kelistrikan', 'slug' => 'kelistrikan']);
        $this->paid(100000, now(), false, 'Rina', $cat);

        $this->actingAs($this->staff('admin'))->get(route('admin.reports'))
            ->assertOk()->assertSee('Kelistrikan');
    }

    public function test_invalid_period_is_rejected(): void
    {
        $this->actingAs($this->staff('admin'))->get(route('admin.reports', ['bulan' => 13]))
            ->assertSessionHasErrors('bulan');
    }

    public function test_reports_are_closed_to_mechanics_and_guests(): void
    {
        $user = User::create([
            'name' => 'Budi', 'username' => 'budi', 'email' => 'budi@test.local',
            'password' => 'secret12345', 'role' => User::ROLE_MECHANIC, 'is_active' => true,
        ]);
        Mechanic::create(['user_id' => $user->id, 'phone' => '0812']);

        $this->actingAs($user)->get(route('admin.reports'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.reports.export'))->assertForbidden();

        auth()->logout();
        $this->get(route('admin.reports'))->assertRedirect(route('staff.login'));
    }

    public function test_csv_export_has_bom_rows_and_blocks_formula_injection(): void
    {
        $order = $this->paid(150000, now(), false, '=SUM(1+1)');

        $res = $this->actingAs($this->staff('cashier'))->get(route('admin.reports.export'));
        $res->assertOk();
        $this->assertStringContainsString('text/csv', (string) $res->headers->get('Content-Type'));

        $csv = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString($order->order_number, $csv);
        $this->assertStringContainsString('150000', $csv);
        $this->assertStringContainsString("'=SUM(1+1)", $csv);   // diberi apostrof
        $this->assertStringNotContainsString(';=SUM(1+1)', $csv); // tidak ada rumus mentah
    }
}