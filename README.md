# BengkelSiaga

Platform bantuan darurat kendaraan (motor dan mobil). Pelanggan memesan mekanik ke lokasi tanpa membuat akun,
melacak mekanik di peta, membayar, menerima struk digital, dan memberi ulasan. Mekanik, kasir, dan admin
mengelola pekerjaan, transaksi, laporan, inventori, dan katalog jasa. Seluruh antarmuka berbahasa Indonesia.

Dibangun dengan Laravel, Blade, Bootstrap 5, Leaflet + OpenStreetMap, Chart.js, dan Dompdf.

> **Status pembayaran:** QRIS dan Transfer Bank berjalan dalam **mode DEMO**. Tidak ada payment gateway
> yang terhubung. Lihat bagian "Batasan yang diketahui".

## Peran dan hak akses

| Fitur | Admin | Kasir | Mekanik | Pelanggan |
|---|:-:|:-:|:-:|:-:|
| Pesan, lacak, bayar, struk, ulasan (tanpa login) | | | | ✓ |
| Order masuk, terima/tolak, status, tagihan, foto, terima tunai | | | ✓ | |
| Transaksi, detail order, tugaskan mekanik, batalkan, konfirmasi pembayaran | ✓ | ✓ | | |
| Laporan bulanan dan ekspor CSV, rekap komisi mekanik | ✓ | ✓ | | |
| Inventori dan katalog jasa: lihat | ✓ | ✓ | | |
| Mutasi stok (masuk, keluar, koreksi) | ✓ | ✓ | | |
| Ubah data suku cadang dan katalog jasa | ✓ | | | |
| Akun mekanik (tambah, ubah, nonaktifkan, hapus) | ✓ | | | |
| Ubah kata sandi sendiri | ✓ | ✓ | ✓ | |

## Persyaratan

- Versi PHP sesuai kebutuhan Laravel yang terpasang (lihat `composer.json`), Composer, MySQL atau MariaDB.
- Ekstensi PHP: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `json`, `dom` (Dompdf).
  Untuk menjalankan tes foto diperlukan juga `gd` dan `pdo_sqlite`.
- Koneksi internet saat menjalankan aplikasi (Bootstrap, Leaflet, Chart.js, QRCode, dan ubin peta dimuat dari CDN/OSM).

## Instalasi lokal (Windows + Laragon)

```bash
cd C:\laragon\www
git clone <alamat-repo> bengkelsiaga      # atau salin foldernya
cd bengkelsiaga
composer install
copy .env.example .env
php artisan key:generate
```

1. Buat database `bengkelsiaga` (HeidiSQL atau menu Laragon, pilih MySQL lalu buat database).
2. Edit `.env`:

```env
APP_NAME=BengkelSiaga
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bengkelsiaga
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
```

3. Migrasi, data awal, dan tautan storage:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Buka **http://localhost:8000**. Gunakan `localhost` (bukan `bengkelsiaga.test`) agar tombol "Lokasi Saya"
berfungsi, karena browser hanya mengizinkan geolokasi di HTTPS atau `localhost`.

Jika `storage:link` gagal karena izin symlink di Windows, jalankan Cmder sebagai Administrator.

Data contoh (opsional, hanya non-produksi): `php artisan db:seed --class=DemoSeeder`

### Akun bawaan (hanya lokal, jangan dipakai di produksi)

| Peran | Login | Kata sandi |
|---|---|---|
| Admin | `admin@bengkelsiaga.test` atau `admin` | `Admin#12345` |
| Kasir | `kasir@bengkelsiaga.test` atau `kasir` | `Kasir#12345` |
| Mekanik | `budi@bengkelsiaga.test` atau `budi` (juga `hendra`, `agus`) | `Mekanik#12345` |

Halaman login staf: `/staf/masuk`. Setiap staf dapat mengganti kata sandi lewat tombol "Kata Sandi" di bilah atas.

## Mencoba alur pelanggan

1. Buka `/`, isi formulir, tekan "Lokasi Saya" atau klik peta, lalu kirim. Anda mendapat nomor `BS-2026-001`.
2. Login sebagai `budi` di browser lain (atau jendela incognito), tab Order Masuk, tekan Terima.
3. Mekanik: Berangkat, izinkan lokasi, Tiba, Mulai Pengerjaan, isi tagihan, Selesaikan Pekerjaan.
4. Pelanggan: pilih metode bayar. Tunai dikonfirmasi mekanik, Transfer oleh kasir, QRIS lewat tombol DEMO.
5. Lihat struk, unduh PDF, beri ulasan.

Untuk menguji GPS tanpa bergerak: Chrome F12, tiga titik, More tools, Sensors, ubah Location.

## Pengujian

```bash
php artisan test
php artisan route:list
php artisan migrate:status
php artisan optimize:clear
php artisan bengkel:check
```

Tes memakai SQLite in-memory. Cek juga konsol browser (F12) dan `storage/logs/laravel.log` setelah uji manual.
Hasil pengujian dicatat di `docs/LAPORAN-PENGUJIAN.md`.

## Perintah Artisan khusus

| Perintah | Fungsi |
|---|---|
| `php artisan bengkel:check` | Audit kesiapan produksi. Keluar dengan kode gagal jika ada pemeriksaan kritis yang gagal |
| `php artisan bengkel:create-admin [--role=admin\|cashier]` | Membuat akun admin/kasir dengan kata sandi pilihan sendiri |
| `php artisan bengkel:prune-locations [--days=30]` | Menghapus riwayat lokasi mekanik lama. Terjadwal harian pukul 03:00 |

## Konfigurasi (`.env`)

| Variabel | Bawaan | Keterangan |
|---|---|---|
| `BENGKEL_DEMO_PAYMENT` | `true` | Mengaktifkan tombol konfirmasi QRIS DEMO. **Wajib `false` di produksi** |
| `BENGKEL_BANK_NAME`, `_ACCOUNT`, `_HOLDER` | nilai DEMO | Rekening tujuan Transfer Bank |
| `BENGKEL_CSP` | `report-only` | `off`, `report-only`, atau `enforce` |
| `BENGKEL_LOCATION_RETENTION_DAYS` | `30` | Masa simpan riwayat lokasi mekanik |

Pengaturan lain (titik awal peta, interval polling, batas pekerjaan per mekanik) ada di `config/bengkel.php`.

## Deploy ke produksi

### 1. Persiapan server

- Dokumen root web server **harus** mengarah ke folder `public/`. Jangan menaruh seluruh proyek di web root.
- Aktifkan HTTPS (sertifikat Let's Encrypt atau dari penyedia hosting). Geolokasi dan cookie aman memerlukannya.
- Berkas dan folder `storage/` serta `bootstrap/cache/` harus dapat ditulis oleh pengguna web server.
- Jika aplikasi berada di belakang reverse proxy atau CDN, daftarkan proxy tepercaya di `bootstrap/app.php`
  dengan `$middleware->trustProxies(at: [...alamat proxy...])` agar `isSecure()` dan IP pengunjung benar.
  Jangan memakai `'*'` jika server juga bisa diakses langsung.

### 2. `.env` produksi

```env
APP_NAME=BengkelSiaga
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.com
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_TIMEZONE=Asia/Jakarta

LOG_STACK=daily
LOG_LEVEL=warning
LOG_DAILY_DAYS=14

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bengkelsiaga
DB_USERNAME=pengguna_khusus
DB_PASSWORD=kata-sandi-kuat

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax

BENGKEL_DEMO_PAYMENT=false
BENGKEL_BANK_NAME="Nama Bank"
BENGKEL_BANK_ACCOUNT=nomor-rekening-asli
BENGKEL_BANK_HOLDER="Nama Pemilik Rekening"
BENGKEL_CSP=report-only
```

Gunakan pengguna database khusus aplikasi (bukan `root`) dengan hak terbatas pada database `bengkelsiaga`.
Jangan pernah meng-commit `.env`.

### 3. Perintah rilis

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate           # hanya pada instalasi pertama
php artisan migrate --force
php artisan db:seed --class=CatalogSeeder --force   # hanya instalasi pertama: kategori dan contoh katalog
php artisan storage:link
php artisan bengkel:create-admin   # hanya instalasi pertama
php artisan optimize               # cache config, route, event, view
php artisan bengkel:check
```

Jangan menjalankan `php artisan db:seed` tanpa `--class` di produksi. `UserSeeder` memang menolak berjalan
di produksi, tetapi `CatalogSeeder` berisi harga contoh. Ubah harga dan stok lewat menu admin sebelum dibuka untuk umum.
Halaman `/staf/masuk` dan akun yang dibuat lewat `bengkel:create-admin` adalah satu-satunya jalur masuk staf.

Setelah mengubah `.env` di server yang memakai cache konfigurasi: `php artisan config:clear` lalu `php artisan optimize`.

### 4. Penjadwalan (cron)

```cron
* * * * * cd /path/ke/bengkelsiaga && php artisan schedule:run >> /dev/null 2>&1
```

Satu-satunya tugas terjadwal saat ini adalah pembersihan riwayat lokasi. Aplikasi tidak memakai antrean (queue worker).

### 5. Content-Security-Policy

Mulai dengan `BENGKEL_CSP=report-only`. Buka semua halaman utama (beranda, pelacakan, modal QR, laporan, struk),
lalu cek konsol browser. Jika tidak ada pelanggaran dari pustaka yang Anda pakai, ubah ke `enforce`.
CSP ini memakai `'unsafe-inline'` karena ada skrip inline, sehingga membatasi sumber tetapi tidak menghentikan XSS sepenuhnya.

### 6. Backup

Sebelum setiap rilis dan secara harian:

```bash
mysqldump --single-transaction -u pengguna -p bengkelsiaga > backup-$(date +%F).sql
```

Contoh cron harian dengan retensi 14 hari:

```cron
0 2 * * * mysqldump --single-transaction -u pengguna -pKATASANDI bengkelsiaga | gzip > /backup/bengkelsiaga-$(date +\%F).sql.gz && find /backup -name 'bengkelsiaga-*.sql.gz' -mtime +14 -delete
```

Cadangkan juga `storage/app/public` (foto pekerjaan) dan `.env`. Simpan salinan di luar server. Uji pemulihan
secara berkala, karena cadangan yang belum pernah dipulihkan belum terbukti berfungsi.

### 7. Rollback

1. `php artisan down`
2. Pulihkan database dari cadangan sebelum rilis (cara paling aman). Alternatif untuk perubahan skema kecil:
   `php artisan migrate:rollback --step=1 --force`. Rollback yang menghapus tabel juga menghapus datanya.
3. Kembalikan kode ke versi sebelumnya, lalu `composer install --no-dev --optimize-autoloader`.
4. `php artisan optimize` lalu `php artisan up`.

## Pemecahan masalah

| Gejala | Penyebab dan solusi |
|---|---|
| `Table 'cache' doesn't exist` saat `optimize:clear` | Migrasi belum selesai. Jalankan `php artisan migrate` dulu, atau sementara isi `CACHE_STORE=file` |
| `Base table or view already exists` saat migrasi | Ada berkas migrasi yang isinya tertimpa atau ganda. Cek dengan `findstr /s /i /n "Schema::create" database\migrations\*.php` |
| Tombol "Lokasi Saya" tidak bekerja | Buka lewat `http://localhost:8000` atau HTTPS, dan izinkan lokasi di browser |
| Foto tidak tampil | Jalankan `php artisan storage:link` |
| Tes foto gagal | Aktifkan `extension=gd` di `php.ini` |
| Grafik laporan kosong | Chart.js dimuat dari CDN. Pastikan ada internet |
| Perubahan `.env` tidak terbaca | `php artisan config:clear` |
| 419 setelah lama membuka formulir | Sesi kedaluwarsa. Muat ulang halaman |

## Batasan yang diketahui

- **QRIS dan Transfer Bank belum nyata.** Tidak ada payment gateway atau verifikasi mutasi otomatis. QR hanya simulasi dan tidak dapat dipindai aplikasi bank.
- **Foto pekerjaan dapat dibuka siapa pun yang mengetahui URL-nya.** Nama berkas acak 40 karakter, tetapi bukan akses berotorisasi.
- **Pembaruan hampir real-time memakai polling** (8 detik di halaman pelacakan, 15 detik di Order Masuk), bukan WebSocket. Tidak ada notifikasi WhatsApp atau email.
- **Pencarian alamat dan alamat otomatis memakai layanan publik Nominatim** dengan batas pemakaian wajar. Untuk trafik besar perlu penyedia geocoding sendiri.
- **Laporan hanya per bulan** dan mencakup pembayaran DEMO (ditandai). Belum ada laporan laba karena harga beli suku cadang tidak disimpan.
- **Pembatalan setelah "Pekerjaan Selesai" tidak diizinkan** (stok sudah berkurang). Belum ada alur retur, refund, atau koreksi tagihan.
- **Kategori layanan belum bisa dikelola dari antarmuka.**
- **Order yang menunggu mekanik tidak kedaluwarsa otomatis.**
- **Belum ada autentikasi dua faktor, pemulihan kata sandi lewat email, atau moderasi ulasan.**
- Struk membaca data order saat ini, bukan salinan beku.