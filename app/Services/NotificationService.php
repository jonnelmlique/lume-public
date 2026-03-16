<?php

namespace App\Services;

use App\Models\User;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * NotificationService
 * 
 * Handles notification generation, delivery, and preference management.
 * Generates weekly investment analysis and sends relevant notifications.
 */
class NotificationService
{
    /**
     * Generate weekly investment analysis for a user
     * 
     * @param User $user
     * @return array
     */
    public function generateWeeklyAnalysis(User $user): array
    {
        $currentWeekStart = Carbon::now()->startOfWeek();
        $previousWeekStart = Carbon::now()->subWeek()->startOfWeek();
        $previousWeekEnd = Carbon::now()->subWeek()->endOfWeek();

        // Get transactions for current and previous week
        $currentWeekTransactions = $this->getWeekTransactions($user, $currentWeekStart, Carbon::now());
        $previousWeekTransactions = $this->getWeekTransactions($user, $previousWeekStart, $previousWeekEnd);

        // Calculate metrics
        $currentInvestments = $this->calculateInvestments($currentWeekTransactions);
        $previousInvestments = $this->calculateInvestments($previousWeekTransactions);
        
        $currentSpending = $this->calculateSpending($currentWeekTransactions);
        $previousSpending = $this->calculateSpending($previousWeekTransactions);
        
        $currentSavings = $this->calculateSavings($currentWeekTransactions);
        $previousSavings = $this->calculateSavings($previousWeekTransactions);

        // Calculate percentage changes
        $investmentChange = $this->calculatePercentageChange($previousInvestments, $currentInvestments);
        $spendingChange = $this->calculatePercentageChange($previousSpending, $currentSpending);
        $savingsChange = $this->calculatePercentageChange($previousSavings, $currentSavings);

        // Calculate net flow
        $currentNetFlow = ($currentSavings + $currentInvestments) - $currentSpending;
        $previousNetFlow = ($previousSavings + $previousInvestments) - $previousSpending;
        $netFlowChange = $currentNetFlow - $previousNetFlow;

        return [
            'week_ending' => Carbon::now()->endOfWeek()->toDateString(),
            'current_week' => [
                'investments' => $currentInvestments,
                'spending' => $currentSpending,
                'savings' => $currentSavings,
                'net_flow' => $currentNetFlow,
            ],
            'previous_week' => [
                'investments' => $previousInvestments,
                'spending' => $previousSpending,
                'savings' => $previousSavings,
                'net_flow' => $previousNetFlow,
            ],
            'changes' => [
                'investment_change' => $investmentChange,
                'spending_change' => $spendingChange,
                'savings_change' => $savingsChange,
                'net_flow_change' => $netFlowChange,
            ],
            'insights' => $this->generateInsights(
                $investmentChange,
                $spendingChange,
                $savingsChange,
                $netFlowChange
            ),
        ];
    }

    /**
     * Get transactions for a specific week
     * 
     * @param User $user
     * @param Carbon $startDate
     * @param Carbon $endDate
     * @return Collection
     */
    protected function getWeekTransactions(User $user, Carbon $startDate, Carbon $endDate): Collection
    {
        return Transaction::where('user_id', $user->id)
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->get();
    }

    /**
     * Calculate total investments from transactions
     * 
     * @param Collection $transactions
     * @return float
     */
    protected function calculateInvestments(Collection $transactions): float
    {
        return $transactions
            ->where('category', 'investment')
            ->sum('amount');
    }

    /**
     * Calculate total spending from transactions
     * 
     * @param Collection $transactions
     * @return float
     */
    protected function calculateSpending(Collection $transactions): float
    {
        // Only count spending from liquid_balance or other sources
        // Spending from savings/investment is already represented by withdrawal transactions
        return $transactions
            ->where('category', 'spending')
            ->filter(function($t) {
                return in_array($t->source, ['liquid_balance', 'other', null], true);
            })
            ->sum('amount');
    }

    /**
     * Calculate total savings from transactions
     * 
     * @param Collection $transactions
     * @return float
     */
    protected function calculateSavings(Collection $transactions): float
    {
        return $transactions
            ->where('category', 'savings')
            ->sum('amount');
    }

    /**
     * Calculate percentage change between two values
     * 
     * @param float $oldValue
     * @param float $newValue
     * @return float
     */
    protected function calculatePercentageChange(float $oldValue, float $newValue): float
    {
        if ($oldValue == 0) {
            return $newValue > 0 ? 100.0 : 0.0;
        }

        return (($newValue - $oldValue) / $oldValue) * 100;
    }

    /**
     * Generate insights based on weekly changes
     * 
     * @param float $investmentChange
     * @param float $spendingChange
     * @param float $savingsChange
     * @param float $netFlowChange
     * @return array
     */
    protected function generateInsights(
        float $investmentChange,
        float $spendingChange,
        float $savingsChange,
        float $netFlowChange
    ): array {
        $insights = [];

        // Investment insights
        if ($investmentChange > 10) {
            $insights[] = [
                'type' => 'positive',
                'category' => 'investment',
                'message' => sprintf(
                    'Great job! Your investment activity increased by %.1f%% this week.',
                    $investmentChange
                ),
            ];
        } elseif ($investmentChange < -10) {
            $insights[] = [
                'type' => 'attention',
                'category' => 'investment',
                'message' => sprintf(
                    'Investment activity decreased by %.1f%% this week. Consider reviewing your investment goals.',
                    abs($investmentChange)
                ),
            ];
        }

        // Spending insights
        if ($spendingChange > 20) {
            $insights[] = [
                'type' => 'attention',
                'category' => 'spending',
                'message' => sprintf(
                    'Your spending increased by %.1f%% this week. Review your expenses to stay on track.',
                    $spendingChange
                ),
            ];
        } elseif ($spendingChange < -10) {
            $insights[] = [
                'type' => 'positive',
                'category' => 'spending',
                'message' => sprintf(
                    'Excellent! You reduced spending by %.1f%% this week.',
                    abs($spendingChange)
                ),
            ];
        }

        // Savings insights
        if ($savingsChange > 15) {
            $insights[] = [
                'type' => 'positive',
                'category' => 'savings',
                'message' => sprintf(
                    'Outstanding! Your savings increased by %.1f%% this week.',
                    $savingsChange
                ),
            ];
        }

        // Net flow insights
        if ($netFlowChange > 0) {
            $insights[] = [
                'type' => 'positive',
                'category' => 'net_flow',
                'message' => sprintf(
                    'Your net flow improved by $%.2f this week. Keep up the great work!',
                    $netFlowChange
                ),
            ];
        } elseif ($netFlowChange < 0) {
            $insights[] = [
                'type' => 'attention',
                'category' => 'net_flow',
                'message' => sprintf(
                    'Your net flow decreased by $%.2f this week. Consider adjusting your budget.',
                    abs($netFlowChange)
                ),
            ];
        }

        // Default message if no insights
        if (empty($insights)) {
            $insights[] = [
                'type' => 'neutral',
                'category' => 'general',
                'message' => 'Your financial activity this week is similar to last week. Stay consistent!',
            ];
        }

        return $insights;
    }

    /**
     * Check if user should receive notifications based on preferences
     * 
     * @param User $user
     * @param string $notificationType
     * @return bool
     */
    public function shouldNotify(User $user, string $notificationType): bool
    {
        $preferences = $user->notification_preferences ?? [];

        // Default to true if no preferences set
        if (empty($preferences)) {
            return true;
        }

        // Check specific notification type preference
        return $preferences[$notificationType] ?? true;
    }

    /**
     * Update user notification preferences
     * 
     * @param User $user
     * @param array $preferences
     * @return bool
     */
    public function updatePreferences(User $user, array $preferences): bool
    {
        $validTypes = ['weekly_analysis', 'goal_milestones', 'spending_alerts', 'investment_updates'];
        
        // Validate preference types
        foreach (array_keys($preferences) as $type) {
            if (!in_array($type, $validTypes)) {
                return false;
            }
        }

        // Merge with existing preferences
        $currentPreferences = $user->notification_preferences ?? [];
        $user->notification_preferences = array_merge($currentPreferences, $preferences);
        
        $saved = $user->save();
        
        if ($saved) {
            \Log::info('Notification preferences updated', [
                'user_id' => $user->id,
                'updated_preferences' => $preferences
            ]);
        }
        
        return $saved;
    }

    /**
     * Get user notification preferences
     * 
     * @param User $user
     * @return array
     */
    public function getPreferences(User $user): array
    {
        return $user->notification_preferences ?? [
            'weekly_analysis' => true,
            'goal_milestones' => true,
            'spending_alerts' => true,
            'investment_updates' => true,
        ];
    }

    /**
     * Send weekly analysis notification to user
     * 
     * @param User $user
     * @return array|null
     */
    public function sendWeeklyAnalysis(User $user): ?array
    {
        // Check if user wants weekly analysis notifications
        if (!$this->shouldNotify($user, 'weekly_analysis')) {
            return null;
        }

        $analysis = $this->generateWeeklyAnalysis($user);
        
        \Log::info('Weekly analysis notification sent', [
            'user_id' => $user->id,
            'week_ending' => $analysis['week_ending'],
            'net_flow_change' => $analysis['changes']['net_flow_change'],
            'insights_count' => count($analysis['insights'])
        ]);
        
        // In a real application, this would send via email, push notification, etc.
        // For now, we return the notification data
        return [
            'user_id' => $user->id,
            'type' => 'weekly_analysis',
            'title' => 'Your Weekly Financial Summary',
            'message' => $this->formatWeeklyMessage($analysis),
            'data' => $analysis,
            'sent_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    /**
     * Format weekly analysis into a readable message
     * 
     * @param array $analysis
     * @return string
     */
    protected function formatWeeklyMessage(array $analysis): string
    {
        $message = "Week Ending " . Carbon::parse($analysis['week_ending'])->format('M d, Y') . "\n\n";
        
        $changes = $analysis['changes'];
        
        if ($changes['investment_change'] != 0) {
            $direction = $changes['investment_change'] > 0 ? 'increased' : 'decreased';
            $message .= sprintf(
                "Investments %s by %.1f%%\n",
                $direction,
                abs($changes['investment_change'])
            );
        }
        
        // Add first insight if available
        if (!empty($analysis['insights'])) {
            $message .= "\n" . $analysis['insights'][0]['message'];
        }
        
        return $message;
    }

    /**
     * Send notification for goal milestone achievement
     * 
     * @param User $user
     * @param string $goalType
     * @param float $percentage
     * @return array|null
     */
    public function sendGoalMilestone(User $user, string $goalType, float $percentage): ?array
    {
        if (!$this->shouldNotify($user, 'goal_milestones')) {
            return null;
        }

        $emoji = $percentage >= 100 ? '🎉' : '🎯';
        $title = $percentage >= 100 ? 'Goal Completed!' : 'Milestone Reached!';
        
        return [
            'user_id' => $user->id,
            'type' => 'goal_milestone',
            'title' => $title,
            'message' => sprintf(
                '%s You\'ve reached %.0f%% of your %s goal!',
                $emoji,
                $percentage,
                ucwords(str_replace('_', ' ', $goalType))
            ),
            'data' => [
                'goal_type' => $goalType,
                'percentage' => $percentage,
            ],
            'sent_at' => Carbon::now()->toDateTimeString(),
        ];
    }
}
