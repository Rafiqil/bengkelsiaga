<?php

namespace Tests\Feature;

use App\Models\Mechanic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffAuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, bool $active = true): User
    {
        $user = User::create([
            'name' => ucfirst($role), 'username' => $role, 'email' => "$role@test.local",
            'password' => 'secret12345', 'role' => $role, 'is_active' => $active,
        ]);

        if ($role === User::ROLE_MECHANIC) {
            Mechanic::create(['user_id' => $user->id, 'phone' => '0812']);
        }

        return $user;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('staff.login'));
    }

    public function test_admin_can_login_with_email_and_reach_dashboard(): void
    {
        $this->makeUser('admin');

        $this->post(route('staff.login.submit'), ['login' => 'admin@test.local', 'password' => 'secret12345'])
            ->assertRedirect(route('admin.dashboard'));

        $this->get('/admin')->assertOk()->assertSee('Transaksi');
    }

    public function test_mechanic_can_login_with_username_and_is_sent_to_mechanic_dashboard(): void
    {
        $this->makeUser('mechanic');

        $this->post(route('staff.login.submit'), ['login' => 'mechanic', 'password' => 'secret12345'])
            ->assertRedirect(route('mechanic.dashboard'));
    }

    public function test_mechanic_cannot_open_admin_area(): void
    {
        $this->actingAs($this->makeUser('mechanic'))->get('/admin')->assertForbidden();
    }

    public function test_cashier_cannot_open_mechanic_area(): void
    {
        $this->actingAs($this->makeUser('cashier'))->get('/mekanik')->assertForbidden();
    }

    public function test_inactive_account_cannot_login(): void
    {
        $this->makeUser('admin', active: false);

        $this->post(route('staff.login.submit'), ['login' => 'admin', 'password' => 'secret12345'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->makeUser('admin');

        $this->post(route('staff.login.submit'), ['login' => 'admin', 'password' => 'salah'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
    }
}