<?php

return [
    // Titik tengah peta awal (Banda Aceh). Ubah sesuai area layanan.
    'map_center' => [5.5483, 95.3238],

    // Interval polling halaman pelacakan (milidetik).
    'poll_interval' => 8000,

    // Lokasi mekanik dianggap usang setelah sekian menit.
    'location_stale_minutes' => 5,

    // Jumlah maksimal pekerjaan berjalan (diterima, belum selesai dikerjakan) per mekanik.
    'max_active_jobs' => 2,

    // Mode DEMO pembayaran. true = tombol "Konfirmasi (DEMO)" QRIS aktif (tanpa transaksi nyata).
    // Di produksi isi false sampai payment gateway sungguhan terintegrasi.
    'demo_payment' => (bool) env('BENGKEL_DEMO_PAYMENT', true),

    // Rekening untuk metode Transfer Bank. Ganti dengan rekening bengkel yang sebenarnya.
    'bank' => [
        'name' => env('BENGKEL_BANK_NAME', 'Bank DEMO'),
        'account' => env('BENGKEL_BANK_ACCOUNT', '0000000000'),
        'holder' => env('BENGKEL_BANK_HOLDER', 'BengkelSiaga (DEMO)'),
    ],

    // Content-Security-Policy: off | report-only | enforce
    'csp' => env('BENGKEL_CSP', 'report-only'),

        // Proxy tepercaya (Cloudflare, tunnel, load balancer).
    // Kosong = tidak ada. "*" = semua (HANYA jika server tidak bisa diakses langsung, mis. tunnel).
    // Atau daftar IP/CIDR dipisah koma.
    'trusted_proxies' => env('BENGKEL_TRUSTED_PROXIES', ''),

    // Riwayat lokasi mekanik disimpan sekian hari sebelum dihapus oleh jadwal harian.
    'location_retention_days' => (int) env('BENGKEL_LOCATION_RETENTION_DAYS', 30),
];