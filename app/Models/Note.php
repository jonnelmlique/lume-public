<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Services\EncryptionService;

class Note extends Model
{
    use HasFactory;

    /**
     * The attributes that should be encrypted when stored
     *
     * @var array<string>
     */
    protected $encrypted = [
        'content',
    ];

    protected $fillable = [
        'user_id',
        'title',
        'content',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the note
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Boot the model and set up encryption
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            $encryptionService = app(EncryptionService::class);
            
            foreach ($model->encrypted as $field) {
                if ($model->isDirty($field) && !empty($model->$field)) {
                    $model->attributes[$field] = $encryptionService->encrypt($model->$field);
                }
            }
        });

        static::retrieved(function ($model) {
            $encryptionService = app(EncryptionService::class);
            
            foreach ($model->encrypted as $field) {
                if (!empty($model->attributes[$field])) {
                    try {
                        $model->$field = $encryptionService->decrypt($model->attributes[$field]);
                    } catch (\Exception $e) {
                        $model->$field = '[Decryption Error]';
                    }
                }
            }
        });
    }

    /**
     * Get excerpt of note content
     */
    public function getExcerptAttribute()
    {
        return str($this->content)->limit(100);
    }
}
