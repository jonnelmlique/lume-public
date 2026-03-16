<?php

namespace App\Services;

use App\Models\User;
use App\Models\Transaction;
use App\Models\CryptoHolding;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * DashboardService
 * 
 * Handles dashboard business logic including Glow Metric calculations,
 * quick summaries, and recent activity aggregation.
 * 
 * Requirements: 3.1, 3.2, 3.3, 3.4, 3.5
 */
class DashboardService
{
    /**
     * Calculate all-time net flow (Glow Metric)
     * 
     * Net flow = (Savings + Investments) - Spending for all transactions
     * 
     * Requirements: 3.1, 3.4, 3.5
     * 
     * @param int $userId User ID
     * @return array Net flow data with amount and status
     */
    public function calculateGlowMetric(int $userId): array
    {
        $transactions = Transaction::where('user_id', $userId)->get();

        // Only count spending from liquid_balance or other sources
        // Spending from savings/investment is already represented by withdrawal transactions
        $spendingForNetFlow = $transactions
            ->where('category', 'spending')
            ->filter(function($t) {
                return in_array($t->source, ['liquid_balance', 'other', null], true);
            })
            ->sum('amount');
        
        // For display purposes, show all spending
        $totalSpending = $transactions->where('category', 'spending')->sum('amount');
        
        $savings = $transactions->where('category', 'savings')->sum('amount');
        $investment = $transactions->where('category', 'investment')->sum('amount');
        $payroll = $transactions->where('category', 'payroll')->sum('amount');

        $netFlow = ($savings + $investment + $payroll) - $spendingForNetFlow;

        \Log::info('Glow metric calculated', [
            'user_id' => $userId,
            'net_flow' => round($netFlow, 2),
            'status' => $netFlow >= 0 ? 'positive' : 'negative',
            'spending_for_netflow' => round($spendingForNetFlow, 2),
            'total_spending' => round($totalSpending, 2),
            'spending_breakdown' => [
                'all_spending' => $transactions->where('category', 'spending')->sum('amount'),
                'from_liquid_balance' => $transactions->where('category', 'spending')->where('source', 'liquid_balance')->sum('amount'),
                'from_savings' => $transactions->where('category', 'spending')->where('source', 'savings')->sum('amount'),
                'from_investment' => $transactions->where('category', 'spending')->where('source', 'investment')->sum('amount'),
                'from_other' => $transactions->where('category', 'spending')->where('source', 'other')->sum('amount'),
                'source_null' => $transactions->where('category', 'spending')->whereNull('source')->sum('amount'),
            ],
            'savings' => round($savings, 2),
            'investment' => round($investment, 2),
            'payroll' => round($payroll, 2),
        ]);

        return [
            'net_flow' => round($netFlow, 2),
            'status' => $netFlow >= 0 ? 'positive' : 'negative',
            'spending' => round($totalSpending, 2),
            'savings' => round($savings, 2),
            'investment' => round($investment, 2),
            'payroll' => round($payroll, 2),
        ];
    }

    /**
     * Get quick summary statistics for all-time
     * 
     * Returns three numbers: total saved, total spent, total invested
     * 
     * Requirements: 3.2
     * 
     * @param int $userId User ID
     * @return array Summary statistics
     */
    public function getQuickSummary(int $userId): array
    {
        $transactions = Transaction::where('user_id', $userId)->get();

        // Show total spending for display purposes
        $totalSpending = $transactions->where('category', 'spending')->sum('amount');

        return [
            'saved' => round($transactions->where('category', 'savings')->sum('amount'), 2),
            'spent' => round($totalSpending, 2),
            'invested' => round($transactions->where('category', 'investment')->sum('amount'), 2),
        ];
    }

    /**
     * Get recent activity (last 3-5 transactions)
     * 
     * Requirements: 3.3
     * 
     * @param int $userId User ID
     * @param int $limit Number of transactions to return (default 5)
     * @return Collection Recent transactions
     */
    public function getRecentActivity(int $userId, int $limit = 5): Collection
    {
        return Transaction::where('user_id', $userId)
            ->whereNull('parent_transaction_id')
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($transaction) {
                // Simplify transfer descriptions
                $description = $transaction->description;
                if (stripos($description, 'transfer') !== false && 
                    (stripos($description, '(From') !== false || stripos($description, '(To') !== false)) {
                    $description = 'Transfer';
                }
                
                // Use absolute value for payroll transactions
                $amount = ($transaction->category === 'payroll') ? abs($transaction->amount) : $transaction->amount;
                
                return [
                    'id' => $transaction->id,
                    'date' => $transaction->transaction_date->format('M d, Y'),
                    'amount' => $amount,
                    'category' => $transaction->category,
                    'source' => $transaction->source,
                    'description' => $description,
                    'formatted_amount' => '$' . number_format($amount, 2),
                ];
            });
    }

    /**
     * Get total crypto holdings value
     * 
     * @param int $userId User ID
     * @return float Total crypto value
     */
    public function getTotalCryptoValue(int $userId): float
    {
        $holdings = CryptoHolding::where('user_id', $userId)->get();
        return round($holdings->sum(function($holding) {
            return $holding->total_value;
        }), 2);
    }

    /**
     * Get complete dashboard data
     * 
     * Aggregates all dashboard data in a single call
     * 
     * @param int $userId User ID
     * @return array Complete dashboard data
     */
    public function getDashboardData(int $userId): array
    {
        \Log::info('Dashboard data calculated', [
            'user_id' => $userId
        ]);
        
        return [
            'glow_metric' => $this->calculateGlowMetric($userId),
            'quick_summary' => $this->getQuickSummary($userId),
            'recent_activity' => $this->getRecentActivity($userId),
            'crypto_total' => $this->getTotalCryptoValue($userId),
        ];
    }

    /**
     * Calculate net flow for a specific month
     * 
     * @param int $userId User ID
     * @param Carbon $month Month to calculate for
     * @return float Net flow amount
     */
    public function calculateMonthlyNetFlow(int $userId, Carbon $month): float
    {
        $startOfMonth = $month->copy()->startOfMonth();
        $endOfMonth = $month->copy()->endOfMonth();

        $transactions = Transaction::where('user_id', $userId)
            ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->get();

        // Only count spending from liquid_balance or other sources
        $spending = $transactions
            ->where('category', 'spending')
            ->filter(function($t) {
                return in_array($t->source, ['liquid_balance', 'other', null], true);
            })
            ->sum('amount');
        $savings = $transactions->where('category', 'savings')->sum('amount');
        $investment = $transactions->where('category', 'investment')->sum('amount');

        return round(($savings + $investment) - $spending, 2);
    }

    /**
     * Get historical net flow data for charts
     * 
     * @param int $userId User ID
     * @param int $months Number of months to retrieve
     * @return array Historical net flow data
     */
    public function getHistoricalNetFlow(int $userId, int $months = 6): array
    {
        $data = [];
        
        for ($i = $months - 1; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $netFlow = $this->calculateMonthlyNetFlow($userId, $month);
            
            $data[] = [
                'month' => $month->format('M Y'),
                'net_flow' => $netFlow,
                'status' => $netFlow >= 0 ? 'positive' : 'negative',
            ];
        }

        return $data;
    }
}
