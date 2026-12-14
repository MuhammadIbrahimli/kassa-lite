<?php

namespace Kassakit\BillingPortal;

final class Money
{
    /**
     * Format an amount in minor units (cents) for display.
     */
    public static function format(int $amount, string $currency, ?string $locale = null): string
    {
        $currency = strtoupper($currency);
        $locale ??= app()->getLocale();

        if (class_exists(\NumberFormatter::class)) {
            $formatter = new \NumberFormatter($locale, \NumberFormatter::CURRENCY);
            $formatted = $formatter->formatCurrency($amount / 100, $currency);

            if ($formatted !== false) {
                return $formatted;
            }
        }

        return number_format($amount / 100, 2).' '.$currency;
    }
}
