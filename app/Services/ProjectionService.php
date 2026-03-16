<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Service for handling financial growth projections and compound interest calculations
 * 
 * This service manages compound interest calculations, portfolio breakdown analysis,
 * and real-time projection updates.
 * 
 * Requirements: 6.1, 6.2, 6.3, 6.4
 */
class ProjectionService
{
    /**
     * Default annual interest rate (7% as decimal)
     */
    private const DEFAULT_ANNUAL_RATE = 0.07;

    /**
     * Default projection periods in years
     */
    private const DEFAULT_PROJECTION_YEARS = [5, 10, 20];

    /**
     * Investment subcategories for portfolio breakdown
     */
    private const INVESTMENT_TYPES = [
        'stocks' => 'Stocks',
        'bonds' => 'Bonds',
        'real_estate' => 'Real Estate',
        'crypto' => 'Cryptocurrency',
        'mutual_funds' => 'Mutual Funds',
        'etf' => 'ETF',
        'other' => 'Other Investments',
    ];

    /**
     * Calculate compound interest projections for multiple time periods
     * 
     * Formula: A = P(1 + r/n)^(nt) + PMT × [((1 + r/n)^(nt) - 1) / (r/n)]
     * Where:
     * - A = Final amount
     * - P = Principal (initial investment)
     * - PMT = Monthly contribution
     * - r = Annual interest rate (as decimal)
     * - n = Compounding frequency per year (12 for monthly)
     * - t = Time in years
     * 
     * @param float $principal Initial investment amount
     * @param float $monthlyContribution Monthly contribution amount
     * @param float $annualRate Annual interest rate (as decimal, e.g., 0.07 for 7%)
     * @param array $years Array of years to project (e.g., [5, 10, 20])
     * @return array Projection results for each time period
     * 
     * Requirements: 6.1, 6.4
     */
    public function calculateProjections(
        float $principal,
        float $monthlyContribution = 0.0,
        float $annualRate = self::DEFAULT_ANNUAL_RATE,
        array $years = self::DEFAULT_PROJECTION_YEARS
    ): array {
        // Validate inputs
        if ($principal < 0 || $monthlyContribution < 0 || $annualRate < 0) {
            throw new \InvalidArgumentException('Principal, monthly contribution, and annual rate must be non-negative');
        }

        $projections = [];
        $compoundingFrequency = 12; // Monthly compounding

        foreach ($years as $timeInYears) {
            if ($timeInYears <= 0) {
                continue; // Skip invalid time periods
            }

            // Calculate compound interest on principal
            $principalGrowth = $principal * pow(
                (1 + $annualRate / $compoundingFrequency),
                $compoundingFrequency * $timeInYears
            );

            // Calculate future value of monthly contributions (annuity)
            $contributionGrowth = 0;
            if ($monthlyContribution > 0 && $annualRate > 0) {
                $monthlyRate = $annualRate / $compoundingFrequency;
                $totalPeriods = $compoundingFrequency * $timeInYears;
                $contributionGrowth = $monthlyContribution * (
                    (pow(1 + $monthlyRate, $totalPeriods) - 1) / $monthlyRate
                );
            } elseif ($monthlyContribution > 0) {
                // If no interest, just multiply contributions by periods
                $contributionGrowth = $monthlyContribution * $compoundingFrequency * $timeInYears;
            }

            $finalAmount = $principalGrowth + $contributionGrowth;
            $totalContributed = $principal + ($monthlyContribution * $compoundingFrequency * $timeInYears);
            $interestEarned = $finalAmount - $totalContributed;

            $projections[] = [
                'years' => $timeInYears,
                'final_amount' => round($finalAmount, 2),
                'total_contributed' => round($totalContributed, 2),
                'interest_earned' => round($interestEarned, 2),
                'return_on_investment' => $totalContributed > 0 
                    ? round(($interestEarned / $totalContributed) * 100, 2) 
                    : 0,
            ];
        }

        return $projections;
    }

    /**
     * Calculate portfolio breakdown by investment type
     * 
     * Analyzes all investment transactions and groups them by subcategory
     * to show the percentage distribution of the investment portfolio.
     * 
     * @param int $userId User ID
     * @return array Portfolio allocation percentages and amounts
     * 
     * Requirements: 6.2
     */
    public function calculatePortfolioBreakdown(int $userId): array
    {
        // Get all investment transactions for the user
        $investments = Transaction::where('user_id', $userId)
            ->where('category', 'investment')
            ->get();

        if ($investments->isEmpty()) {
            return [
                'total_invested' => 0,
                'breakdown' => [],
                'chart_data' => [],
            ];
        }

        // Calculate total invested amount
        $totalInvested = $investments->sum('amount');

        // Group investments by description patterns to infer type
        $breakdown = $this->groupInvestmentsByType($investments);

        // Calculate percentages
        $chartData = [];
        foreach ($breakdown as $type => $amount) {
            $percentage = $totalInvested > 0 ? ($amount / $totalInvested) * 100 : 0;
            $chartData[] = [
                'type' => self::INVESTMENT_TYPES[$type] ?? ucfirst($type),
                'amount' => round($amount, 2),
                'percentage' => round($percentage, 2),
            ];
        }

        // Sort by percentage descending
        usort($chartData, fn($a, $b) => $b['percentage'] <=> $a['percentage']);

        return [
            'total_invested' => round($totalInvested, 2),
            'breakdown' => $breakdown,
            'chart_data' => $chartData,
        ];
    }

    /**
     * Get real-time projections based on user's current investment portfolio
     * 
     * Uses actual user data to calculate personalized projections.
     * 
     * @param int $userId User ID
     * @param float|null $monthlyContribution Expected monthly contribution
     * @param float|null $annualRate Expected annual return rate
     * @return array Projection results
     * 
     * Requirements: 6.3, 6.4
     */
    public function getUserProjections(
        int $userId,
        ?float $monthlyContribution = null,
        ?float $annualRate = null
    ): array {
        $user = User::findOrFail($userId);

        // Get current investment total as principal
        $principal = $this->getCurrentInvestmentBalance($userId);

        // Use provided values or estimate from historical data
        $estimatedMonthlyContribution = $monthlyContribution ?? $this->estimateMonthlyContribution($userId);
        $estimatedAnnualRate = $annualRate ?? self::DEFAULT_ANNUAL_RATE;

        \Log::info('User projections calculated', [
            'user_id' => $userId,
            'principal' => $principal,
            'monthly_contribution' => $estimatedMonthlyContribution,
            'annual_rate' => $estimatedAnnualRate
        ]);

        return $this->calculateProjections(
            $principal,
            $estimatedMonthlyContribution,
            $estimatedAnnualRate
        );
    }

    /**
     * Calculate year-by-year growth projection for charting
     * 
     * Provides detailed data points for visualization.
     * 
     * @param float $principal Initial investment
     * @param float $monthlyContribution Monthly contribution
     * @param float $annualRate Annual interest rate
     * @param int $maxYears Maximum years to project
     * @return array Year-by-year projection data
     * 
     * Requirements: 6.1, 6.5
     */
    public function calculateYearlyGrowth(
        float $principal,
        float $monthlyContribution = 0.0,
        float $annualRate = self::DEFAULT_ANNUAL_RATE,
        int $maxYears = 20
    ): array {
        $yearlyData = [];
        $compoundingFrequency = 12;

        for ($year = 0; $year <= $maxYears; $year++) {
            if ($year === 0) {
                $yearlyData[] = [
                    'year' => 0,
                    'total_value' => round($principal, 2),
                    'amount' => round($principal, 2),
                    'principal' => round($principal, 2),
                    'contributions' => 0,
                    'interest_earned' => 0
                ];
                continue;
            }

            // Calculate for this specific year
            $principalGrowth = $principal * pow(
                (1 + $annualRate / $compoundingFrequency),
                $compoundingFrequency * $year
            );

            $contributionGrowth = 0;
            if ($monthlyContribution > 0 && $annualRate > 0) {
                $monthlyRate = $annualRate / $compoundingFrequency;
                $totalPeriods = $compoundingFrequency * $year;
                $contributionGrowth = $monthlyContribution * (
                    (pow(1 + $monthlyRate, $totalPeriods) - 1) / $monthlyRate
                );
            } elseif ($monthlyContribution > 0) {
                $contributionGrowth = $monthlyContribution * $compoundingFrequency * $year;
            }
            
            $totalValue = $principalGrowth + $contributionGrowth;
            $totalContributions = $monthlyContribution * $compoundingFrequency * $year;
            $interestEarned = $totalValue - $principal - $totalContributions;

            $yearlyData[] = [
                'year' => $year,
                'total_value' => round($totalValue, 2),
                'amount' => round($totalValue, 2),
                'principal' => round($principal, 2),
                'contributions' => round($totalContributions, 2),
                'interest_earned' => round($interestEarned, 2)
            ];
        }

        return $yearlyData;
    }

    /**
     * Get current investment balance for a user
     * 
     * @param int $userId User ID
     * @return float Current investment total
     */
    private function getCurrentInvestmentBalance(int $userId): float
    {
        return Transaction::where('user_id', $userId)
            ->where('category', 'investment')
            ->get()
            ->sum('amount');
    }

    /**
     * Estimate monthly contribution based on historical data
     * 
     * @param int $userId User ID
     * @return float Estimated monthly contribution
     */
    private function estimateMonthlyContribution(int $userId): float
    {
        // Get all investment transactions
        $investments = Transaction::where('user_id', $userId)
            ->where('category', 'investment')
            ->orderBy('transaction_date', 'asc')
            ->get();

        if ($investments->isEmpty()) {
            return 0;
        }

        // If only one transaction, cannot estimate monthly contribution
        if ($investments->count() === 1) {
            return 0;
        }

        // Calculate date range for all investments
        $firstDate = $investments->first()->transaction_date;
        $lastDate = $investments->last()->transaction_date;
        
        // Calculate months between first and last investment
        $monthsDiff = $firstDate->diffInMonths($lastDate);
        
        // Need at least 1 month difference
        if ($monthsDiff < 1) {
            return 0;
        }

        // Calculate total invested amount
        $totalInvested = $investments->sum('amount');
        
        // Calculate average monthly contribution
        return $totalInvested / ($monthsDiff + 1);
    }

    /**
     * Group investments by type based on description patterns
     * 
     * @param Collection $investments Investment transactions
     * @return array Grouped investments by type
     */
    private function groupInvestmentsByType(Collection $investments): array
    {
        $grouped = [
            'stocks' => 0,
            'bonds' => 0,
            'real_estate' => 0,
            'crypto' => 0,
            'mutual_funds' => 0,
            'etf' => 0,
            'other' => 0,
        ];

        foreach ($investments as $investment) {
            $description = strtolower($investment->description ?? '');
            $type = 'other'; // Default

            // Pattern matching to determine investment type
            if (str_contains($description, 'stock') || str_contains($description, 'share')) {
                $type = 'stocks';
            } elseif (str_contains($description, 'bond')) {
                $type = 'bonds';
            } elseif (str_contains($description, 'real estate') || str_contains($description, 'property') || str_contains($description, 'reit')) {
                $type = 'real_estate';
            } elseif (str_contains($description, 'crypto') || str_contains($description, 'bitcoin') || str_contains($description, 'ethereum')) {
                $type = 'crypto';
            } elseif (str_contains($description, 'mutual fund') || str_contains($description, 'fund')) {
                $type = 'mutual_funds';
            } elseif (str_contains($description, 'etf') || str_contains($description, 'index')) {
                $type = 'etf';
            }

            $grouped[$type] += $investment->amount;
        }

        // Remove zero-value types
        return array_filter($grouped, fn($amount) => $amount > 0);
    }

    /**
     * Get projection periods configuration
     * 
     * @return array Default projection periods
     */
    public function getDefaultProjectionYears(): array
    {
        return self::DEFAULT_PROJECTION_YEARS;
    }

    /**
     * Get supported investment types
     * 
     * @return array Investment types mapping
     */
    public function getInvestmentTypes(): array
    {
        return self::INVESTMENT_TYPES;
    }

    /**
     * Calculate Return on Investment (ROI)
     * 
     * @param float $initialInvestment Initial investment amount
     * @param float $finalValue Final value
     * @return float ROI percentage
     */
    public function calculateROI(float $initialInvestment, float $finalValue): float
    {
        if ($initialInvestment == 0) {
            return 0;
        }

        return (($finalValue - $initialInvestment) / $initialInvestment) * 100;
    }
}