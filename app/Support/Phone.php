<?php

namespace App\Support;

final class Phone
{
    /** Normalisasi ke format 62xxxxxxxxxx (hanya digit). */
    public static function normalize(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if (str_starts_with($digits, '62')) {
            return $digits;
        }
        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    /** Tampilan lokal: 08xxxxxxxxxx. */
    public static function display(string $value): string
    {
        $n = self::normalize($value);

        return str_starts_with($n, '62') ? '0'.substr($n, 2) : $n;
    }
}