<?php

use App\Services\CurrencyService;

if (!function_exists('currency_symbol')) {
    /**
     * Get the currency symbol for the authenticated user or specified currency
     *
     * @param string|null $currencyCode
     * @return string
     */
    function currency_symbol(?string $currencyCode = null): string
    {
        $currencyCode = $currencyCode ?? auth()->user()?->currency ?? config('currency.default', 'USD');
        $currencies = config('currency.currencies', []);
        
        return $currencies[$currencyCode]['symbol'] ?? '$';
    }
}

if (!function_exists('format_currency')) {
    /**
     * Format an amount with the user's currency
     *
     * @param float $amount
     * @param string|null $currencyCode
     * @param bool $includeSymbol
     * @return string
     */
    function format_currency(float $amount, ?string $currencyCode = null, bool $includeSymbol = true): string
    {
        $currencyService = app(CurrencyService::class);
        $currencyCode = $currencyCode ?? auth()->user()?->currency ?? config('currency.default', 'USD');
        
        return $currencyService->format($amount, $currencyCode, $includeSymbol);
    }
}

if (!function_exists('currency_name')) {
    /**
     * Get the currency name for the authenticated user or specified currency
     *
     * @param string|null $currencyCode
     * @return string
     */
    function currency_name(?string $currencyCode = null): string
    {
        $currencyCode = $currencyCode ?? auth()->user()?->currency ?? config('currency.default', 'USD');
        $currencies = config('currency.currencies', []);
        
        return $currencies[$currencyCode]['name'] ?? 'US Dollar';
    }
}

if (!function_exists('currency_code')) {
    /**
     * Get the currency code for the authenticated user
     *
     * @return string
     */
    function currency_code(): string
    {
        return auth()->user()?->currency ?? config('currency.default', 'USD');
    }
}
