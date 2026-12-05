<?php

namespace App\Support;

final class Money
{
    public static function format(float $amount): string
    {
        return '$' . number_format($amount, 0, ',', '.');
    }
}
