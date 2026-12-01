<?php

namespace Tests\Feature;

use App\Models\Mechanic;
use App\Models\MechanicLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'admin', string $password = 'secret12345'): User
    {
        return User::create([
            'name' => ucfirst($role), 'username' => $role, 'email' => "$role@test.local",
            'password' => $password, 'role' => $role, 'is_active' => true,
        ]);
    }

    /** Konfigurasi yang lolos semua pemeriksaan kritis produksi. */
    private function productionReady(): void
    {
        $this->app['env'] = 'production';
        config([
            'app.debug' => false,
            'app.key' => 'base64:'.base64_encode(str_repeat('k', 32)),
            'app.url' => 'https://bengkel.example.com',
            'bengkel.demo_payment' => false,
            'bengkel.bank.account' => '1234567890',
            'bengkel.csp' => 'enforce',
            'session.secure' => true,
            'session.http_only' => true,
        ]);
    }

    // ---------- Header keamanan ----------

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_csp_modes(): void
    {
        config(['bengkel.csp' => 'report-only']);
        $this->get('/')->assertHeader('Content-Security-Policy-Report-Only')->assertHeaderMissing('Content-Security-Policy');

        config(['bengkel.csp' => 'enforce']);
        $this->get('/')->assertHeader('Content-Security-Policy')->assertHeaderMissing('Content-Security-Policy-Report-Only');

        config(['bengkel.csp' => 'off']);
        $this->get('/')->assertHeaderMissing('Content-Security-Policy')->assertHeaderMissing('Content-Security-Policy-Report-Only');
    }

    public function test_hsts_only_for_https_in_production(): void
    {
        $this->get('https://localhost/')->assertHeaderMissing('Strict-Transport-Security'); // bukan produksi

        $this->app['env'] = 'production';
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    }

    // ---------- Halaman error ----------

    public function test_404_page_is_in_indonesian(): void
    {
        $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }

    public function test_403_page_shows_the_reason(): void
    {
        $mech = User::create([
            'name' => 'Budi', 'username' => 'budi', 'email' => 'budi@test.local',
            'password' => 'secret12345', 'role' => User::ROLE_MECHANIC, 'is_active' => true,
        ]);
        Mechanic::create(['user_id' => $mech->id, 'phone' => '0812']);

        $this->actingAs($mech)->get('/admin')
            ->assertForbidden()->assertSee('Akses ditolak')->assertSee('Anda tidak memiliki akses ke halaman ini.');
    }

    public function test_other_error_views_render(): void
    {
        $this->view('errors.419', ['exception' => new HttpException(419)])->assertSee('Sesi Anda berakhir');
        $this->view('errors.429', ['exception' => new HttpException(429, '', null, ['Retry-After' => 30])])->assertSee('30 detik');
        $this->view('errors.500', ['exception' => new HttpException(500)])->assertSee('Terjadi kesalahan pada server');
        $this->view('errors.503', ['exception' => new HttpException(503)])->assertSee('pemeliharaan');
    }

    // ---------- Login ----------

    public function test_login_is_locked_after_five_failures(): void
    {
        $this->user('admin');

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('staff.login.submit'), ['login' => 'admin', 'password' => 'salah'])
                ->assertSessionHasErrors('login');
        }

        // Kata sandi benar pun ditolak selama terkunci.
        $this->post(route('staff.login.submit'), ['login' => 'admin', 'password' => 'secret12345'])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('login'));
    }

    // ---------- Kata sandi ----------

    public function test_password_page_requires_login(): void
    {
        $this->get(route('staff.password.edit'))->assertRedirect(route('staff.login'));
    }

    public function test_every_staff_role_can_open_password_page(): void
    {
        foreach (['admin', 'cashier'] as $role) {
            $this->actingAs($this->user($role))->get(route('staff.password.edit'))->assertOk()->assertSee('Ubah Kata Sandi');
        }
    }

    public function test_staff_can_change_password(): void
    {
        $user = $this->user('admin');

        $this->actingAs($user)->put(route('staff.password.update'), [
            'current_password' => 'secret12345', 'password' => 'BaruAman123', 'password_confirmation' => 'BaruAman123',
        ])->assertRedirect(route('staff.password.edit'))->assertSessionHas('success');

        $this->assertTrue(Hash::check('BaruAman123', $user->fresh()->password));
    }

    public function test_password_change_validation(): void
    {
        $user = $this->user('admin');
        $this->actingAs($user);

        $this->put(route('staff.password.update'), [
            'current_password' => 'salah', 'password' => 'BaruAman123', 'password_confirmation' => 'BaruAman123',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('staff.password.update'), [
            'current_password' => 'secret12345', 'password' => 'pendek', 'password_confirmation' => 'pendek',
        ])->assertSessionHasErrors('password');

        $this->put(route('staff.password.update'), [
            'current_password' => 'secret12345', 'password' => 'BaruAman123', 'password_confirmation' => 'Beda12345',
        ])->assertSessionHasErrors('password');

        $this->put(route('staff.password.update'), [
            'current_password' => 'secret12345', 'password' => 'secret12345', 'password_confirmation' => 'secret12345',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('secret12345', $user->fresh()->password));
    }

    // ---------- Pembersihan lokasi ----------

    public function test_prune_removes_only_old_locations(): void
    {
        $u = $this->user('mechanic');
        $mech = Mechanic::create(['user_id' => $u->id, 'phone' => '0812']);

        MechanicLocation::create(['mechanic_id' => $mech->id, 'latitude' => 5.5, 'longitude' => 95.3, 'recorded_at' => now()->subDays(40)]);
        MechanicLocation::create(['mechanic_id' => $mech->id, 'latitude' => 5.5, 'longitude' => 95.3, 'recorded_at' => now()->subDays(31)]);
        MechanicLocation::create(['mechanic_id' => $mech->id, 'latitude' => 5.5, 'longitude' => 95.3, 'recorded_at' => now()->subDays(2)]);

        $this->artisan('bengkel:prune-locations')->assertSuccessful();
        $this->assertSame(1, MechanicLocation::count());

        $this->artisan('bengkel:prune-locations', ['--days' => 0])->assertFailed();
        $this->assertSame(1, MechanicLocation::count());
    }

    // ---------- bengkel:check ----------

    public function test_check_passes_in_non_production_with_warnings_only(): void
    {
        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);

        $this->artisan('bengkel:check')->assertSuccessful();
    }

    public function test_check_passes_when_production_is_configured(): void
    {
        $this->productionReady();

        $this->artisan('bengkel:check')->assertSuccessful();
    }

    public function test_check_fails_when_debug_is_on_in_production(): void
    {
        $this->productionReady();
        config(['app.debug' => true]);

        $this->artisan('bengkel:check')->assertFailed();
    }

    public function test_check_fails_when_demo_payment_is_on_in_production(): void
    {
        $this->productionReady();
        config(['bengkel.demo_payment' => true]);

        $this->artisan('bengkel:check')->assertFailed();
    }

    public function test_check_detects_default_credentials(): void
    {
        $this->productionReady();
        User::create([
            'name' => 'Administrator', 'username' => 'admin', 'email' => 'admin@bengkelsiaga.test',
            'password' => 'Admin#12345', 'role' => User::ROLE_ADMIN, 'is_active' => true,
        ]);

        $this->artisan('bengkel:check')->assertFailed();
    }

    // ---------- bengkel:create-admin ----------

    public function test_create_admin_command_creates_account(): void
    {
        $this->artisan('bengkel:create-admin')
            ->expectsQuestion('Nama lengkap', 'Pemilik Bengkel')
            ->expectsQuestion('Username', 'Pemilik')
            ->expectsQuestion('Email', 'pemilik@test.local')
            ->expectsQuestion('Kata sandi (min. 8 karakter, huruf dan angka)', 'Rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'Rahasia123')
            ->assertSuccessful();

        $user = User::where('username', 'pemilik')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN, $user->role);
        $this->assertTrue(Hash::check('Rahasia123', $user->password));
    }

    public function test_create_admin_command_rejects_mismatched_password(): void
    {
        $this->artisan('bengkel:create-admin')
            ->expectsQuestion('Nama lengkap', 'Pemilik Bengkel')
            ->expectsQuestion('Username', 'pemilik')
            ->expectsQuestion('Email', 'pemilik@test.local')
            ->expectsQuestion('Kata sandi (min. 8 karakter, huruf dan angka)', 'Rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'Beda12345')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['username' => 'pemilik']);
    }
}