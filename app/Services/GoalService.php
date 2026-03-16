<?php

namespace App\Services;

use App\Models\Goal;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Service for handling goal tracking and progress calculations
 * 
 * This service manages goal progress calculations, milestone detection,
 * and goal completion notifications.
 * 
 * Requirements: 7.1, 7.2, 7.3, 7.4, 7.5
 */
class GoalService
{
    /**
     * Milestone percentages
     */
    private const MILESTONE_50 = 50;
    private const MILESTONE_100 = 100;

    /**
     * Calculate progress percentage for a goal
     * 
     * @param float $currentAmount Current saved amount
     * @param float $targetAmount Target goal amount
     * @return float Progress percentage (0-100)
     * 
     * Requirements: 7.4
     */
    public function calculateProgress(float $currentAmount, float $targetAmount): float
    {
        if ($targetAmount <= 0) {
            return 0.0;
        }

        $progress = ($currentAmount / $targetAmount) * 100;
        return min(100.0, max(0.0, round($progress, 2)));
    }

    /**
     * Calculate remaining amount to reach goal
     * 
     * @param float $currentAmount Current saved amount
     * @param float $targetAmount Target goal amount
     * @return float Remaining amount
     */
    public function calculateRemainingAmount(float $currentAmount, float $targetAmount): float
    {
        return max(0.0, $targetAmount - $currentAmount);
    }

    /**
     * Check if a milestone has been reached
     * 
     * @param float $progress Current progress percentage
     * @param int $milestone Milestone percentage (50 or 100)
     * @return bool True if milestone is reached
     * 
     * Requirements: 7.2
     */
    public function isMilestoneReached(float $progress, int $milestone): bool
    {
        return $progress >= $milestone;
    }

    /**
     * Update goal milestones and return newly reached milestones
     * 
     * @param Goal $goal Goal model instance
     * @return array Array of newly reached milestone percentages
     * 
     * Requirements: 7.2, 7.3
     */
    public function updateGoalMilestones(Goal $goal): array
    {
        $newMilestones = [];
        $progress = $goal->progress_percentage;

        // Check 50% milestone
        if (!$goal->milestone_50_reached && $this->isMilestoneReached($progress, self::MILESTONE_50)) {
            $goal->milestone_50_reached = true;
            $newMilestones[] = self::MILESTONE_50;
            
            \Log::info('Goal milestone achieved', [
                'user_id' => $goal->user_id,
                'goal_id' => $goal->id,
                'goal_name' => $goal->name,
                'milestone' => 50,
                'current_amount' => $goal->current_amount,
                'target_amount' => $goal->target_amount
            ]);
        }

        // Check 100% milestone
        if (!$goal->milestone_100_reached && $this->isMilestoneReached($progress, self::MILESTONE_100)) {
            $goal->milestone_100_reached = true;
            $goal->is_completed = true;
            $newMilestones[] = self::MILESTONE_100;
            
            \Log::info('Goal completed', [
                'user_id' => $goal->user_id,
                'goal_id' => $goal->id,
                'goal_name' => $goal->name,
                'milestone' => 100,
                'final_amount' => $goal->current_amount,
                'target_amount' => $goal->target_amount
            ]);
        }

        if (!empty($newMilestones)) {
            $goal->save();
        }

        return $newMilestones;
    }

    /**
     * Get milestone celebrations for a goal
     * 
     * @param Goal $goal Goal model instance
     * @return array Array of milestone celebration data
     * 
     * Requirements: 7.2, 7.3
     */
    public function getMilestoneCelebrations(Goal $goal): array
    {
        $celebrations = [];

        if ($goal->milestone_50_reached) {
            $celebrations[] = [
                'milestone' => 50,
                'title' => 'Halfway There!',
                'message' => sprintf(
                    'Congratulations! You\'re 50%% of the way to your %s goal.',
                    $goal->name
                ),
                'icon' => '🎉',
                'color' => 'orange',
            ];
        }

        if ($goal->milestone_100_reached) {
            $celebrations[] = [
                'milestone' => 100,
                'title' => 'Goal Achieved!',
                'message' => sprintf(
                    'Amazing! You\'ve reached your %s goal of $%s!',
                    $goal->name,
                    number_format($goal->target_amount, 2)
                ),
                'icon' => '🎊',
                'color' => 'green',
            ];
        }

        return $celebrations;
    }

    /**
     * Get goals summary for a user
     * 
     * @param int $userId User ID
     * @return array Summary of user's goals
     * 
     * Requirements: 7.1
     */
    public function getGoalsSummary(int $userId): array
    {
        $goals = Goal::where('user_id', $userId)->get();

        $activeGoals = $goals->where('is_completed', false);
        $completedGoals = $goals->where('is_completed', true);

        $totalTarget = $goals->sum('target_amount');
        $totalSaved = $goals->sum('current_amount');
        $totalRemaining = max(0, $totalTarget - $totalSaved);

        $overallProgress = $totalTarget > 0 
            ? ($totalSaved / $totalTarget) * 100 
            : 0;

        return [
            'total_goals' => $goals->count(),
            'active_goals' => $activeGoals->count(),
            'completed_goals' => $completedGoals->count(),
            'total_target_amount' => round($totalTarget, 2),
            'total_saved_amount' => round($totalSaved, 2),
            'total_remaining_amount' => round($totalRemaining, 2),
            'overall_progress' => round($overallProgress, 2),
        ];
    }

    /**
     * Get active goals for a user ordered by progress
     * 
     * @param int $userId User ID
     * @param string $order Sort order ('asc' or 'desc')
     * @return Collection Collection of Goal models
     */
    public function getActiveGoalsByProgress(int $userId, string $order = 'desc'): Collection
    {
        $goals = Goal::where('user_id', $userId)
            ->where('is_completed', false)
            ->get();

        $sorted = $order === 'desc' 
            ? $goals->sortByDesc(fn($goal) => $goal->progress_percentage)
            : $goals->sortBy(fn($goal) => $goal->progress_percentage);
        
        // Re-index the collection to ensure proper array keys
        return $sorted->values();
    }

    /**
     * Get goals nearing completion (within specified percentage)
     * 
     * @param int $userId User ID
     * @param float $threshold Percentage threshold (default: 10%)
     * @return Collection Goals close to completion
     */
    public function getGoalsNearingCompletion(int $userId, float $threshold = 10.0): Collection
    {
        $goals = Goal::where('user_id', $userId)
            ->where('is_completed', false)
            ->get();

        return $goals->filter(function ($goal) use ($threshold) {
            $progress = $goal->progress_percentage;
            return $progress >= (100 - $threshold) && $progress < 100;
        });
    }

    /**
     * Calculate required monthly savings to reach goal by target date
     * 
     * @param Goal $goal Goal model instance
     * @return float|null Monthly savings required, or null if no target date
     * 
     * Requirements: 7.5
     */
    public function calculateRequiredMonthlySavings(Goal $goal): ?float
    {
        if (!$goal->target_date) {
            return null;
        }

        $now = now();
        $targetDate = $goal->target_date;

        // Check if target date is in the past
        if ($targetDate->isPast()) {
            return null;
        }

        // Calculate months remaining
        $monthsRemaining = $now->diffInMonths($targetDate);

        if ($monthsRemaining <= 0) {
            return null;
        }

        // Calculate remaining amount needed
        $remainingAmount = $goal->remaining_amount;

        // Calculate monthly savings required
        return round($remainingAmount / $monthsRemaining, 2);
    }

    /**
     * Update goal progress with a new contribution
     * 
     * @param Goal $goal Goal model instance
     * @param float $amount Contribution amount
     * @return array Result with new progress and milestones
     */
    public function addContribution(Goal $goal, float $amount): array
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Contribution amount must be positive');
        }

        $previousProgress = $goal->progress_percentage;
        
        // Update current amount
        $goal->current_amount += $amount;
        $goal->save();

        // Check for new milestones
        $newMilestones = $this->updateGoalMilestones($goal);

        \Log::info('Goal contribution added', [
            'user_id' => $goal->user_id,
            'goal_id' => $goal->id,
            'goal_name' => $goal->name,
            'contribution_amount' => $amount,
            'new_progress' => round($goal->progress_percentage, 2),
            'new_milestones' => $newMilestones,
            'is_completed' => $goal->is_completed
        ]);

        return [
            'previous_progress' => round($previousProgress, 2),
            'new_progress' => round($goal->progress_percentage, 2),
            'new_milestones' => $newMilestones,
            'remaining_amount' => round($goal->remaining_amount, 2),
            'is_completed' => $goal->is_completed,
        ];
    }

    /**
     * Create notification data for milestone achievement
     * 
     * @param Goal $goal Goal model instance
     * @param int $milestone Milestone percentage (50 or 100)
     * @return array Notification data
     * 
     * Requirements: 7.3
     */
    public function createMilestoneNotification(Goal $goal, int $milestone): array
    {
        $notifications = [
            50 => [
                'type' => 'milestone_50',
                'title' => 'Halfway to Your Goal!',
                'message' => sprintf(
                    'Great progress! You\'re 50%% of the way to your %s goal. Keep it up!',
                    $goal->name
                ),
                'action' => 'View Goal',
                'action_url' => '/goals/' . $goal->id,
                'icon' => '🎯',
                'priority' => 'medium',
            ],
            100 => [
                'type' => 'goal_completed',
                'title' => 'Goal Achieved! 🎉',
                'message' => sprintf(
                    'Congratulations! You\'ve successfully reached your %s goal of $%s!',
                    $goal->name,
                    number_format($goal->target_amount, 2)
                ),
                'action' => 'Celebrate',
                'action_url' => '/goals/' . $goal->id . '/celebrate',
                'icon' => '🏆',
                'priority' => 'high',
            ],
        ];

        return $notifications[$milestone] ?? [];
    }

    /**
     * Get goal recommendations based on user's financial data
     * 
     * @param int $userId User ID
     * @return array Recommended goals
     */
    public function getGoalRecommendations(int $userId): array
    {
        $user = User::findOrFail($userId);
        $existingGoals = Goal::where('user_id', $userId)->pluck('goal_type')->toArray();

        $recommendations = [];

        // Recommend Emergency Fund if not set
        if (!in_array('emergency_fund', $existingGoals)) {
            $recommendedAmount = $user->liquid_balance * 6; // 6 months expenses
            $recommendations[] = [
                'goal_type' => 'emergency_fund',
                'title' => 'Emergency Fund',
                'description' => 'Build a safety net for unexpected expenses',
                'recommended_amount' => max(5000, $recommendedAmount),
                'priority' => 'high',
            ];
        }

        // Recommend Retirement if not set
        if (!in_array('retirement', $existingGoals)) {
            $recommendations[] = [
                'goal_type' => 'retirement',
                'title' => 'Retirement Savings',
                'description' => 'Secure your financial future',
                'recommended_amount' => 500000,
                'priority' => 'medium',
            ];
        }

        // Recommend New House if not set
        if (!in_array('home_purchase', $existingGoals)) {
            $recommendations[] = [
                'goal_type' => 'home_purchase',
                'title' => 'Home Down Payment',
                'description' => 'Save for your dream home',
                'recommended_amount' => 50000,
                'priority' => 'low',
            ];
        }

        return $recommendations;
    }

    /**
     * Check if goal is on track to meet target date
     * 
     * @param Goal $goal Goal model instance
     * @return array Status information
     */
    public function isGoalOnTrack(Goal $goal): array
    {
        if (!$goal->target_date || $goal->is_completed) {
            return [
                'on_track' => null,
                'status' => $goal->is_completed ? 'completed' : 'no_deadline',
            ];
        }

        $requiredMonthlySavings = $this->calculateRequiredMonthlySavings($goal);

        if ($requiredMonthlySavings === null) {
            return [
                'on_track' => false,
                'status' => 'deadline_passed',
            ];
        }

        // Calculate expected progress based on time elapsed
        $totalMonths = $goal->created_at->diffInMonths($goal->target_date);
        $elapsedMonths = $goal->created_at->diffInMonths(now());
        
        $expectedProgress = $totalMonths > 0 
            ? ($elapsedMonths / $totalMonths) * 100 
            : 0;

        $actualProgress = $goal->progress_percentage;

        return [
            'on_track' => $actualProgress >= $expectedProgress,
            'status' => $actualProgress >= $expectedProgress ? 'on_track' : 'behind',
            'expected_progress' => round($expectedProgress, 2),
            'actual_progress' => round($actualProgress, 2),
            'required_monthly_savings' => $requiredMonthlySavings,
        ];
    }

    /**
     * Get supported milestone percentages
     * 
     * @return array Milestone percentages
     */
    public function getSupportedMilestones(): array
    {
        return [self::MILESTONE_50, self::MILESTONE_100];
    }
}