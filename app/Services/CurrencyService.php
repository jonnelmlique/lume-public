<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Service for handling multi-currency support
 * 
 * Requirements: 8.3, 8.4, 8.5
 */
class CurrencyService
{
    protected array $currencies;
    protected array $exchangeRates;
    protected string $defaultCurrency;

    public function __construct()
    {
        $this->currencies = config('currency.currencies', []);
        $this->exchangeRates = config('currency.exchange_rates', []);
        $this->defaultCurrency = config('currency.default', 'USD');
    }

    /**
     * Format an amount according to currency rules
     * 
     * @param float $amount Amount to format
     * @param string|null $currencyCode Currency code (e.g., 'USD')
     * @param bool $includeSymbol Whether to include currency symbol
     * @return string Formatted amount
     * 
     * Requirements: 8.3, 8.4
     */
    public function format(float $amount, ?string $currencyCode = null, bool $includeSymbol = true): string
    {
        $currencyCode = $currencyCode ?? $this->defaultCurrency;
        
        if (!$this->isSupported($currencyCode)) {
            throw new InvalidArgumentException("Currency {$currencyCode} is not supported");
        }

        $currency = $this->currencies[$currencyCode];
        
        // Format the number
        $formatted = number_format(
            $amount,
            $currency['decimals'],
            $currency['decimal_separator'],
            $currency['thousands_separator']
        );

        // Add currency symbol if requested
        if ($includeSymbol) {
            $symbol = $currency['symbol'];
            
            if ($currency['symbol_position'] === 'before') {
                return $symbol . $formatted;
            } else {
                return $formatted . $symbol;
            }
        }

        return $formatted;
    }

    /**
     * Convert amount from one currency to another
     * 
     * @param float $amount Amount to convert
     * @param string $fromCurrency Source currency code
     * @param string $toCurrency Target currency code
     * @return float Converted amount
     * 
     * Requirements: 8.5
     */
    public function convert(float $amount, string $fromCurrency, string $toCurrency): float
    {
        if (!$this->isSupported($fromCurrency)) {
            throw new InvalidArgumentException("Currency {$fromCurrency} is not supported");
        }

        if (!$this->isSupported($toCurrency)) {
            throw new InvalidArgumentException("Currency {$toCurrency} is not supported");
        }

        // If same currency, no conversion needed
        if ($fromCurrency === $toCurrency) {
            return $amount;
        }

        // Convert to USD first, then to target currency
        $amountInUSD = $amount / $this->exchangeRates[$fromCurrency];
        $convertedAmount = $amountInUSD * $this->exchangeRates[$toCurrency];

        return round($convertedAmount, $this->currencies[$toCurrency]['decimals']);
    }

    /**
     * Format and convert amount to user's preferred currency
     * 
     * @param float $amount Amount to format
     * @param string $fromCurrency Source currency code
     * @param string $toCurrency Target currency code
     * @param bool $includeSymbol Whether to include currency symbol
     * @return string Formatted converted amount
     * 
     * Requirements: 8.3, 8.4, 8.5
     */
    public function formatAndConvert(
        float $amount,
        string $fromCurrency,
        string $toCurrency,
        bool $includeSymbol = true
    ): string {
        $converted = $this->convert($amount, $fromCurrency, $toCurrency);
        return $this->format($converted, $toCurrency, $includeSymbol);
    }

    /**
     * Check if a currency is supported
     * 
     * @param string $currencyCode Currency code to check
     * @return bool True if supported
     */
    public function isSupported(string $currencyCode): bool
    {
        return isset($this->currencies[$currencyCode]);
    }

    /**
     * Get list of all supported currencies
     * 
     * @return array Array of currency codes and names
     */
    public function getSupportedCurrencies(): array
    {
        return array_map(function ($currency) {
            return [
                'code' => $currency['code'],
                'name' => $currency['name'],
                'symbol' => $currency['symbol'],
            ];
        }, $this->currencies);
    }

    /**
     * Get currency information
     * 
     * @param string $currencyCode Currency code
     * @return array Currency information
     */
    public function getCurrency(string $currencyCode): array
    {
        if (!$this->isSupported($currencyCode)) {
            throw new InvalidArgumentException("Currency {$currencyCode} is not supported");
        }

        return $this->currencies[$currencyCode];
    }

    /**
     * Get currency symbol
     * 
     * @param string $currencyCode Currency code
     * @return string Currency symbol
     */
    public function getSymbol(string $currencyCode): string
    {
        if (!$this->isSupported($currencyCode)) {
            throw new InvalidArgumentException("Currency {$currencyCode} is not supported");
        }

        return $this->currencies[$currencyCode]['symbol'];
    }

    /**
     * Get exchange rate between two currencies
     * 
     * @param string $fromCurrency Source currency code
     * @param string $toCurrency Target currency code
     * @return float Exchange rate
     */
    public function getExchangeRate(string $fromCurrency, string $toCurrency): float
    {
        if (!$this->isSupported($fromCurrency) || !$this->isSupported($toCurrency)) {
            throw new InvalidArgumentException("One or both currencies are not supported");
        }

        if ($fromCurrency === $toCurrency) {
            return 1.0;
        }

        // Calculate rate via USD
        $fromRate = $this->exchangeRates[$fromCurrency];
        $toRate = $this->exchangeRates[$toCurrency];

        return $toRate / $fromRate;
    }

    /**
     * Get default currency code
     * 
     * @return string Default currency code
     */
    public function getDefaultCurrency(): string
    {
        return $this->defaultCurrency;
    }

    /**
     * Parse a formatted currency string to float
     * 
     * @param string $formatted Formatted currency string
     * @param string|null $currencyCode Currency code
     * @return float Parsed amount
     */
    public function parse(string $formatted, ?string $currencyCode = null): float
    {
        $currencyCode = $currencyCode ?? $this->defaultCurrency;
        
        if (!$this->isSupported($currencyCode)) {
            throw new InvalidArgumentException("Currency {$currencyCode} is not supported");
        }

        $currency = $this->currencies[$currencyCode];
        
        // Remove currency symbol
        $cleaned = str_replace($currency['symbol'], '', $formatted);
        
        // Remove thousands separator
        $cleaned = str_replace($currency['thousands_separator'], '', $cleaned);
        
        // Replace decimal separator with standard dot
        $cleaned = str_replace($currency['decimal_separator'], '.', $cleaned);
        
        // Remove any remaining whitespace
        $cleaned = trim($cleaned);
        
        return (float) $cleaned;
    }
}
