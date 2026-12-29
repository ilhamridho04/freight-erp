<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Number;

final class Format
{
    /**
     * Format a number using Indonesian separators (1.234.567,89).
     */
    public static function number(float|int|string|null $value, int $decimals = 2): string
    {
        return Number::format((float) $value, precision: $decimals, locale: 'id');
    }

    /**
     * Format a monetary value: no decimals for IDR, two decimals for other currencies.
     */
    public static function money(float|int|string|null $value, ?string $currency = null): string
    {
        $currency = strtoupper($currency ?? (string) config('company.currency', 'IDR'));

        return self::number($value, $currency === 'IDR' ? 0 : 2);
    }

    /**
     * Format a date as d/m/Y, e.g. 16/12/2026.
     */
    public static function date(?DateTimeInterface $date, string $fallback = '—'): string
    {
        return $date?->format('d/m/Y') ?? $fallback;
    }

    /**
     * Format a date and time as d/m/Y H:i.
     */
    public static function dateTime(?DateTimeInterface $date, string $fallback = '—'): string
    {
        return $date?->format('d/m/Y H:i') ?? $fallback;
    }
}
