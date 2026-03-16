<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Service for exporting financial data to various formats
 * 
 * Requirements: 8.1, 8.2
 */
class ExportService
{
    /**
     * Export user transactions to CSV format
     * 
     * @param int $userId User ID
     * @param array $filters Optional filters (date_from, date_to, category)
     * @return string CSV content
     * 
     * Requirements: 8.1, 8.2
     */
    public function exportTransactions(int $userId, array $filters = []): string
    {
        $query = Transaction::where('user_id', $userId)
            ->whereNull('parent_transaction_id');

        // Apply filters if provided
        if (!empty($filters['date_from'])) {
            $query->where('transaction_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('transaction_date', '<=', $filters['date_to']);
        }

        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        $transactions = $query->orderBy('transaction_date', 'desc')->get();

        return $this->generateTransactionsCsv($transactions);
    }

    /**
     * Generate CSV content from transactions collection
     * 
     * @param Collection $transactions Collection of Transaction models
     * @return string CSV content
     */
    protected function generateTransactionsCsv(Collection $transactions): string
    {
        $csv = [];
        
        // Add CSV header
        $csv[] = [
            'Date',
            'Amount',
            'Category',
            'Description',
            'Currency'
        ];

        // Add transaction rows
        foreach ($transactions as $transaction) {
            $csv[] = [
                $transaction->transaction_date->format('Y-m-d'),
                number_format($transaction->amount, 2, '.', ''),
                ucfirst($transaction->category),
                $transaction->description ?? '',
                $transaction->currency ?? 'USD'
            ];
        }

        return $this->arrayToCsv($csv);
    }

    /**
     * Convert array to CSV string
     * 
     * @param array $data Array of rows
     * @return string CSV formatted string
     */
    protected function arrayToCsv(array $data): string
    {
        $output = fopen('php://temp', 'r+');
        
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        return $csv;
    }

    /**
     * Get filename for transaction export
     * 
     * @param User $user User model
     * @return string Filename
     */
    public function getTransactionExportFilename(User $user): string
    {
        return sprintf(
            'lume-transactions-%s-%s.csv',
            $user->id,
            now()->format('Y-m-d')
        );
    }

    /**
     * Export user goals to CSV format
     * 
     * @param int $userId User ID
     * @return string CSV content
     */
    public function exportGoals(int $userId): string
    {
        $goals = \App\Models\Goal::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get();

        $csv = [];
        
        // Add CSV header
        $csv[] = [
            'Goal Name',
            'Type',
            'Target Amount',
            'Current Amount',
            'Progress (%)',
            'Target Date',
            'Status'
        ];

        // Add goal rows
        foreach ($goals as $goal) {
            $csv[] = [
                $goal->name,
                ucfirst(str_replace('_', ' ', $goal->goal_type)),
                number_format($goal->target_amount, 2, '.', ''),
                number_format($goal->current_amount, 2, '.', ''),
                number_format($goal->progress_percentage, 2, '.', ''),
                $goal->target_date ? $goal->target_date->format('Y-m-d') : 'No deadline',
                $goal->is_completed ? 'Completed' : 'Active'
            ];
        }

        return $this->arrayToCsv($csv);
    }

    /**
     * Get filename for goals export
     * 
     * @param User $user User model
     * @return string Filename
     */
    public function getGoalsExportFilename(User $user): string
    {
        return sprintf(
            'lume-goals-%s-%s.csv',
            $user->id,
            now()->format('Y-m-d')
        );
    }

    /**
     * Export complete financial summary
     * 
     * @param User $user User model
     * @return string CSV content with summary data
     */
    public function exportFinancialSummary(User $user): string
    {
        $csv = [];
        
        // User information header
        $csv[] = ['Lume Financial Tracker - Summary Report'];
        $csv[] = ['Generated:', now()->format('Y-m-d H:i:s')];
        $csv[] = ['User ID:', $user->id];
        $csv[] = ['Name:', $user->name];
        $csv[] = [];

        // Liquid Balance
        $csv[] = ['Current Liquid Balance'];
        $csv[] = ['Amount', number_format($user->liquid_balance ?? 0, 2, '.', '')];
        $csv[] = ['Currency', $user->currency ?? 'USD'];
        $csv[] = [];

        // Transaction summary
        $transactions = Transaction::where('user_id', $user->id)->get();
        $csv[] = ['Transaction Summary'];
        $csv[] = ['Total Transactions', $transactions->whereNull('parent_transaction_id')->count()];
        $csv[] = ['Total Spending', number_format($transactions
            ->where('category', 'spending')
            ->filter(function($t) {
                return in_array($t->source, ['liquid_balance', 'other', null], true);
            })
            ->sum('amount'), 2, '.', '')];
        $csv[] = ['Total Savings', number_format($transactions->where('category', 'savings')->sum('amount'), 2, '.', '')];
        $csv[] = ['Total Investments', number_format($transactions->where('category', 'investment')->sum('amount'), 2, '.', '')];
        $csv[] = [];

        // Goals summary
        $goals = \App\Models\Goal::where('user_id', $user->id)->get();
        $csv[] = ['Goals Summary'];
        $csv[] = ['Total Goals', $goals->count()];
        $csv[] = ['Active Goals', $goals->where('is_completed', false)->count()];
        $csv[] = ['Completed Goals', $goals->where('is_completed', true)->count()];
        $csv[] = ['Total Target Amount', number_format($goals->sum('target_amount'), 2, '.', '')];
        $csv[] = ['Total Saved Amount', number_format($goals->sum('current_amount'), 2, '.', '')];

        return $this->arrayToCsv($csv);
    }

    /**
     * Get filename for financial summary export
     * 
     * @param User $user User model
     * @return string Filename
     */
    public function getFinancialSummaryFilename(User $user): string
    {
        return sprintf(
            'lume-summary-%s-%s.csv',
            $user->id,
            now()->format('Y-m-d')
        );
    }
}
