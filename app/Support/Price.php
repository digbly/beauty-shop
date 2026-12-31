<?php

namespace App\Support;

use InvalidArgumentException;
use Modules\Ecommerce\Support\Currency;
use Modules\Ecommerce\Support\Money;

/**
 * Formats the integer minor units stored by the ecommerce module for display.
 * Currency metadata and decimal rules come from the module's Currency helper.
 */
class Price
{
    public static function currency(): string
    {
        return Currency::base();
    }

    public static function format(?int $minor, ?string $currency = null): string
    {
        $amount = $minor ?? 0;
        $code = $currency ?? self::currency();

        if (self::isVietnameseLocale()) {
            return self::formatVietnamese($amount, $code);
        }

        return Money::format($amount, $code);
    }

    /**
     * Format with Vietnamese separators and trailing currency symbol while
     * keeping the store currency configured in the ecommerce module.
     */
    protected static function formatVietnamese(int $minor, string $currency): string
    {
        $decimals = Currency::decimals($currency);
        $negative = $minor < 0;
        $absolute = $negative ? -$minor : $minor;

        if ($decimals <= 0) {
            $number = number_format($absolute, 0, ',', '.');
        } else {
            $factor = 10 ** $decimals;
            $number = number_format(intdiv($absolute, $factor), 0, ',', '.')
                .','.str_pad((string) ($absolute % $factor), $decimals, '0', STR_PAD_LEFT);
        }

        $symbol = Money::symbol($currency);

        return ($negative ? '-' : '').$number.' '.$symbol;
    }

    protected static function isVietnameseLocale(): bool
    {
        $locale = strtolower((string) app()->getLocale());

        return $locale === 'vi' || str_starts_with($locale, 'vi_') || str_starts_with($locale, 'vi-');
    }

    /**
     * Convert a whole currency amount typed in a filter form to minor units.
     */
    public static function fromInput(mixed $amount): ?int
    {
        if ($amount === null || $amount === '' || ! is_numeric($amount)) {
            return null;
        }

        $currency = self::currency();
        $decimals = Currency::decimals($currency);
        $normalized = number_format((float) $amount, $decimals, '.', '');

        try {
            $minor = Money::toCents($normalized, $currency);
        } catch (InvalidArgumentException) {
            return null;
        }

        return max(0, $minor);
    }
}
