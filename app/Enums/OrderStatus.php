<?php

namespace App\Enums;

enum OrderStatus: string
{
    case MenungguMekanik = 'menunggu_mekanik';
    case MekanikDitemukan = 'mekanik_ditemukan';
    case MenujuLokasi = 'menuju_lokasi';
    case MekanikTiba = 'mekanik_tiba';
    case SedangDikerjakan = 'sedang_dikerjakan';
    case PekerjaanSelesai = 'pekerjaan_selesai';
    case PembayaranSelesai = 'pembayaran_selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::MenungguMekanik => 'Menunggu Mekanik',
            self::MekanikDitemukan => 'Mekanik Ditemukan',
            self::MenujuLokasi => 'Mekanik Menuju Lokasi',
            self::MekanikTiba => 'Mekanik Tiba',
            self::SedangDikerjakan => 'Sedang Dikerjakan',
            self::PekerjaanSelesai => 'Pekerjaan Selesai',
            self::PembayaranSelesai => 'Pembayaran Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /** Position in the 7-step timeline (0 = not part of the timeline). */
    public function step(): int
    {
        return match ($this) {
            self::MenungguMekanik => 1,
            self::MekanikDitemukan => 2,
            self::MenujuLokasi => 3,
            self::MekanikTiba => 4,
            self::SedangDikerjakan => 5,
            self::PekerjaanSelesai => 6,
            self::PembayaranSelesai => 7,
            self::Dibatalkan => 0,
        };
    }

    /** CSS modifier used by the status badge. */
    public function badge(): string
    {
        return match ($this) {
            self::MenungguMekanik => 'warning',
            self::MekanikDitemukan, self::MenujuLokasi, self::MekanikTiba => 'info',
            self::SedangDikerjakan => 'purple',
            self::PekerjaanSelesai => 'warning',
            self::PembayaranSelesai => 'success',
            self::Dibatalkan => 'danger',
        };
    }

    /** @return array<int, self> */
    public static function timeline(): array
    {
        return [
            self::MenungguMekanik, self::MekanikDitemukan, self::MenujuLokasi,
            self::MekanikTiba, self::SedangDikerjakan, self::PekerjaanSelesai,
            self::PembayaranSelesai,
        ];
    }

    public function next(): ?self
    {
        $steps = self::timeline();
        $i = $this->step() - 1;

        return $i >= 0 && isset($steps[$i + 1]) ? $steps[$i + 1] : null;
    }
}