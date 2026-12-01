<?php

use Illuminate\Support\Facades\Schedule;

// Hapus riwayat lokasi mekanik yang sudah melewati masa simpan.
Schedule::command('bengkel:prune-locations')->dailyAt('03:00')->withoutOverlapping();