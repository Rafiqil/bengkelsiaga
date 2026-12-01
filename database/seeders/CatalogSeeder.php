<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SparePart;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'mesin' => 'Mesin', 'kelistrikan' => 'Kelistrikan / Aki',
            'ban-roda' => 'Ban & Roda', 'rem' => 'Rem', 'towing' => 'Towing', 'lainnya' => 'Lainnya',
        ];

        $cat = [];
        foreach ($categories as $slug => $name) {
            $cat[$slug] = ServiceCategory::updateOrCreate(['slug' => $slug], ['name' => $name]);
        }

        $services = [
            ['lainnya', 'Panggilan Darurat + Diagnosa', 'Biaya datang ke lokasi dan pemeriksaan awal.', 75000],
            ['kelistrikan', 'Ganti Aki (Lokasi)', 'Jasa penggantian aki di lokasi.', 40000],
            ['ban-roda', 'Tambal Ban Tubeless', 'Tambal ban tubeless di lokasi.', 25000],
            ['mesin', 'Ganti Busi', 'Jasa penggantian busi.', 20000],
            ['rem', 'Servis Rem Darurat', 'Pemeriksaan dan penyetelan rem.', 50000],
            ['towing', 'Towing (<10 km)', 'Derek kendaraan ke bengkel.', 150000],
        ];

        foreach ($services as [$slug, $name, $desc, $price]) {
            Service::updateOrCreate(['name' => $name], [
                'service_category_id' => $cat[$slug]->id, 'description' => $desc,
                'price' => $price, 'is_active' => true,
            ]);
        }

        $parts = [
            ['AKI-12V5', 'Aki Kering 12V 5Ah (Motor)', 'motor', 215000, 12, 3],
            ['BUSI-NGK', 'Busi NGK Standar', 'semua', 25000, 40, 10],
            ['BAN-DLM', 'Ban Dalam Motor', 'motor', 30000, 20, 5],
            ['KMP-DPN', 'Kampas Rem Depan', 'motor', 85000, 15, 5],
            ['OLI-1L', 'Oli Mesin 1L', 'semua', 60000, 30, 8],
        ];

        foreach ($parts as [$sku, $name, $type, $price, $stock, $min]) {
            SparePart::updateOrCreate(['sku' => $sku], [
                'name' => $name, 'vehicle_type' => $type, 'price' => $price,
                'stock' => $stock, 'min_stock' => $min, 'is_active' => true,
            ]);
        }
    }
}