<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Currency
    |--------------------------------------------------------------------------
    |
    | This option controls the default currency used throughout the application.
    | Users can override this in their profile settings.
    |
    */
    'default' => env('DEFAULT_CURRENCY', 'USD'),

    /*
    |--------------------------------------------------------------------------
    | Supported Currencies
    |--------------------------------------------------------------------------
    |
    | List of currencies supported by the application with their display
    | properties including symbol, name, and formatting rules.
    |
    */
    'currencies' => [
        'USD' => [
            'name' => 'US Dollar',
            'symbol' => '$',
            'code' => 'USD',
            'decimal_separator' => '.',
            'thousands_separator' => ',',
            'decimals' => 2,
            'symbol_position' => 'before', // before or after
        ],
        'EUR' => [
            'name' => 'Euro',
            'symbol' => '€',
            'code' => 'EUR',
            'decimal_separator' => ',',
            'thousands_separator' => '.',
            'decimals' => 2,
            'symbol_position' => 'before',
        ],
        'GBP' => [
            'name' => 'British Pound',
            'symbol' => '£',
            'code' => 'GBP',
            'decimal_separator' => '.',
            'thousands_separator' => ',',
            'decimals' => 2,
            'symbol_position' => 'before',
        ],
        'JPY' => [
            'name' => 'Japanese Yen',
            'symbol' => '¥',
            'code' => 'JPY',
            'decimal_separator' => '.',
            'thousands_separator' => ',',
            'decimals' => 0,
            'symbol_position' => 'before',
        ],
        'CAD' => [
            'name' => 'Canadian Dollar',
            'symbol' => 'CA$',
            'code' => 'CAD',
            'decimal_separator' => '.',
            'thousands_separator' => ',',
            'decimals' => 2,
            'symbol_position' => 'before',
        ],
        'AUD' => [
            'name' => 'Australian Dollar',
            'symbol' => 'A$',
            'code' => 'AUD',
            'decimal_separator' => '.',
            'thousands_separator' => ',',
            'decimals' => 2,
            'symbol_position' => 'before',
        ],
        'CHF' => [
            'name' => 'Swiss Franc',
            'symbol' => 'CHF',
            'code' => 'CHF',
            'decimal_separator' => '.',
            'thousands_separator' => ',',
            'decimals' => 2,
            'symbol_position' => 'before',
        ],
        'CNY' => [
            'name' => 'Chinese Yuan',
            'symbol' => '¥',
            'code' => 'CNY',
            'decimal_separator' => '.',
            'thousands_separator' => ',',
            'decimals' => 2,
            'symbol_position' => 'before',
        ],
        'PHP' => [
            'name' => 'Philippine Peso',
            'symbol' => '₱',
            'code' => 'PHP',
            'decimal_separator' => '.',
            'thousands_separator' => ',',
            'decimals' => 2,
            'symbol_position' => 'before',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Exchange Rates (Base: USD)
    |--------------------------------------------------------------------------
    |
    | Default exchange rates for currency conversion. These are approximate
    | rates and should be updated regularly via an API in production.
    | All rates are relative to 1 USD.
    |
    */
    'exchange_rates' => [
        'USD' => 1.0,
        'EUR' => 0.92,
        'GBP' => 0.79,
        'JPY' => 149.50,
        'CAD' => 1.35,
        'AUD' => 1.52,
        'CHF' => 0.88,
        'CNY' => 7.24,
        'PHP' => 56.50,
    ],

    /*
    |--------------------------------------------------------------------------
    | Exchange Rate API (Future Enhancement)
    |--------------------------------------------------------------------------
    |
    | Configuration for live exchange rate API integration.
    | Currently using static rates from above.
    |
    */
    'api' => [
        'enabled' => env('CURRENCY_API_ENABLED', false),
        'provider' => env('CURRENCY_API_PROVIDER', 'exchangerate-api'),
        'key' => env('CURRENCY_API_KEY'),
        'cache_duration' => 3600, // 1 hour in seconds
    ],
];
