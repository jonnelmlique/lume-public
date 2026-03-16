<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Services\EncryptionService;

class CryptoHolding extends Model
{
    use HasFactory;

    /**
     * The attributes that should be encrypted when stored
     *
     * @var array<string>
     */
    protected $encrypted = [
        'quantity',
        'purchase_price',
        'total_value',
    ];

    protected $fillable = [
        'user_id',
        'crypto_symbol',
        'crypto_name',
        'quantity',
        'purchase_price',
        'current_price',
        'total_value',
        'purchase_date',
    ];

    protected $casts = [
        'current_price' => 'decimal:2',
        'purchase_date' => 'datetime',
    ];

    /**
     * Available cryptocurrencies
     */
    public const CRYPTOS = [
        'BTC' => 'Bitcoin',
        'ETH' => 'Ethereum',
        'SOL' => 'Solana',
        'SUI' => 'Sui',
        'TAO' => 'Bittensor',
    ];

    /**
     * Get the user that owns the crypto holding
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Calculate and update total value
     */
    public function updateTotalValue(): void
    {
        $this->total_value = $this->quantity * ($this->current_price ?? $this->purchase_price);
        $this->save();
    }

    /**
     * Get profit/loss amount
     */
    public function getProfitLossAttribute(): float
    {
        if (!$this->current_price) {
            return 0;
        }
        
        $currentValue = $this->quantity * $this->current_price;
        $purchaseValue = $this->quantity * $this->purchase_price;
        
        return $currentValue - $purchaseValue;
    }

    /**
     * Get profit/loss percentage
     */
    public function getProfitLossPercentageAttribute(): float
    {
        if (!$this->current_price || $this->purchase_price == 0) {
            return 0;
        }
        
        return (($this->current_price - $this->purchase_price) / $this->purchase_price) * 100;
    }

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
     * Set the quantity attribute with encryption
     *
     * @param mixed $value
     * @return void
     */
    public function setQuantityAttribute($value): void
    {
        if (is_null($value) || $value === '') {
            $this->attributes['quantity'] = null;
            return;
        }

        $decimalValue = number_format((float)$value, 8, '.', '');
        $this->attributes['quantity'] = $this->getEncryptionService()->encrypt($decimalValue);
    }

    /**
     * Get the quantity attribute with decryption
     *
     * @param string|null $value
     * @return float|null
     */
    public function getQuantityAttribute($value): ?float
    {
        if (is_null($value) || $value === '') {
            return null;
        }

        $decrypted = $this->getEncryptionService()->decrypt($value);
        return $decrypted ? (float)$decrypted : null;
    }

    /**
     * Set the purchase_price attribute with encryption
     *
     * @param mixed $value
     * @return void
     */
    public function setPurchasePriceAttribute($value): void
    {
        if (is_null($value) || $value === '') {
            $this->attributes['purchase_price'] = null;
            return;
        }

        $decimalValue = number_format((float)$value, 2, '.', '');
        $this->attributes['purchase_price'] = $this->getEncryptionService()->encrypt($decimalValue);
    }

    /**
     * Get the purchase_price attribute with decryption
     *
     * @param string|null $value
     * @return float|null
     */
    public function getPurchasePriceAttribute($value): ?float
    {
        if (is_null($value) || $value === '') {
            return null;
        }

        $decrypted = $this->getEncryptionService()->decrypt($value);
        return $decrypted ? (float)$decrypted : null;
    }

    /**
     * Set the total_value attribute with encryption
     *
     * @param mixed $value
     * @return void
     */
    public function setTotalValueAttribute($value): void
    {
        if (is_null($value) || $value === '') {
            $this->attributes['total_value'] = null;
            return;
        }

        $decimalValue = number_format((float)$value, 2, '.', '');
        $this->attributes['total_value'] = $this->getEncryptionService()->encrypt($decimalValue);
    }

    /**
     * Get the total_value attribute with decryption
     *
     * @param string|null $value
     * @return float|null
     */
    public function getTotalValueAttribute($value): ?float
    {
        if (is_null($value) || $value === '') {
            return null;
        }

        $decrypted = $this->getEncryptionService()->decrypt($value);
        return $decrypted ? (float)$decrypted : null;
    }
}
