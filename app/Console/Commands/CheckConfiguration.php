<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Throwable;

class CheckConfiguration extends Command
{
    protected $signature = 'bengkel:check';

    protected $description = 'Memeriksa kesiapan konfigurasi (keamanan dan produksi).';

    /** Akun bawaan seeder. Jika kata sandi ini masih berlaku, aplikasi tidak aman untuk umum. */
    private const DEFAULT_CREDENTIALS = [
        'admin@bengkelsiaga.test' => 'Admin#12345',
        'kasir@bengkelsiaga.test' => 'Kasir#12345',
        'budi@bengkelsiaga.test' => 'Mekanik#12345',
        'hendra@bengkelsiaga.test' => 'Mekanik#12345',
        'agus@bengkelsiaga.test' => 'Mekanik#12345',
    ];

    public function handle(): int
    {
        $prod = app()->environment('production');
        $rows = [];
        $failed = false;

        // severity: always = selalu GAGAL, prod = GAGAL hanya di produksi, warn = selalu PERINGATAN
        $add = function (string $name, bool $ok, string $advice, string $severity = 'prod') use (&$rows, &$failed, $prod) {
            if ($ok) {
                $rows[] = [$name, 'OK', '-'];

                return;
            }

            $fail = $severity === 'always' || ($severity === 'prod' && $prod);
            $failed = $failed || $fail;
            $rows[] = [$name, $fail ? 'GAGAL' : 'PERINGATAN', $advice];
        };

        $add('APP_KEY terisi', (string) config('app.key') !== '', 'Jalankan php artisan key:generate.', 'always');

        $dbOk = true;
        try {
            DB::connection()->getPdo();
        } catch (Throwable) {
            $dbOk = false;
        }
        $add('Database terhubung', $dbOk, 'Periksa DB_* di .env dan pastikan MySQL berjalan.', 'always');

        $add('APP_ENV=production', $prod, 'Isi APP_ENV=production di server publik.', 'warn');
        $add('APP_DEBUG nonaktif', ! config('app.debug'), 'Isi APP_DEBUG=false. Mode debug membocorkan detail internal.');
        $add('APP_URL memakai HTTPS', str_starts_with((string) config('app.url'), 'https://'), 'Isi APP_URL dengan alamat https://.');
        $add('Cookie sesi hanya lewat HTTPS', (bool) config('session.secure'), 'Isi SESSION_SECURE_COOKIE=true.');
        $add('Cookie sesi HttpOnly', (bool) config('session.http_only'), 'Isi SESSION_HTTP_ONLY=true.');
        $add('Mode pembayaran DEMO nonaktif', ! config('bengkel.demo_payment'), 'Isi BENGKEL_DEMO_PAYMENT=false.');

        $account = (string) config('bengkel.bank.account');
        $add('Rekening bank bukan bawaan', $account !== '' && $account !== '0000000000', 'Isi BENGKEL_BANK_NAME, BENGKEL_BANK_ACCOUNT, BENGKEL_BANK_HOLDER.');

        $add('Tautan storage tersedia', file_exists(public_path('storage')), 'Jalankan php artisan storage:link (foto pekerjaan memerlukannya).', 'warn');
        $add('CSP dalam mode enforce', config('bengkel.csp') === 'enforce', 'Setelah konsol browser bersih dari pelanggaran, isi BENGKEL_CSP=enforce.', 'warn');

        $defaults = [];
        if ($dbOk) {
            try {
                User::whereIn('email', array_keys(self::DEFAULT_CREDENTIALS))->get()->each(function (User $u) use (&$defaults) {
                    if (Hash::check(self::DEFAULT_CREDENTIALS[$u->email], $u->password)) {
                        $defaults[] = $u->email;
                    }
                });
            } catch (Throwable) {
                // tabel belum ada: diperiksa oleh pemeriksaan database di atas
            }
        }
        $add(
            'Tidak ada akun dengan kata sandi bawaan',
            $defaults === [],
            'Ganti kata sandi atau hapus akun: '.implode(', ', $defaults),
        );

        $this->table(['Pemeriksaan', 'Status', 'Saran'], $rows);

        if ($failed) {
            $this->error('Ada pemeriksaan yang GAGAL. Perbaiki sebelum aplikasi dibuka untuk umum.');

            return self::FAILURE;
        }

        $this->info('Tidak ada pemeriksaan kritis yang gagal.');

        return self::SUCCESS;
    }
}