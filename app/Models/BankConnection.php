<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Services\EncryptionService;

/**
 * BankConnection Model
 * 
 * Represents a bank connection for optional API integration with encrypted account data.
 * Supports tracking connection status and synchronization history.
 * 
 * Requirements: 1.4
 */
class BankConnection extends Model
{
    use HasFactory;

    /**
     * The attributes that should be encrypted when stored
     *
     * @var array<string>
     */
    protected $encrypted = [
        'account_id',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'user_id',
        'bank_name',
        'account_id',
        'connection_status',
        'last_sync',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'last_sync' => 'datetime',
        'user_id' => 'integer',
    ];

    /**
     * Valid connection statuses
     *
     * @var array<string>
     */
    public const STATUSES = [
        'active',
        'inactive',
        'error',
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
     * Set the account_id attribute with encryption
     *
     * @param mixed $value
     * @return void
     */
    public function setAccountIdAttribute($value): void
    {
        if (is_null($value) || $value === '') {
            $this->attributes['account_id_encrypted'] = null;
            return;
        }

        $this->attributes['account_id_encrypted'] = $this->getEncryptionService()->encrypt($value);
    }

    /**
     * Get the account_id attribute with decryption
     *
     * @param string|null $value
     * @return string|null
     */
    public function getAccountIdAttribute($value = null): ?string
    {
        $encryptedValue = $this->attributes['account_id_encrypted'] ?? null;
        
        if (is_null($encryptedValue) || $encryptedValue === '') {
            return null;
        }

        return $this->getEncryptionService()->decrypt($encryptedValue);
    }

    /**
     * Get the user that owns the bank connection
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if the connection status is valid
     *
     * @param string $status
     * @return bool
     */
    public static function isValidStatus(string $status): bool
    {
        return in_array($status, self::STATUSES);
    }

    /**
     * Get active bank connections
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('connection_status', 'active');
    }

    /**
     * Get bank connections for a specific user
     *
     * @param int $userId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Get bank connections by status
     *
     * @param string $status
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByStatus($query, string $status)
    {
        return $query->where('connection_status', $status);
    }

    /**
     * Check if the connection is active
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->connection_status === 'active';
    }

    /**
     * Check if the connection has an error
     *
     * @return bool
     */
    public function hasError(): bool
    {
        return $this->connection_status === 'error';
    }

    /**
     * Mark the connection as active
     *
     * @return bool
     */
    public function markAsActive(): bool
    {
        return $this->update(['connection_status' => 'active']);
    }

    /**
     * Mark the connection as inactive
     *
     * @return bool
     */
    public function markAsInactive(): bool
    {
        return $this->update(['connection_status' => 'inactive']);
    }

    /**
     * Mark the connection as having an error
     *
     * @return bool
     */
    public function markAsError(): bool
    {
        return $this->update(['connection_status' => 'error']);
    }

    /**
     * Update the last sync timestamp
     *
     * @return bool
     */
    public function updateLastSync(): bool
    {
        return $this->update(['last_sync' => now()]);
    }
}