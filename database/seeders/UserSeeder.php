<?php

namespace Database\Seeders;

use App\Models\Mechanic;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Akun bawaan memakai kata sandi yang tercantum di README. Jangan pernah dibuat di produksi.
        if (app()->environment('production')) {
            $this->command?->warn('UserSeeder dilewati di produksi. Buat admin dengan: php artisan bengkel:create-admin');

            return;
        }

        User::updateOrCreate(['email' => 'admin@bengkelsiaga.test'], [
            'name' => 'Administrator', 'username' => 'admin',
            'password' => 'Admin#12345', 'role' => User::ROLE_ADMIN, 'is_active' => true,
        ]);

        User::updateOrCreate(['email' => 'kasir@bengkelsiaga.test'], [
            'name' => 'Kasir Utama', 'username' => 'kasir',
            'password' => 'Kasir#12345', 'role' => User::ROLE_CASHIER, 'is_active' => true,
        ]);

        $mechanics = [
            ['Budi Santoso', 'budi', 'budi@bengkelsiaga.test', '081211110001', 'Motor & Mobil'],
            ['Hendra Wijaya', 'hendra', 'hendra@bengkelsiaga.test', '081211110002', 'Motor'],
            ['Agus Prayitno', 'agus', 'agus@bengkelsiaga.test', '081211110003', 'Mobil'],
        ];

        foreach ($mechanics as [$name, $username, $email, $phone, $spec]) {
            $user = User::updateOrCreate(['email' => $email], [
                'name' => $name, 'username' => $username,
                'password' => 'Mekanik#12345', 'role' => User::ROLE_MECHANIC, 'is_active' => true,
            ]);

            Mechanic::updateOrCreate(['user_id' => $user->id], [
                'phone' => $phone, 'specialization' => $spec,
                'address' => 'Banda Aceh', 'is_available' => true, 'commission_rate' => 20,
            ]);
        }
    }
}