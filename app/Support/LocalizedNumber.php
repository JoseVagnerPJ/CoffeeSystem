<?php

namespace App\Support;

class LocalizedNumber
{
    public static function format($number, int $decimals): string
    {
        return app()->getLocale() === 'pt_BR'
            ? number_format($number, $decimals, ',', '.')
            : number_format($number, $decimals, '.', ',');
    }
}
