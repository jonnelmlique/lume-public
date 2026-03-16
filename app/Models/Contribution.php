<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Services\EncryptionService;

class Contribution extends Model
{
    use HasFactory;

    const TYPES = [
        'sss' => 'SSS',
        'pagibig' => 'Pag-IBIG',
        'philhealth' => 'PhilHealth',
    ];

    /**
     * The attributes that should be encrypted when stored
     *
     * @var array<string>
     */
    protected $encrypted = [
        'amount',
        'description',
    ];

    protected $fillable = [
        'user_id',
        'type',
        'amount',
        'contribution_date',
        'description',
    ];

    protected $casts = [
        'contribution_date' => 'date',
    ];

    /**
     * Get the user that owns the contribution
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the formatted type name
     */
    public function getTypeNameAttribute()
    {
        return self::TYPES[$this->type] ?? $this->type;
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
     * Set the amount attribute with encryption
     *
     * @param mixed $value
     * @return void
     */
    public function setAmountAttribute($value): void
    {
        if (is_null($value) || $value === '') {
            $this->attributes['amount'] = null;
            return;
        }

        $decimalValue = number_format((float)$value, 2, '.', '');
        $this->attributes['amount'] = $this->getEncryptionService()->encrypt($decimalValue);
    }

    /**
     * Get the amount attribute with decryption
     *
     * @param string|null $value
     * @return float|null
     */
    public function getAmountAttribute($value): ?float
    {
        if (is_null($value) || $value === '') {
            return null;
        }

        $decrypted = $this->getEncryptionService()->decrypt($value);
        return $decrypted ? (float)$decrypted : null;
    }

    /**
     * Set the description attribute with encryption
     *
     * @param string|null $value
     * @return void
     */
    public function setDescriptionAttribute($value): void
    {
        if (is_null($value) || $value === '') {
            $this->attributes['description'] = null;
            return;
        }

        $this->attributes['description'] = $this->getEncryptionService()->encrypt($value);
    }

    /**
     * Get the description attribute with decryption
     *
     * @param string|null $value
     * @return string|null
     */
    public function getDescriptionAttribute($value): ?string
    {
        if (is_null($value) || $value === '') {
            return null;
        }

        return $this->getEncryptionService()->decrypt($value);
    }
}
