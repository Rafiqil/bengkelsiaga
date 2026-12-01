<?php

namespace App\Support;

final class Money
{
    public static function rp(float|int|string|null $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }
}