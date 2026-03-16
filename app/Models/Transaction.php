<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Services\EncryptionService;

/**
 * Transaction Model
 * 
 * Represents a financial transaction with encrypted sensitive data.
 * Supports three categories: spending, savings, and investment.
 * 
 * Requirements: 4.2, 4.3
 */
class Transaction extends Model
{
    use HasFactory;

    /**
     * The attributes that should be encrypted when stored
     *
     * @var array<string>
     */
    protected $encrypted = [
        'amount',
        'description',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'user_id',
        'amount',
        'category',
        'source',
        'subcategory',
        'parent_transaction_id',
        'description',
        'transaction_date',
        'currency',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'transaction_date' => 'datetime',
        'user_id' => 'integer',
    ];

    /**
     * Valid transaction categories
     *
     * @var array<string>
     */
    public const CATEGORIES = [
        'spending',
        'savings',
        'investment',
    ];

    /**
     * Valid transaction sources
     *
     * @var array<string>
     */
    public const SOURCES = [
        'liquid_balance' => 'Liquid Balance',
        'savings' => 'Savings',
        'investment' => 'Investment',
        'other' => 'Other',
    ];

    /**
     * Valid savings subcategories
     *
     * @var array<string>
     */
    public const SAVINGS_SUBCATEGORIES = [
        'emergency_fund' => 'Emergency Fund',
        'mp2' => 'MP2',
        'time_deposit' => 'Time Deposit',
        'high_yield_savings' => 'High Yield Savings',
        'general' => 'General Savings',
        'other' => 'Other',
    ];

    /**
     * Valid investment subcategories
     *
     * @var array<string>
     */
    public const INVESTMENT_SUBCATEGORIES = [
        'stocks' => 'Stocks',
        'crypto' => 'Crypto',
        'mutual_funds' => 'Mutual Funds',
        'bonds' => 'Bonds',
        'real_estate' => 'Real Estate',
        'etf' => 'ETF',
        'other' => 'Other',
    ];

    /**
     * Get the encryption service instance
     *
     * @return EncryptionService
     */
    protected function getEncryptionService(): EncryptionService
    {
        return app(EncryptionService::class);
    }

    /**
     * Set the amount attribute with encryption
     *
     * @param mixed $value
     * @return void
     */
    public function setAmountAttribute($value): void
    {
        if (is_null($value) || $value === '') {
            $this->attributes['amount_encrypted'] = null;
            return;
        }

        // Convert to decimal format before encryption
        $decimalValue = number_format((float)$value, 2, '.', '');
        $this->attributes['amount_encrypted'] = $this->getEncryptionService()->encrypt($decimalValue);
    }

    /**
     * Get the amount attribute with decryption
     *
     * @param string|null $value
     * @return float|null
     */
    public function getAmountAttribute($value = null): ?float
    {
        $encryptedValue = $this->attributes['amount_encrypted'] ?? null;
        
        if (is_null($encryptedValue) || $encryptedValue === '') {
            return null;
        }

        $decrypted = $this->getEncryptionService()->decrypt($encryptedValue);
        return $decrypted ? (float)$decrypted : null;
    }

    /**
     * Set the description attribute with encryption
     *
     * @param mixed $value
     * @return void
     */
    public function setDescriptionAttribute($value): void
    {
        if (is_null($value) || $value === '') {
            $this->attributes['description_encrypted'] = null;
            return;
        }

        $this->attributes['description_encrypted'] = $this->getEncryptionService()->encrypt($value);
    }

    /**
     * Get the description attribute with decryption
     *
     * @param string|null $value
     * @return string|null
     */
    public function getDescriptionAttribute($value = null): ?string
    {
        $encryptedValue = $this->attributes['description_encrypted'] ?? null;
        
        if (is_null($encryptedValue) || $encryptedValue === '') {
            return null;
        }

        return $this->getEncryptionService()->decrypt($encryptedValue);
    }

    /**
     * Get the user that owns the transaction
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if the transaction category is valid
     *
     * @param string $category
     * @return bool
     */
    public static function isValidCategory(string $category): bool
    {
        return in_array($category, self::CATEGORIES);
    }

    /**
     * Get transactions by category
     *
     * @param string $category
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Get transactions for a specific user
     *
     * @param int $userId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Get transactions within a date range
     *
     * @param string $startDate
     * @param string $endDate
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeDateRange($query, string $startDate, string $endDate)
    {
        return $query->whereBetween('transaction_date', [$startDate, $endDate]);
    }

    /**
     * Order transactions by date (newest first by default)
     *
     * @param string $direction
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOrderByDate($query, string $direction = 'desc')
    {
        return $query->orderBy('transaction_date', $direction);
    }
}