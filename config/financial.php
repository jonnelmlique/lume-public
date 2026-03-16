<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Financial Data Encryption Configuration
    |--------------------------------------------------------------------------
    |
    | This configuration controls the encryption settings for sensitive
    | financial data in the Lume Financial Tracker application.
    |
    */

    'encryption' => [
        'key' => env('FINANCIAL_DATA_ENCRYPTION_KEY', env('APP_KEY')),
        'cipher' => 'AES-256-CBC',
    ],

    /*
    |--------------------------------------------------------------------------
    | Currency Configuration
    |--------------------------------------------------------------------------
    |
    | Default currency settings and supported currencies for the application.
    |
    */

    'currency' => [
        'default' => env('DEFAULT_CURRENCY', 'USD'),
        'supported' => [
            'USD' => ['symbol' => '$', 'name' => 'US Dollar'],
            'EUR' => ['symbol' => '€', 'name' => 'Euro'],
            'GBP' => ['symbol' => '£', 'name' => 'British Pound'],
            'CAD' => ['symbol' => 'C$', 'name' => 'Canadian Dollar'],
            'AUD' => ['symbol' => 'A$', 'name' => 'Australian Dollar'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Transaction Categories
    |--------------------------------------------------------------------------
    |
    | Available transaction categories and their color coding.
    |
    */

    'categories' => [
        'spending' => [
            'name' => 'Spending',
            'color' => 'terracotta', // Red/Terracotta as per requirements
            'hex' => '#D2691E',
        ],
        'savings' => [
            'name' => 'Savings',
            'color' => 'teal', // Green/Teal as per requirements
            'hex' => '#008080',
        ],
        'investment' => [
            'name' => 'Investment',
            'color' => 'blue-gold', // Blue/Gold as per requirements
            'hex' => '#4169E1',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Goal Types Configuration
    |--------------------------------------------------------------------------
    |
    | Available financial goal types for user selection.
    |
    */

    'goal_types' => [
        'emergency_fund' => [
            'name' => 'Emergency Fund',
            'description' => 'Build a safety net for unexpected expenses',
            'icon' => 'shield',
        ],
        'retirement' => [
            'name' => 'Retirement',
            'description' => 'Save for your future retirement',
            'icon' => 'calendar',
        ],
        'home_purchase' => [
            'name' => 'New House',
            'description' => 'Save for a down payment on a new home',
            'icon' => 'home',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Projection Configuration
    |--------------------------------------------------------------------------
    |
    | Settings for financial growth projections and compound interest calculations.
    |
    */

    'projections' => [
        'periods' => [5, 10, 20], // Years for projection calculations
        'default_interest_rate' => 0.07, // 7% annual return assumption
        'compound_frequency' => 12, // Monthly compounding
    ],

    /*
    |--------------------------------------------------------------------------
    | Notification Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for financial milestone and progress notifications.
    |
    */

    'notifications' => [
        'milestones' => [50, 100], // Percentage milestones for goal progress
        'weekly_analysis' => true,
        'investment_improvements' => true,
    ],
];