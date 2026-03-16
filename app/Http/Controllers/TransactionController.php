<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\TransactionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

/**
 * TransactionController
 * 
 * Handles transaction CRUD operations, filtering, search, and sorting
 * for the Ledger section.
 * 
 * Requirements: 4.1, 4.2, 4.4, 5.1, 5.2, 5.3, 5.4
 */
class TransactionController extends Controller
{
    protected TransactionService $transactionService;

    public function __construct(TransactionService $transactionService)
    {
        $this->transactionService = $transactionService;
    }

    /**
     * Display transaction list (Ledger view)
     * 
     * Supports filtering by category, search, and sorting by date
     * 
     * Requirements: 5.1, 5.2, 5.3, 5.4
     * 
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $userId = Auth::id();
        
        // Get base query for user's transactions (exclude linked withdrawal transactions)
        $query = Transaction::where('user_id', $userId)
            ->whereNull('parent_transaction_id');

        // Apply category filter
        if ($request->has('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        // Apply search filter  
        // Note: Search on encrypted fields requires loading all transactions
        // For large datasets, consider implementing full-text search or Elasticsearch
        if ($request->has('search') && !empty($request->search)) {
            $searchTerm = $request->search;
            // Get all transactions for user and filter after decryption
            $allTransactions = Transaction::where('user_id', $userId)
                ->whereNull('parent_transaction_id')
                ->get();
            $matchingIds = collect();
            
            foreach ($allTransactions as $transaction) {
                $description = $transaction->description ?? '';
                $amount = (string)($transaction->amount ?? 0);
                
                if (stripos($description, $searchTerm) !== false || 
                    stripos($amount, $searchTerm) !== false) {
                    $matchingIds->push($transaction->id);
                }
            }
            
            $query->whereIn('id', $matchingIds->all());
        }

        // Apply sorting
        $sortDirection = $request->input('sort', 'desc'); // newest first by default
        $query->orderBy('transaction_date', $sortDirection)
              ->orderBy('id', $sortDirection);

        // Paginate results
        $transactions = $query->paginate(20);

        // Get filter statistics (exclude linked withdrawal transactions)
        $stats = [
            'total' => Transaction::where('user_id', $userId)->whereNull('parent_transaction_id')->count(),
            'spending' => Transaction::where('user_id', $userId)->whereNull('parent_transaction_id')->where('category', 'spending')->count(),
            'savings' => Transaction::where('user_id', $userId)->whereNull('parent_transaction_id')->where('category', 'savings')->count(),
            'investment' => Transaction::where('user_id', $userId)->whereNull('parent_transaction_id')->where('category', 'investment')->count(),
            'payroll' => Transaction::where('user_id', $userId)->whereNull('parent_transaction_id')->where('category', 'payroll')->count(),
        ];

        return view('transactions.ledger', [
            'transactions' => $transactions,
            'stats' => $stats,
            'currentCategory' => $request->input('category', 'all'),
            'currentSearch' => $request->input('search', ''),
            'currentSort' => $sortDirection,
        ]);
    }

    /**
     * Show transaction creation form
     * 
     * Requirements: 4.1
     * 
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('transactions.create');
    }

    /**
     * Store a new transaction
     * 
     * Requirements: 4.2, 4.4
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0.01',
            'category' => 'required|in:spending,savings,investment,payroll',
            'source' => 'nullable|in:liquid_balance,savings,investment,payroll,other',
            'description' => 'nullable|string|max:255',
            'transaction_date' => 'nullable|date|before_or_equal:today',
        ], [
            'amount.required' => 'Please enter a transaction amount.',
            'amount.numeric' => 'Amount must be a valid number.',
            'amount.min' => 'Amount must be greater than zero.',
            'category.required' => 'Please select a transaction category.',
            'category.in' => 'Please select a valid category.',
            'source.in' => 'Please select a valid source.',
            'transaction_date.before_or_equal' => 'Transaction date cannot be in the future.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $user = Auth::user();
            $transactionData = [
                'user_id' => $user->id,
                'amount' => $request->amount,
                'category' => $request->category,
                'source' => $request->category === 'spending' ? $request->source : null,
                'description' => $request->description ?? '',
                'transaction_date' => $request->transaction_date 
                    ? Carbon::parse($request->transaction_date) 
                    : Carbon::now(),
            ];

            $transaction = Transaction::create($transactionData);

            // If spending with a source, deduct from that source
            if ($request->category === 'spending' && $request->source) {
                $this->deductFromSource($user, $transaction->id, $request->source, $request->amount, $request->transaction_date);
            }

            return redirect()
                ->route('transactions.index')
                ->with('success', 'Transaction added successfully!');
        } catch (\Exception $e) {
            \Log::error('Failed to create transaction', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id()
            ]);
            return redirect()
                ->back()
                ->withErrors(['error' => 'Failed to create transaction. Please try again.'])
                ->withInput();
        }
    }

    /**
     * Show transaction edit form
     * 
     * @param int $id
     * @return \Illuminate\View\View
     */
    public function edit(int $id)
    {
        $transaction = Transaction::where('user_id', Auth::id())
            ->findOrFail($id);

        return view('transactions.edit', [
            'transaction' => $transaction,
        ]);
    }

    /**
     * Update an existing transaction
     * 
     * Requirements: 4.2, 4.4
     * 
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, int $id)
    {
        $transaction = Transaction::where('user_id', Auth::id())
            ->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0.01',
            'category' => 'required|in:spending,savings,investment,payroll',
            'source' => 'nullable|in:liquid_balance,savings,investment,payroll,other',
            'description' => 'nullable|string|max:255',
            'transaction_date' => 'nullable|date|before_or_equal:today',
        ], [
            'amount.required' => 'Please enter a transaction amount.',
            'amount.numeric' => 'Amount must be a valid number.',
            'amount.min' => 'Amount must be greater than zero.',
            'category.required' => 'Please select a transaction category.',
            'category.in' => 'Please select a valid category.',
            'source.in' => 'Please select a valid source.',
            'transaction_date.before_or_equal' => 'Transaction date cannot be in the future.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $user = Auth::user();
            $oldCategory = $transaction->category;
            $oldSource = $transaction->source;
            $oldAmount = $transaction->amount;

            // If old transaction was spending with source, handle refund
            if ($oldCategory === 'spending' && $oldSource) {
                if ($oldSource === 'liquid_balance') {
                    // Refund to liquid balance
                    $user->refresh();
                    $currentBalance = $user->liquid_balance ?? 0;
                    $newBalance = $currentBalance + $oldAmount;
                    $user->update([
                        'liquid_balance' => $newBalance
                    ]);
                    \Log::info('Liquid balance refunded (update)', [
                        'previous_balance' => $currentBalance,
                        'refunded_amount' => $oldAmount,
                        'new_balance' => $newBalance
                    ]);
                } elseif (in_array($oldSource, ['savings', 'investment', 'payroll'])) {
                    // For savings/investment/payroll, delete the linked withdrawal transaction
                    Transaction::where('parent_transaction_id', $transaction->id)->delete();
                }
                // For other source, no refund action needed
            }

            $transaction->update([
                'amount' => $request->amount,
                'category' => $request->category,
                'source' => $request->category === 'spending' ? $request->source : null,
                'description' => $request->description ?? '',
                'transaction_date' => $request->transaction_date 
                    ? Carbon::parse($request->transaction_date) 
                    : $transaction->transaction_date,
            ]);

            // If new transaction is spending with source, deduct from it
            if ($request->category === 'spending' && $request->source) {
                $this->deductFromSource($user, $transaction->id, $request->source, $request->amount, $request->transaction_date);
            }

            return redirect()
                ->route('transactions.index')
                ->with('success', 'Transaction updated successfully!');
        } catch (\Exception $e) {
            \Log::error('Failed to update transaction', [
                'error' => $e->getMessage(),
                'transaction_id' => $id,
                'user_id' => Auth::id()
            ]);
            return redirect()
                ->back()
                ->withErrors(['error' => 'Failed to update transaction. Please try again.'])
                ->withInput();
        }
    }

    /**
     * Delete a transaction
     * 
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(int $id)
    {
        $transaction = Transaction::where('user_id', Auth::id())
            ->findOrFail($id);

        try {
            $user = Auth::user();
            
            // If spending from liquid_balance, we need to refund it
            // (savings/investment/payroll refunds are automatic via cascade delete)
            if ($transaction->category === 'spending' && $transaction->source === 'liquid_balance') {
                $user->refresh();
                $currentBalance = $user->liquid_balance ?? 0;
                $refundAmount = $transaction->amount;
                $newBalance = $currentBalance + $refundAmount;
                $user->update([
                    'liquid_balance' => $newBalance
                ]);
                \Log::info('Liquid balance refunded (delete)', [
                    'previous_balance' => $currentBalance,
                    'refunded_amount' => $refundAmount,
                    'new_balance' => $newBalance
                ]);
            }
            
            // Cascade delete will automatically remove linked withdrawal transactions
            $transaction->delete();

            return redirect()
                ->route('transactions.index')
                ->with('success', 'Transaction deleted successfully!');
        } catch (\Exception $e) {
            \Log::error('Failed to delete transaction', [
                'error' => $e->getMessage(),
                'transaction_id' => $id,
                'user_id' => Auth::id()
            ]);
            return redirect()
                ->back()
                ->withErrors(['error' => 'Failed to delete transaction. Please try again.']);
        }
    }

    /**
     * Get transaction statistics (for AJAX requests)
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getStatistics()
    {
        $userId = Auth::id();
        $stats = $this->transactionService->getStatistics($userId);

        return response()->json($stats);
    }

    /**
     * Quick add transaction (for floating button AJAX)
     * 
     * Requirements: 4.1, 4.2, 4.4
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function quickAdd(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0.01',
            'category' => 'required|in:spending,savings,investment,payroll',
            'description' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $transactionData = [
                'user_id' => Auth::id(),
                'amount' => $request->amount,
                'category' => $request->category,
                'description' => $request->description ?? '',
                'transaction_date' => Carbon::now(),
            ];

            $transaction = Transaction::create($transactionData);

            return response()->json([
                'success' => true,
                'message' => 'Transaction added successfully!',
                'transaction' => [
                    'id' => $transaction->id,
                    'amount' => $transaction->amount,
                    'category' => $transaction->category,
                    'description' => $transaction->description,
                    'date' => $transaction->transaction_date->format('M d, Y'),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create transaction.',
            ], 500);
        }
    }

    /**
     * Deduct spending amount from the specified source
     * 
     * @param \App\Models\User $user
     * @param int $parentTransactionId
     * @param string $source
     * @param float $amount
     * @param string|null $transactionDate
     * @param string|null $subcategory
     * @return void
     */
    private function deductFromSource($user, int $parentTransactionId, string $source, float $amount, $transactionDate = null)
    {
        $date = $transactionDate ? Carbon::parse($transactionDate) : Carbon::now();
        
        \Log::info('deductFromSource called', [
            'user_id' => $user->id,
            'parent_transaction_id' => $parentTransactionId,
            'source' => $source,
            'amount' => $amount,
            'date' => $date
        ]);
        
        if ($source === 'liquid_balance') {
            // Deduct from user's liquid balance
            // Refresh user to get latest balance
            $user->refresh();
            $currentBalance = $user->liquid_balance ?? 0;
            $newBalance = $currentBalance - $amount;
            $user->update([
                'liquid_balance' => $newBalance
            ]);
            \Log::info('Liquid balance deducted', [
                'previous_balance' => $currentBalance,
                'deducted_amount' => $amount,
                'new_balance' => $newBalance
            ]);
        } elseif ($source === 'savings') {
            // Create a linked negative savings transaction (withdrawal)
            try {
                $withdrawal = Transaction::create([
                    'user_id' => $user->id,
                    'parent_transaction_id' => $parentTransactionId,
                    'amount' => -$amount, // Negative amount represents withdrawal
                    'category' => 'savings',
                    'description' => 'Withdrawal for spending',
                    'transaction_date' => $date,
                ]);
                \Log::info('Savings withdrawal created', ['withdrawal_id' => $withdrawal->id, 'amount' => -$amount]);
            } catch (\Exception $e) {
                \Log::error('Failed to create savings withdrawal', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                throw $e;
            }
        } elseif ($source === 'investment') {
            // Create a linked negative investment transaction (withdrawal)
            try {
                $withdrawal = Transaction::create([
                    'user_id' => $user->id,
                    'parent_transaction_id' => $parentTransactionId,
                    'amount' => -$amount, // Negative amount represents withdrawal
                    'category' => 'investment',
                    'description' => 'Withdrawal for spending',
                    'transaction_date' => $date,
                ]);
                \Log::info('Investment withdrawal created', ['withdrawal_id' => $withdrawal->id, 'amount' => -$amount]);
            } catch (\Exception $e) {
                \Log::error('Failed to create investment withdrawal', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                throw $e;
            }
        } elseif ($source === 'payroll') {
            // Create a linked negative payroll transaction (withdrawal)
            try {
                $withdrawal = Transaction::create([
                    'user_id' => $user->id,
                    'parent_transaction_id' => $parentTransactionId,
                    'amount' => -$amount, // Negative amount represents withdrawal
                    'category' => 'payroll',
                    'description' => 'Withdrawal for spending',
                    'transaction_date' => $date,
                ]);
                \Log::info('Payroll withdrawal created', ['withdrawal_id' => $withdrawal->id, 'amount' => -$amount]);
            } catch (\Exception $e) {
                \Log::error('Failed to create payroll withdrawal', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                throw $e;
            }
        }
        // 'other' source doesn't need any deduction - just tracking
    }

    /**
     * Show transfer form
     * 
     * @return \Illuminate\View\View
     */
    public function showTransfer()
    {
        $user = Auth::user();
        
        // Calculate payroll balance (get all payroll transactions and sum after decryption)
        $payrollTransactions = Transaction::where('user_id', $user->id)
            ->where('category', 'payroll')
            ->get();
        $payrollBalance = $payrollTransactions->sum('amount');
        
        // Calculate savings balance (get all savings transactions and sum after decryption)
        $savingsTransactions = Transaction::where('user_id', $user->id)
            ->where('category', 'savings')
            ->get();
        $savingsBalance = $savingsTransactions->sum('amount');
        
        return view('transactions.transfer', [
            'payrollBalance' => $payrollBalance ?? 0,
            'savingsBalance' => $savingsBalance ?? 0,
        ]);
    }

    /**
     * Transfer funds between payroll and savings
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function transfer(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'from_account' => 'required|in:payroll,savings',
            'to_account' => 'required|in:payroll,savings',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:255',
            'transaction_date' => 'nullable|date|before_or_equal:today',
        ], [
            'from_account.required' => 'Please select a source account.',
            'to_account.required' => 'Please select a destination account.',
            'amount.required' => 'Please enter a transfer amount.',
            'amount.numeric' => 'Amount must be a valid number.',
            'amount.min' => 'Amount must be greater than zero.',
            'transaction_date.before_or_equal' => 'Transfer date cannot be in the future.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Check if from and to accounts are the same
        if ($request->from_account === $request->to_account) {
            return redirect()
                ->back()
                ->withErrors(['error' => 'Cannot transfer to the same account.'])
                ->withInput();
        }

        try {
            $user = Auth::user();
            $amount = $request->amount;
            $fromAccount = $request->from_account;
            $toAccount = $request->to_account;
            $description = $request->description ?? "Transfer from {$fromAccount} to {$toAccount}";
            $date = $request->transaction_date 
                ? Carbon::parse($request->transaction_date) 
                : Carbon::now();

            // Create withdrawal from source account (negative amount)
            $withdrawal = Transaction::create([
                'user_id' => $user->id,
                'amount' => -$amount,
                'category' => $fromAccount,
                'description' => $description . " (From " . ucfirst($fromAccount) . ")",
                'transaction_date' => $date,
            ]);

            // Create deposit to destination account (positive amount) linked to the withdrawal
            Transaction::create([
                'user_id' => $user->id,
                'parent_transaction_id' => $withdrawal->id,
                'amount' => $amount,
                'category' => $toAccount,
                'description' => $description . " (To " . ucfirst($toAccount) . ")",
                'transaction_date' => $date,
            ]);

            \Log::info('Funds transferred', [
                'user_id' => $user->id,
                'from' => $fromAccount,
                'to' => $toAccount,
                'amount' => $amount,
                'date' => $date
            ]);

            return redirect()
                ->route('transactions.index')
                ->with('success', "Funds transferred successfully from " . ucfirst($fromAccount) . " to " . ucfirst($toAccount) . "!");
        } catch (\Exception $e) {
            \Log::error('Failed to transfer funds', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()
                ->back()
                ->withErrors(['error' => 'Failed to transfer funds. Please try again.'])
                ->withInput();
        }
    }

}
