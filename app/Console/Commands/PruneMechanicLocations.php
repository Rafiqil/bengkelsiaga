<?php

namespace App\Console\Commands;

use App\Models\MechanicLocation;
use Illuminate\Console\Command;

class PruneMechanicLocations extends Command
{
    protected $signature = 'bengkel:prune-locations {--days= : Hapus riwayat lebih lama dari sekian hari (bawaan: config bengkel.location_retention_days)}';

    protected $description = 'Menghapus riwayat lokasi mekanik yang sudah melewati masa simpan.';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?? config('bengkel.location_retention_days', 30));

        if ($days < 1) {
            $this->error('Nilai --days minimal 1.');

            return self::FAILURE;
        }

        $cutoff = now()->subDays($days);
        $total = 0;

        // Dihapus per 1000 baris agar tidak mengunci tabel lama-lama.
        do {
            $deleted = MechanicLocation::where('recorded_at', '<', $cutoff)->limit(1000)->delete();
            $total += $deleted;
        } while ($deleted > 0);

        $this->info("{$total} baris riwayat lokasi dihapus (lebih lama dari {$days} hari).");

        return self::SUCCESS;
    }
}