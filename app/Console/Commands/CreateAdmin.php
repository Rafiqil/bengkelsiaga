<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'bengkel:create-admin {--role=admin : admin atau cashier}';

    protected $description = 'Membuat akun admin/kasir dengan kata sandi yang Anda tentukan sendiri (untuk produksi).';

    public function handle(): int
    {
        $role = (string) $this->option('role');

        if (! in_array($role, [User::ROLE_ADMIN, User::ROLE_CASHIER], true)) {
            $this->error('Opsi --role harus admin atau cashier.');

            return self::FAILURE;
        }

        $name = (string) $this->ask('Nama lengkap');
        $username = Str::lower((string) $this->ask('Username'));
        $email = Str::lower((string) $this->ask('Email'));
        $password = (string) $this->secret('Kata sandi (min. 8 karakter, huruf dan angka)');
        $confirm = (string) $this->secret('Ulangi kata sandi');

        $validator = Validator::make([
            'name' => $name, 'username' => $username, 'email' => $email,
            'password' => $password, 'password_confirmation' => $confirm,
        ], [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash:ascii', 'unique:users,username'],
            'email' => ['required', 'email:rfc', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'required' => ':attribute wajib diisi.',
            'unique' => ':attribute sudah digunakan.',
            'email' => 'Format email tidak valid.',
            'alpha_dash' => 'Username hanya boleh berisi huruf, angka, strip, dan garis bawah.',
            'confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal :min karakter.',
            'password.letters' => 'Kata sandi harus mengandung huruf.',
            'password.numbers' => 'Kata sandi harus mengandung angka.',
        ], [
            'name' => 'Nama', 'username' => 'Username', 'email' => 'Email', 'password' => 'Kata sandi',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        User::create([
            'name' => $name, 'username' => $username, 'email' => $email,
            'password' => $password, 'role' => $role, 'is_active' => true,
        ]);

        $this->info("Akun {$role} {$username} berhasil dibuat.");

        return self::SUCCESS;
    }
}