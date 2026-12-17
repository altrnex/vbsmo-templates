<?php

namespace App\Support;

use NumberFormatter;

class ShopMoney
{
    public static function format(int $minor, string $currency): string
    {
        $formatter = new NumberFormatter(app()->getLocale(), NumberFormatter::CURRENCY);
        $formatter->setTextAttribute(NumberFormatter::CURRENCY_CODE, $currency);
        $digits = $formatter->getAttribute(NumberFormatter::FRACTION_DIGITS);

        return $formatter->formatCurrency($minor / (10 ** $digits), $currency);
    }
}
