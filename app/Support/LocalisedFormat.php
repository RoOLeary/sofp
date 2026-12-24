<?php

namespace App\Support;

use Illuminate\Support\Number;

final class LocalisedFormat
{
    public static function locale(): string
    {
        return match (app()->getLocale()) {
            'ga' => 'ga_IE',
            'it' => 'it_IT',
            'nl' => 'nl_NL',
            default => 'en_IE',
        };
    }

    public static function number(
        int|float|string $value,
        int $precision = 0,
    ): string {
        return Number::format(
            (float) $value,
            precision: $precision,
            locale: self::locale(),
        );
    }

    public static function money(
        int|float|string $minorUnits,
        string $currency = 'EUR',
    ): string {
        return Number::currency(
            (float) $minorUnits / 100,
            in: $currency,
            locale: self::locale(),
            precision: 2,
        );
    }

    public static function percent(
        int|float|string $value,
    ): string {
        return Number::percentage(
            (float) $value,
            maxPrecision: 1,
            locale: self::locale(),
        );
    }
}
