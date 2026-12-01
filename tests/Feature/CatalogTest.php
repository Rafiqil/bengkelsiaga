<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $role): User
    {
        return User::create([
            'name' => ucfirst($role), 'username' => $role, 'email' => "$role@test.local",
            'password' => 'secret12345', 'role' => $role, 'is_active' => true,
        ]);
    }

    private function category(): ServiceCategory
    {
        return ServiceCategory::firstOrCreate(['slug' => 'mesin'], ['name' => 'Mesin']);
    }

    private function service(array $o = []): Service
    {
        return Service::create(array_merge([
            'service_category_id' => $this->category()->id, 'name' => 'Ganti Busi',
            'price' => 20000, 'is_active' => true,
        ], $o));
    }

    private function payload(array $o = []): array
    {
        return array_merge([
            'service_category_id' => $this->category()->id, 'name' => 'Servis Rem Darurat',
            'description' => 'Pemeriksaan rem.', 'price' => 50000, 'is_active' => 1,
        ], $o);
    }

    public function test_cashier_can_view_catalog_but_not_change_it(): void
    {
        $service = $this->service();
        $cashier = $this->staff('cashier');

        $this->actingAs($cashier)->get(route('admin.services.index'))->assertOk()->assertSee('Ganti Busi');
        $this->actingAs($cashier)->get(route('admin.services.create'))->assertForbidden();
        $this->actingAs($cashier)->post(route('admin.services.store'), $this->payload())->assertForbidden();
        $this->actingAs($cashier)->post(route('admin.services.toggle', $service))->assertForbidden();
        $this->actingAs($cashier)->delete(route('admin.services.destroy', $service))->assertForbidden();
        $this->assertTrue($service->fresh()->is_active);
    }

    public function test_admin_creates_and_updates_service(): void
    {
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post(route('admin.services.store'), $this->payload())
            ->assertRedirect(route('admin.services.index'));

        $service = Service::where('name', 'Servis Rem Darurat')->firstOrFail();
        $this->assertEquals(50000.0, (float) $service->price);

        $this->actingAs($admin)->put(route('admin.services.update', $service), $this->payload(['price' => 65000, 'is_active' => 0]))
            ->assertRedirect(route('admin.services.index'));

        $service->refresh();
        $this->assertEquals(65000.0, (float) $service->price);
        $this->assertFalse($service->is_active);
    }

    public function test_service_validation(): void
    {
        $this->service(['name' => 'Servis Rem Darurat']);
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post(route('admin.services.store'), $this->payload())->assertSessionHasErrors('name');
        $this->actingAs($admin)->post(route('admin.services.store'), $this->payload(['name' => 'Baru', 'price' => -1]))->assertSessionHasErrors('price');
        $this->actingAs($admin)->post(route('admin.services.store'), $this->payload(['name' => 'Baru', 'service_category_id' => 999]))->assertSessionHasErrors('service_category_id');
        $this->assertDatabaseCount('services', 1);
    }

    public function test_toggle_flips_active_state(): void
    {
        $service = $this->service();
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post(route('admin.services.toggle', $service))->assertSessionHas('success');
        $this->assertFalse($service->fresh()->is_active);

        $this->actingAs($admin)->post(route('admin.services.toggle', $service))->assertSessionHas('success');
        $this->assertTrue($service->fresh()->is_active);
    }

    public function test_admin_can_delete_service_and_forms_render(): void
    {
        $service = $this->service();
        $admin = $this->staff('admin');

        $this->actingAs($admin)->get(route('admin.services.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.services.edit', $service))->assertOk();

        $this->actingAs($admin)->delete(route('admin.services.destroy', $service))
            ->assertRedirect(route('admin.services.index'));
        $this->assertDatabaseMissing('services', ['id' => $service->id]);
    }

    public function test_search_and_filters(): void
    {
        $this->service(['name' => 'Ganti Busi']);
        $this->service(['name' => 'Tambal Ban', 'is_active' => false]);
        $admin = $this->staff('admin');

        $this->actingAs($admin)->get(route('admin.services.index', ['q' => 'Busi']))
            ->assertSee('Ganti Busi')->assertDontSee('Tambal Ban');
        $this->actingAs($admin)->get(route('admin.services.index', ['status' => 'nonaktif']))
            ->assertSee('Tambal Ban')->assertDontSee('Ganti Busi');
    }
}