<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Services\EncryptionService;

/**
 * Goal Model
 * 
 * Represents a financial goal with progress tracking and milestone detection.
 * Supports six goal types: emergency_fund, vacation, home_purchase, retirement, debt_payoff, and other.
 * 
 * Requirements: 7.1, 7.4
 */
class Goal extends Model
{
    use HasFactory;

    /**
     * The attributes that should be encrypted when stored
     *
     * @var array<string>
     */
    protected $encrypted = [
        'target_amount',
        'current_amount',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'target_amount',
        'current_amount',
        'goal_type',
        'target_date',
        'is_completed',
        'milestone_50_reached',
        'milestone_100_reached',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'target_date' => 'date',
        'is_completed' => 'boolean',
        'milestone_50_reached' => 'boolean',
        'milestone_100_reached' => 'boolean',
        'user_id' => 'integer',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array
     */
    protected $attributes = [
        'is_completed' => false,
        'milestone_50_reached' => false,
        'milestone_100_reached' => false,
    ];

    /**
     * Valid goal types
     *
     * @var array<string>
     */
    public const GOAL_TYPES = [
        'emergency_fund',
        'vacation',
        'home_purchase',
        'retirement',
        'debt_payoff',
        'other',
    ];

    /**
     * Milestone percentages
     *
     * @var array<int>
     */
    public const MILESTONES = [
        50,
        100,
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
     * Set the target_amount attribute with encryption
     *
     * @param mixed $value
     * @return void
     */
    public function setTargetAmountAttribute($value): void
    {
        if (is_null($value) || $value === '') {
            $this->attributes['target_amount_encrypted'] = null;
            return;
        }

        // Convert to decimal format before encryption
        $decimalValue = number_format((float)$value, 2, '.', '');
        $this->attributes['target_amount_encrypted'] = $this->getEncryptionService()->encrypt($decimalValue);
    }

    /**
     * Get the target_amount attribute with decryption
     *
     * @param string|null $value
     * @return float|null
     */
    public function getTargetAmountAttribute($value = null): ?float
    {
        $encryptedValue = $this->attributes['target_amount_encrypted'] ?? null;
        
        if (is_null($encryptedValue) || $encryptedValue === '') {
            return null;
        }

        $decrypted = $this->getEncryptionService()->decrypt($encryptedValue);
        return $decrypted ? (float)$decrypted : null;
    }

    /**
     * Set the current_amount attribute with encryption
     *
     * @param mixed $value
     * @return void
     */
    public function setCurrentAmountAttribute($value): void
    {
        if (is_null($value) || $value === '') {
            $this->attributes['current_amount_encrypted'] = null;
            return;
        }

        // Convert to decimal format before encryption
        $decimalValue = number_format((float)$value, 2, '.', '');
        $this->attributes['current_amount_encrypted'] = $this->getEncryptionService()->encrypt($decimalValue);
    }

    /**
     * Get the current_amount attribute with decryption
     *
     * @param string|null $value
     * @return float|null
     */
    public function getCurrentAmountAttribute($value = null): ?float
    {
        $encryptedValue = $this->attributes['current_amount_encrypted'] ?? null;
        
        if (is_null($encryptedValue) || $encryptedValue === '') {
            return 0.0;
        }

        $decrypted = $this->getEncryptionService()->decrypt($encryptedValue);
        return $decrypted ? (float)$decrypted : 0.0;
    }

    /**
     * Get the user that owns the goal
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Calculate the progress percentage for this goal
     *
     * @return float
     */
    public function getProgressPercentageAttribute(): float
    {
        if (!$this->target_amount || $this->target_amount <= 0) {
            return 0.0;
        }

        $percentage = ($this->current_amount / $this->target_amount) * 100;
        return min(100.0, max(0.0, $percentage));
    }

    /**
     * Check if the goal has reached a specific milestone
     *
     * @param int $milestone
     * @return bool
     */
    public function hasReachedMilestone(int $milestone): bool
    {
        return $this->progress_percentage >= $milestone;
    }

    /**
     * Update milestone flags based on current progress
     *
     * @return array Array of newly reached milestones
     */
    public function updateMilestones(): array
    {
        $newMilestones = [];
        $progress = $this->progress_percentage;

        // Check 50% milestone
        if ($progress >= 50 && !$this->milestone_50_reached) {
            $this->milestone_50_reached = true;
            $newMilestones[] = 50;
        }

        // Check 100% milestone
        if ($progress >= 100 && !$this->milestone_100_reached) {
            $this->milestone_100_reached = true;
            $this->is_completed = true;
            $newMilestones[] = 100;
        }

        if (!empty($newMilestones)) {
            $this->save();
        }

        return $newMilestones;
    }

    /**
     * Get the remaining amount needed to complete the goal
     *
     * @return float
     */
    public function getRemainingAmountAttribute(): float
    {
        if (!$this->target_amount) {
            return 0.0;
        }

        $remaining = $this->target_amount - $this->current_amount;
        return max(0.0, $remaining);
    }

    /**
     * Check if the goal type is valid
     *
     * @param string $goalType
     * @return bool
     */
    public static function isValidGoalType(string $goalType): bool
    {
        return in_array($goalType, self::GOAL_TYPES);
    }

    /**
     * Get goals by type
     *
     * @param string $goalType
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByType($query, string $goalType)
    {
        return $query->where('goal_type', $goalType);
    }

    /**
     * Get goals for a specific user
     *
     * @param int $userId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Get active (not completed) goals
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('is_completed', false);
    }

    /**
     * Get completed goals
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeCompleted($query)
    {
        return $query->where('is_completed', true);
    }

    /**
     * Order goals by progress percentage (highest first by default)
     *
     * @param string $direction
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOrderByProgress($query, string $direction = 'desc')
    {
        // Since progress is calculated, we need to order by the ratio of current to target
        return $query->selectRaw('*, (CAST(current_amount_encrypted AS DECIMAL) / CAST(target_amount_encrypted AS DECIMAL)) as progress_ratio')
                    ->orderBy('progress_ratio', $direction);
    }

    /**
     * Get goals that have reached a specific milestone
     *
     * @param int $milestone
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeReachedMilestone($query, int $milestone)
    {
        if ($milestone === 50) {
            return $query->where('milestone_50_reached', true);
        } elseif ($milestone === 100) {
            return $query->where('milestone_100_reached', true);
        }

        return $query;
    }
}