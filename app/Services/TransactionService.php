<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

/**
 * Service for handling transaction-related business logic
 * 
 * This service manages transaction validation, categorization, net flow calculations,
 * and transaction filtering/search functionality.
 * 
 * Requirements: 4.2, 4.3, 4.5, 5.2, 5.3
 */
class TransactionService
{
    private EncryptionService $encryptionService;

    public function __construct(EncryptionService $encryptionService)
    {
        $this->encryptionService = $encryptionService;
    }

    /**
     * Validate transaction input data
     * 
     * Requirements: 4.2, 4.5 - Transaction validation with positive amounts and required category
     * 
     * @param array $data Transaction data to validate
     * @return array Validation results with 'valid' boolean and 'errors' array
     */
    public function validateTransaction(array $data): array
    {
        $validator = Validator::make($data, [
            'amount' => [
                'required',
                'numeric',
                'min:0.01', // Must be positive
                'max:999999999.99' // Reasonable upper limit
            ],
            'category' => [
                'required',
                'string',
                Rule::in(Transaction::CATEGORIES)
            ],
            'description' => [
                'nullable',
                'string',
                'max:500'
            ],
            'transaction_date' => [
                'nullable',
                'date',
                'before_or_equal:today'
            ],
            'currency' => [
                'nullable',
                'string',
                'size:3'
            ],
            'user_id' => [
                'required',
                'integer',
                'exists:users,id'
            ]
        ]);

        if ($validator->fails()) {
            return [
                'valid' => false,
                'errors' => $validator->errors()->toArray()
            ];
        }

        return [
            'valid' => true,
            'errors' => []
        ];
    }

    /**
     * Process and create a new transaction
     * 
     * Requirements: 4.3 - Transaction categorization and processing
     * 
     * @param array $data Validated transaction data
     * @return Transaction Created transaction
     * @throws \InvalidArgumentException If data is invalid
     */
    public function createTransaction(array $data): Transaction
    {
        $validation = $this->validateTransaction($data);
        
        if (!$validation['valid']) {
            throw new \InvalidArgumentException('Invalid transaction data: ' . json_encode($validation['errors']));
        }

        // Set default values
        $data['transaction_date'] = $data['transaction_date'] ?? now();
        $data['currency'] = $data['currency'] ?? 'USD';

        $transaction = Transaction::create($data);
        
        \Log::info('Transaction created successfully', [
            'user_id' => $data['user_id'],
            'transaction_id' => $transaction->id,
            'amount' => $transaction->amount,
            'category' => $transaction->category,
            'date' => $transaction->transaction_date->toDateString()
        ]);
        
        return $transaction;
    }

    /**
     * Calculate net flow for a given period
     * 
     * Requirements: 3.2 - Dashboard summary calculations (saved, spent, invested)
     * Requirements: 3.4, 3.5 - Net flow visual indicators
     * 
     * @param int $userId User ID
     * @param string $period Period for calculation (month, year, week)
     * @param Carbon|null $date Specific date for period calculation (defaults to now)
     * @return array Net flow data with breakdown by category
     */
    public function calculateNetFlow(int $userId, string $period = 'month', ?Carbon $date = null): array
    {
        $date = $date ?? now();
        $dateRange = $this->getDateRangeForPeriod($period, $date);
        
        $transactions = Transaction::forUser($userId)
            ->dateRange($dateRange['start'], $dateRange['end'])
            ->get();

        $summary = [
            'total_spent' => 0.0,
            'total_saved' => 0.0,
            'total_invested' => 0.0,
            'net_flow' => 0.0,
            'period' => $period,
            'start_date' => $dateRange['start'],
            'end_date' => $dateRange['end']
        ];

        foreach ($transactions as $transaction) {
            $amount = $transaction->amount ?? 0.0;
            
            switch ($transaction->category) {
                case 'spending':
                    // Only count spending from liquid_balance or other sources
                    if (in_array($transaction->source, ['liquid_balance', 'other', null])) {
                        $summary['total_spent'] += $amount;
                    }
                    break;
                case 'savings':
                    $summary['total_saved'] += $amount;
                    break;
                case 'investment':
                    $summary['total_invested'] += $amount;
                    break;
            }
        }

        // Net flow = savings + investments - spending
        $summary['net_flow'] = $summary['total_saved'] + $summary['total_invested'] - $summary['total_spent'];

        return $summary;
    }

    /**
     * Get recent transactions for a user
     * 
     * Requirements: 3.3 - Recent activity display (last 3-5 transactions)
     * 
     * @param int $userId User ID
     * @param int $limit Number of transactions to retrieve (default 5)
     * @return Collection Recent transactions
     */
    public function getRecentTransactions(int $userId, int $limit = 5): Collection
    {
        return Transaction::forUser($userId)
            ->orderByDate('desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Filter transactions by category
     * 
     * Requirements: 5.2 - Transaction filtering by category
     * 
     * @param int $userId User ID
     * @param string $category Category to filter by
     * @param string $sortBy Sort field (default: transaction_date)
     * @param string $sortDirection Sort direction (default: desc)
     * @return Collection Filtered transactions
     */
    public function filterTransactionsByCategory(
        int $userId, 
        string $category, 
        string $sortBy = 'transaction_date', 
        string $sortDirection = 'desc'
    ): Collection {
        if (!Transaction::isValidCategory($category)) {
            throw new \InvalidArgumentException("Invalid category: {$category}");
        }

        return Transaction::forUser($userId)
            ->byCategory($category)
            ->orderBy($sortBy, $sortDirection)
            ->get();
    }

    /**
     * Search transactions by description or amount
     * 
     * Requirements: 5.3 - Transaction search functionality
     * 
     * @param int $userId User ID
     * @param string $searchTerm Search term
     * @param string $sortBy Sort field (default: transaction_date)
     * @param string $sortDirection Sort direction (default: desc)
     * @return Collection Matching transactions
     */
    public function searchTransactions(
        int $userId, 
        string $searchTerm, 
        string $sortBy = 'transaction_date', 
        string $sortDirection = 'desc'
    ): Collection {
        $transactions = Transaction::forUser($userId)->get();
        $matchingTransactions = collect();

        foreach ($transactions as $transaction) {
            // Search in description (decrypted)
            $description = $transaction->description ?? '';
            $amount = $transaction->amount ?? 0;
            $category = $transaction->category ?? '';

            // Check if search term matches description, amount, or category
            if (
                stripos($description, $searchTerm) !== false ||
                stripos((string)$amount, $searchTerm) !== false ||
                stripos($category, $searchTerm) !== false
            ) {
                $matchingTransactions->push($transaction);
            }
        }

        // Sort the results and convert back to Eloquent Collection
        $sorted = $matchingTransactions->sortBy(function ($transaction) use ($sortBy) {
            return $transaction->{$sortBy};
        }, SORT_REGULAR, $sortDirection === 'desc');

        // Convert back to Eloquent Collection
        return new Collection($sorted->values()->all());
    }

    /**
     * Get all transactions for a user with optional filtering and sorting
     * 
     * Requirements: 5.1, 5.4, 5.5 - Transaction list display with sorting
     * 
     * @param int $userId User ID
     * @param array $filters Optional filters (category, date_from, date_to)
     * @param string $sortBy Sort field (default: transaction_date)
     * @param string $sortDirection Sort direction (default: desc)
     * @return Collection Transactions
     */
    public function getTransactions(
        int $userId, 
        array $filters = [], 
        string $sortBy = 'transaction_date', 
        string $sortDirection = 'desc'
    ): Collection {
        $query = Transaction::forUser($userId);

        // Apply category filter
        if (!empty($filters['category']) && Transaction::isValidCategory($filters['category'])) {
            $query->byCategory($filters['category']);
        }

        // Apply date range filter
        if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            $query->dateRange($filters['date_from'], $filters['date_to']);
        }

        return $query->orderBy($sortBy, $sortDirection)->get();
    }

    /**
     * Get monthly summary statistics for dashboard
     * 
     * Requirements: 3.2 - Dashboard quick summary (saved, spent, invested)
     * 
     * @param int $userId User ID
     * @param int $month Month (1-12)
     * @param int $year Year
     * @return array Monthly summary
     */
    public function getMonthlySummary(int $userId, int $month = null, int $year = null): array
    {
        $month = $month ?? now()->month;
        $year = $year ?? now()->year;
        
        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = Carbon::create($year, $month, 1)->endOfMonth();

        return $this->calculateNetFlow($userId, 'custom', $startDate);
    }

    /**
     * Get comprehensive statistics for user's transactions
     * 
     * @param int $userId User ID
     * @return array Transaction statistics
     */
    public function getStatistics(int $userId): array
    {
        $transactions = Transaction::where('user_id', $userId)->get();

        $stats = [
            'total_transactions' => $transactions->whereNull('parent_transaction_id')->count(),
            'total_spent' => 0.0,
            'total_saved' => 0.0,
            'total_invested' => 0.0,
            'average_transaction' => 0.0,
        ];

        foreach ($transactions as $transaction) {
            $amount = $transaction->amount ?? 0.0;
            
            switch ($transaction->category) {
                case 'spending':
                    // Only count spending from liquid_balance or other sources
                    if (in_array($transaction->source, ['liquid_balance', 'other', null])) {
                        $stats['total_spent'] += $amount;
                    }
                    break;
                case 'savings':
                    $stats['total_saved'] += $amount;
                    break;
                case 'investment':
                    $stats['total_invested'] += $amount;
                    break;
            }
        }

        $totalAmount = $stats['total_spent'] + $stats['total_saved'] + $stats['total_invested'];
        $stats['average_transaction'] = $stats['total_transactions'] > 0 
            ? round($totalAmount / $stats['total_transactions'], 2)
            : 0.0;

        return $stats;
    }

    /**
     * Update liquid balance after transaction
     * 
     * Requirements: 4.4 - Real-time dashboard updates
     * 
     * @param Transaction $transaction Transaction that was created/updated
     * @return void
     */
    public function updateLiquidBalance(Transaction $transaction): void
    {
        $user = $transaction->user;
        if (!$user) {
            return;
        }

        $currentBalance = $user->liquid_balance ?? 0.0;
        $amount = $transaction->amount ?? 0.0;

        // Adjust balance based on transaction category
        switch ($transaction->category) {
            case 'spending':
                $newBalance = $currentBalance - $amount;
                break;
            case 'savings':
                // Savings don't change liquid balance (moved to savings account)
                $newBalance = $currentBalance;
                break;
            case 'investment':
                $newBalance = $currentBalance - $amount;
                break;
            default:
                $newBalance = $currentBalance;
        }

        $user->liquid_balance = max(0, $newBalance); // Prevent negative balance
        $user->save();
        
        \Log::info('Liquid balance updated', [
            'user_id' => $user->id,
            'transaction_id' => $transaction->id,
            'transaction_category' => $transaction->category,
            'transaction_amount' => $amount,
            'previous_balance' => $currentBalance,
            'new_balance' => $user->liquid_balance
        ]);
    }

    /**
     * Get date range for a given period
     * 
     * @param string $period Period type (month, year, week, custom)
     * @param Carbon $date Reference date
     * @return array Start and end dates
     */
    private function getDateRangeForPeriod(string $period, Carbon $date): array
    {
        switch ($period) {
            case 'week':
                return [
                    'start' => $date->copy()->startOfWeek()->toDateString(),
                    'end' => $date->copy()->endOfWeek()->toDateString()
                ];
            case 'month':
                return [
                    'start' => $date->copy()->startOfMonth()->toDateString(),
                    'end' => $date->copy()->endOfMonth()->toDateString()
                ];
            case 'year':
                return [
                    'start' => $date->copy()->startOfYear()->toDateString(),
                    'end' => $date->copy()->endOfYear()->toDateString()
                ];
            default:
                // For custom or unknown periods, use the current month
                return [
                    'start' => $date->copy()->startOfMonth()->toDateString(),
                    'end' => $date->copy()->endOfMonth()->toDateString()
                ];
        }
    }

    /**
     * Get transaction statistics for a user
     * 
     * @param int $userId User ID
     * @param string $period Period for statistics
     * @return array Transaction statistics
     */
    public function getTransactionStatistics(int $userId, string $period = 'month'): array
    {
        $netFlow = $this->calculateNetFlow($userId, $period);
        $recentTransactions = $this->getRecentTransactions($userId);
        
        return [
            'net_flow' => $netFlow,
            'recent_transactions' => $recentTransactions,
            'transaction_count' => Transaction::forUser($userId)->count(),
            'categories_used' => Transaction::forUser($userId)
                ->select('category')
                ->distinct()
                ->pluck('category')
                ->toArray()
        ];
    }
}