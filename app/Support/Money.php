<?php

namespace App\Support;

class Money
{
    public static function rupiah(float|int|string|null $value, bool $withPrefix = true): string
    {
        $formatted = number_format((float) $value, 0, ',', '.');

        return $withPrefix ? 'Rp'.$formatted : $formatted;
    }
}
