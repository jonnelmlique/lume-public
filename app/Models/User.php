<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;
use App\Services\EncryptionService;
use App\Models\Transaction;
use App\Models\Goal;
use App\Models\BankConnection;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that should be encrypted when stored
     *
     * @var array<string>
     */
    protected $encrypted = [
        'liquid_balance',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'liquid_balance',
        'currency',
        'preferred_currency',
        'notification_preferences',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notification_preferences' => 'array',
        ];
    }

    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     *
     * @return mixed
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims()
    {
        return [
            'currency' => $this->currency,
        ];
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
     * Set the liquid balance attribute with encryption
     *
     * @param mixed $value
     * @return void
     */
    public function setLiquidBalanceAttribute($value): void
    {
        if (is_null($value) || $value === '') {
            $this->attributes['liquid_balance'] = null;
            return;
        }

        // Convert to decimal format before encryption
        $decimalValue = number_format((float)$value, 2, '.', '');
        $this->attributes['liquid_balance'] = $this->getEncryptionService()->encrypt($decimalValue);
    }

    /**
     * Get the liquid balance attribute with decryption
     *
     * @param string|null $value
     * @return float|null
     */
    public function getLiquidBalanceAttribute($value): ?float
    {
        if (is_null($value) || $value === '') {
            return null;
        }

        $decrypted = $this->getEncryptionService()->decrypt($value);
        return $decrypted ? (float)$decrypted : null;
    }

    /**
     * Check if an attribute should be encrypted
     *
     * @param string $attribute
     * @return bool
     */
    protected function shouldEncrypt(string $attribute): bool
    {
        return in_array($attribute, $this->encrypted ?? []);
    }

    /**
     * Get the transactions for the user
     *
     * @return HasMany
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Get the goals for the user
     *
     * @return HasMany
     */
    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    /**
     * Get the bank connections for the user
     *
     * @return HasMany
     */
    public function bankConnections(): HasMany
    {
        return $this->hasMany(BankConnection::class);
    }
}
