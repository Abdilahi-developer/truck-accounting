<?php

declare(strict_types=1);

/**
 * Global helper functions for the Truck Accounting application.
 */

if (! function_exists('app_name')) {
    /**
     * Display name of the tool. Reads APP_NAME from .env; installs created
     * before the rename keep showing the new brand without an .env edit.
     * Set APP_NAME in .env to customize.
     */
    function app_name(): string
    {
        $name = (string) config('app.name');

        return in_array($name, ['', 'Laravel', 'Truck Accounting'], true)
            ? 'Truck Accounting & Analyzing'
            : $name;
    }
}

if (! function_exists('money')) {
    /**
     * Format integer cents as USD currency.
     * Money is ALWAYS stored as cents in the database — never floats.
     *
     *   money(12500)              -> "$125.00"
     *   money(12500, compact:true) -> "$125"
     *   money(12500, signed:true) -> "+$125.00"
     */
    function money(int $cents, bool $compact = false, bool $signed = false): string
    {
        $negative = $cents < 0;
        $abs = abs($cents) / 100;

        $formatted = $compact
            ? '$' . rtrim(rtrim(number_format($abs, 2, '.', ','), '0'), '.')
            : '$' . number_format($abs, 2, '.', ',');

        if ($signed) {
            return ($negative ? '-' : '+') . $formatted;
        }
        return ($negative ? '-' : '') . $formatted;
    }
}

if (! function_exists('miles')) {
    /**
     * Format a miles integer with thousand separators and no decimals.
     */
    function miles(?int $miles): string
    {
        if ($miles === null) {
            return '—';
        }
        return number_format($miles) . ' mi';
    }
}

if (! function_exists('rpm')) {
    /**
     * Rate per loaded mile. Cents divided by miles. Always 3 decimals.
     */
    function rpm(int $cents, int $loadedMiles): string
    {
        if ($loadedMiles <= 0) {
            return '—';
        }
        return '$' . number_format(($cents / 100) / $loadedMiles, 3);
    }
}

if (! function_exists('theme')) {
    function theme()
    {
        return app('theme');
    }
}

if (! function_exists('pct')) {
    function pct(float $value, int $decimals = 1): string
    {
        return number_format($value, $decimals) . '%';
    }
}

if (! function_exists('days_between')) {
    function days_between(\DateTimeInterface $a, \DateTimeInterface $b): int
    {
        return (int) $a->diff($b)->days;
    }
}

if (! function_exists('enum_options')) {
    /**
     * Build a [value => label] array for a backed enum, for <select>.
     */
    function enum_options(string $enumClass): array
    {
        if (! enum_exists($enumClass)) {
            return [];
        }
        $options = [];
        foreach ($enumClass::cases() as $case) {
            $options[$case->value] = method_exists($case, 'label') ? $case->label() : ucfirst(str_replace('_', ' ', $case->name));
        }
        return $options;
    }
}
