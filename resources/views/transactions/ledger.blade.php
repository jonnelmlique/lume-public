@extends('layouts.app')

@section('title', 'Ledger - Transactions')

@section('content')
    <div class="mb-8">
        <h2 class="text-heading-1 text-neutral-900">Ledger</h2>
        <p class="text-body-sm text-neutral-600 mt-1">Transaction History</p>
    </div>

    <!-- Statistics Bar -->
        <div class="card mb-6 fade-in">
            <div class="grid grid-cols-2 md:grid-cols-5 gap-6">
                <div class="text-center">
                    <div class="text-caption uppercase mb-2">Total Transactions</div>
                    <div class="text-heading-2 text-neutral-900">{{ $stats['total'] }}</div>
                </div>
                <div class="text-center">
                    <div class="text-caption uppercase mb-2">Spending</div>
                    <div class="text-heading-2 amount-spending">{{ $stats['spending'] }}</div>
                </div>
                <div class="text-center">
                    <div class="text-caption uppercase mb-2">Savings</div>
                    <div class="text-heading-2 amount-savings">{{ $stats['savings'] }}</div>
                </div>
                <div class="text-center">
                    <div class="text-caption uppercase mb-2">Investments</div>
                    <div class="text-heading-2 amount-investment">{{ $stats['investment'] }}</div>
                </div>
                <div class="text-center">
                    <div class="text-caption uppercase mb-2">Payroll</div>
                    <div class="text-heading-2 text-indigo-600">{{ $stats['payroll'] }}</div>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <form action="{{ route('transactions.index') }}" method="GET" class="card mb-6 fade-in">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                <div>
                    <label for="search" class="block text-body-sm font-semibold text-neutral-700 mb-2">
                        Search Transactions
                    </label>
                    <input 
                        type="text" 
                        id="search" 
                        name="search" 
                        placeholder="Search by description or amount..."
                        value="{{ $currentSearch }}"
                        class="w-full px-4 py-2 border border-neutral-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-neutral-900 focus:border-transparent transition-all"
                    >
                </div>

                <div>
                    <label for="category" class="block text-body-sm font-semibold text-neutral-700 mb-2">
                        Category Filter
                    </label>
                    <select 
                        id="category" 
                        name="category"
                        class="w-full px-4 py-2 border border-neutral-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-neutral-900 focus:border-transparent transition-all"
                    >
                        <option value="all" {{ $currentCategory === 'all' ? 'selected' : '' }}>All Categories</option>
                        <option value="spending" {{ $currentCategory === 'spending' ? 'selected' : '' }}>Spending</option>
                        <option value="savings" {{ $currentCategory === 'savings' ? 'selected' : '' }}>Savings</option>
                        <option value="investment" {{ $currentCategory === 'investment' ? 'selected' : '' }}>Investment</option>
                        <option value="payroll" {{ $currentCategory === 'payroll' ? 'selected' : '' }}>Payroll</option>
                    </select>
                </div>

                <div>
                    <label for="sort" class="block text-body-sm font-semibold text-neutral-700 mb-2">
                        Sort Order
                    </label>
                    <select 
                        id="sort" 
                        name="sort"
                        class="w-full px-4 py-2 border border-neutral-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-neutral-900 focus:border-transparent transition-all"
                    >
                        <option value="desc" {{ $currentSort === 'desc' ? 'selected' : '' }}>Newest First</option>
                        <option value="asc" {{ $currentSort === 'asc' ? 'selected' : '' }}>Oldest First</option>
                    </select>
                </div>
            </div>

            <div class="flex gap-3">
                <button type="submit" class="btn-primary">
                    Apply Filters
                </button>
                <a href="{{ route('transactions.index') }}" class="btn-secondary">
                    Clear Filters
                </a>
            </div>
        </form>

        <!-- Transactions List -->
        <div class="card fade-in">
            @if($transactions->count() > 0)
                <div class="space-y-4">
                    @foreach($transactions as $transaction)
                        <!-- Desktop Layout -->
                        <div class="hidden md:flex items-center justify-between py-4 border-b border-neutral-100 last:border-b-0">
                            <div class="flex-1">
                                <div class="flex items-center gap-3 mb-1">
                                    @php
                                        $description = $transaction->description ?? 'Transaction';
                                        $isTransfer = false;
                                        $fromAccount = null;
                                        $toAccount = null;
                                        $displayAmount = $transaction->amount;
                                        $isPayrollSource = ($transaction->source === 'payroll' && in_array($transaction->category, ['savings', 'investment']));
                                        
                                        // Check if this is a transfer transaction (contains "transfer" or has (From/To) patterns)
                                        if (stripos($description, 'transfer') !== false || 
                                            stripos($description, '(From') !== false || 
                                            stripos($description, '(To') !== false) {
                                            $isTransfer = true;
                                            
                                            // Try multiple extraction patterns
                                            if (preg_match('/transfer from (\w+) to (\w+)/i', $description, $match)) {
                                                $fromAccount = strtolower(trim($match[1]));
                                                $toAccount = strtolower(trim($match[2]));
                                            } elseif (preg_match('/\(From\s+(\w+)\)/i', $description, $fromMatch)) {
                                                $fromAccount = strtolower(trim($fromMatch[1]));
                                                $linkedTx = \App\Models\Transaction::where('parent_transaction_id', $transaction->id)->first();
                                                if ($linkedTx) {
                                                    if (preg_match('/\(To\s+(\w+)\)/i', $linkedTx->description, $toMatch)) {
                                                        $toAccount = strtolower(trim($toMatch[1]));
                                                    } else {
                                                        $toAccount = $linkedTx->category;
                                                    }
                                                }
                                            } elseif (preg_match('/\(To\s+(\w+)\)/i', $description, $toMatch)) {
                                                $toAccount = strtolower(trim($toMatch[1]));
                                                if ($transaction->parent_transaction_id) {
                                                    $parentTx = \App\Models\Transaction::find($transaction->parent_transaction_id);
                                                    if ($parentTx) {
                                                        if (preg_match('/\(From\s+(\w+)\)/i', $parentTx->description, $fromMatch)) {
                                                            $fromAccount = strtolower(trim($fromMatch[1]));
                                                        } else {
                                                            $fromAccount = $parentTx->category;
                                                        }
                                                    }
                                                }
                                            }
                                            
                                            // Remove (From X) and (To X) parts from description for display
                                            if ($isTransfer) {
                                                $description = preg_replace('/\s*\((From|To)\s+\w+\)/i', '', $description);
                                                $description = trim($description);
                                                // If description is empty or just "Transfer from to", use "Transfer"
                                                if (empty($description) || preg_match('/^transfer\s*(from)?\s*(to)?$/i', $description)) {
                                                    $description = 'Transfer';
                                                }
                                            }
                                            
                                            $displayAmount = abs($transaction->amount);
                                        } elseif ($transaction->category === 'payroll') {
                                            $displayAmount = abs($transaction->amount);
                                        }
                                    @endphp
                                    <span class="text-body font-semibold
                                        {{ $transaction->category === 'savings' ? 'text-green-600' : '' }}
                                        {{ $transaction->category === 'spending' ? 'text-red-600' : '' }}
                                        {{ $transaction->category === 'investment' ? 'text-blue-600' : '' }}
                                        {{ $transaction->category === 'payroll' ? 'text-purple-600' : '' }}">
                                        {{ $description }}
                                    </span>
                                    
                                    @if($isTransfer && $fromAccount && $toAccount)
                                        <!-- Show both badges for transfers -->
                                        @if($fromAccount === 'savings')
                                            <span class="badge-savings">Savings</span>
                                        @elseif($fromAccount === 'payroll')
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">Payroll</span>
                                        @elseif($fromAccount === 'investment')
                                            <span class="badge-investment">Investment</span>
                                        @endif
                                        
                                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                        </svg>
                                        
                                        @if($toAccount === 'savings')
                                            <span class="badge-savings">Savings</span>
                                        @elseif($toAccount === 'payroll')
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">Payroll</span>
                                        @elseif($toAccount === 'investment')
                                            <span class="badge-investment">Investment</span>
                                        @endif
                                    @elseif($isPayrollSource)
                                        <!-- Show both badges for payroll source transactions -->
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">Payroll</span>
                                        
                                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                        </svg>
                                        
                                        @if($transaction->category === 'savings')
                                            <span class="badge-savings">Savings</span>
                                        @elseif($transaction->category === 'investment')
                                            <span class="badge-investment">Investment</span>
                                        @endif
                                    @else
                                        <!-- Show single badge for non-transfers -->
                                        @if($transaction->category === 'savings')
                                            <span class="badge-savings">Savings</span>
                                        @elseif($transaction->category === 'spending')
                                            <span class="badge-spending">Spending</span>
                                        @elseif($transaction->category === 'payroll')
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">Payroll</span>
                                        @else
                                            <span class="badge-investment">Investment</span>
                                        @endif
                                    @endif
                                </div>
                                <div class="text-body-sm text-neutral-600">
                                    {{ $transaction->transaction_date->format('M d, Y') }}
                                    @if($transaction->category === 'spending' && $transaction->source)
                                        <span class="mx-1">•</span>
                                        <span class="text-neutral-500">
                                            from {{ ucwords(str_replace('_', ' ', $transaction->source)) }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                            
                            <div class="flex items-center gap-4">
                                <div class="text-heading-3 font-bold
                                    {{ $transaction->category === 'savings' ? 'text-green-600' : '' }}
                                    {{ $transaction->category === 'spending' ? 'text-red-600' : '' }}
                                    {{ $transaction->category === 'investment' ? 'text-blue-600' : '' }}
                                    {{ $transaction->category === 'payroll' ? 'text-purple-600' : '' }}">
                                    {!! format_currency($displayAmount) !!}
                                </div>
                                
                                <div class="flex gap-2">
                                    <a href="{{ route('transactions.edit', $transaction->id) }}" 
                                       class="px-3 py-1.5 text-sm font-medium text-neutral-700 bg-neutral-100 hover:bg-neutral-200 rounded-md transition-colors">
                                        Edit
                                    </a>
                                    <form action="{{ route('transactions.destroy', $transaction->id) }}" 
                                          method="POST" 
                                          class="inline"
                                          onsubmit="return confirm('Are you sure you want to delete this transaction?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="px-3 py-1.5 text-sm font-medium text-spending-700 bg-spending-50 hover:bg-spending-100 rounded-md transition-colors">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Mobile Layout -->
                        <div class="md:hidden py-4 border-b border-neutral-100 last:border-b-0">
                            <div class="flex items-start justify-between mb-3">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 mb-1">
                                        @php
                                            $description = $transaction->description ?? 'Transaction';
                                            $isTransfer = false;
                                            $fromAccount = null;
                                            $toAccount = null;
                                            $displayAmount = $transaction->amount;
                                            $isPayrollSource = ($transaction->source === 'payroll' && in_array($transaction->category, ['savings', 'investment']));
                                            
                                            // Check if this is a transfer transaction (contains "transfer" or has (From/To) patterns)
                                            if (stripos($description, 'transfer') !== false || 
                                                stripos($description, '(From') !== false || 
                                                stripos($description, '(To') !== false) {
                                                $isTransfer = true;
                                                
                                                // Try multiple extraction patterns
                                                if (preg_match('/transfer from (\w+) to (\w+)/i', $description, $match)) {
                                                    $fromAccount = strtolower(trim($match[1]));
                                                    $toAccount = strtolower(trim($match[2]));
                                                } elseif (preg_match('/\(From\s+(\w+)\)/i', $description, $fromMatch)) {
                                                    $fromAccount = strtolower(trim($fromMatch[1]));
                                                    $linkedTx = \App\Models\Transaction::where('parent_transaction_id', $transaction->id)->first();
                                                    if ($linkedTx) {
                                                        if (preg_match('/\(To\s+(\w+)\)/i', $linkedTx->description, $toMatch)) {
                                                            $toAccount = strtolower(trim($toMatch[1]));
                                                        } else {
                                                            $toAccount = $linkedTx->category;
                                                        }
                                                    }
                                                } elseif (preg_match('/\(To\s+(\w+)\)/i', $description, $toMatch)) {
                                                    $toAccount = strtolower(trim($toMatch[1]));
                                                    if ($transaction->parent_transaction_id) {
                                                        $parentTx = \App\Models\Transaction::find($transaction->parent_transaction_id);
                                                        if ($parentTx) {
                                                            if (preg_match('/\(From\s+(\w+)\)/i', $parentTx->description, $fromMatch)) {
                                                                $fromAccount = strtolower(trim($fromMatch[1]));
                                                            } else {
                                                                $fromAccount = $parentTx->category;
                                                            }
                                                        }
                                                    }
                                                }
                                                
                                                // Remove (From X) and (To X) parts from description for display
                                                $description = preg_replace('/\s*\((From|To)\s+\w+\)/i', '', $description);
                                                $description = trim($description);
                                                // If description is empty or just "Transfer from to", use "Transfer"
                                                if (empty($description) || preg_match('/^transfer\s*(from)?\s*(to)?$/i', $description)) {
                                                    $description = 'Transfer';
                                                }
                                                
                                                $displayAmount = abs($transaction->amount);
                                            } elseif ($transaction->category === 'payroll') {
                                                $displayAmount = abs($transaction->amount);
                                            }
                                        @endphp
                                        <span class="text-body font-semibold truncate
                                            {{ $transaction->category === 'savings' ? 'text-green-600' : '' }}
                                            {{ $transaction->category === 'spending' ? 'text-red-600' : '' }}
                                            {{ $transaction->category === 'investment' ? 'text-blue-600' : '' }}
                                            {{ $transaction->category === 'payroll' ? 'text-purple-600' : '' }}">
                                            {{ $description }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        @if($isTransfer && $fromAccount && $toAccount)
                                            <!-- Show both badges for transfers -->
                                            @if($fromAccount === 'savings')
                                                <span class="badge-savings inline-block">Savings</span>
                                            @elseif($fromAccount === 'payroll')
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">Payroll</span>
                                            @elseif($fromAccount === 'investment')
                                                <span class="badge-investment inline-block">Investment</span>
                                            @endif
                                            
                                            <svg class="w-3 h-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                            </svg>
                                            
                                            @if($toAccount === 'savings')
                                                <span class="badge-savings inline-block">Savings</span>
                                            @elseif($toAccount === 'payroll')
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">Payroll</span>
                                            @elseif($toAccount === 'investment')
                                                <span class="badge-investment inline-block">Investment</span>
                                            @endif
                                        @elseif($isPayrollSource)
                                            <!-- Show both badges for payroll source transactions -->
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">Payroll</span>
                                            
                                            <svg class="w-3 h-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                            </svg>
                                            
                                            @if($transaction->category === 'savings')
                                                <span class="badge-savings inline-block">Savings</span>
                                            @elseif($transaction->category === 'investment')
                                                <span class="badge-investment inline-block">Investment</span>
                                            @endif
                                        @else
                                            <!-- Show single badge for non-transfers -->
                                            @if($transaction->category === 'savings')
                                                <span class="badge-savings inline-block">Savings</span>
                                            @elseif($transaction->category === 'spending')
                                                <span class="badge-spending inline-block">Spending</span>
                                            @elseif($transaction->category === 'payroll')
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">Payroll</span>
                                            @else
                                                <span class="badge-investment inline-block">Investment</span>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                                <div class="text-right ml-3">
                                    <div class="text-lg font-bold whitespace-nowrap
                                        {{ $transaction->category === 'savings' ? 'text-green-600' : '' }}
                                        {{ $transaction->category === 'spending' ? 'text-red-600' : '' }}
                                        {{ $transaction->category === 'investment' ? 'text-blue-600' : '' }}
                                        {{ $transaction->category === 'payroll' ? 'text-purple-600' : '' }}">
                                        {!! format_currency($displayAmount) !!}
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex items-center justify-between">
                                <div class="text-sm text-neutral-600">
                                    {{ $transaction->transaction_date->format('M d, Y') }}
                                    @if($transaction->category === 'spending' && $transaction->source)
                                        <br>
                                        <span class="text-xs text-neutral-500">
                                            from {{ ucwords(str_replace('_', ' ', $transaction->source)) }}
                                        </span>
                                    @endif
                                </div>
                                <div class="flex gap-2">
                                    <a href="{{ route('transactions.edit', $transaction->id) }}" 
                                       class="px-4 py-1.5 text-sm font-medium text-neutral-700 bg-neutral-100 hover:bg-neutral-200 rounded-md transition-colors">
                                        Edit
                                    </a>
                                    <form action="{{ route('transactions.destroy', $transaction->id) }}" 
                                          method="POST" 
                                          class="inline"
                                          onsubmit="return confirm('Are you sure you want to delete this transaction?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="px-4 py-1.5 text-sm font-medium text-spending-700 bg-spending-50 hover:bg-spending-100 rounded-md transition-colors">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Pagination -->
                @if($transactions->hasPages())
                    <div class="flex justify-center gap-2 mt-6 pt-6 border-t border-neutral-200">
                        {{ $transactions->links('pagination::simple-default') }}
                    </div>
                @endif
            @else
                <div class="text-center py-12">
                    <div class="text-6xl mb-4 opacity-30"></div>
                    <h3 class="text-heading-3 text-neutral-900 mb-2">No Transactions Found</h3>
                    <p class="text-body text-neutral-600">Start tracking your finances by adding your first transaction!</p>
                </div>
            @endif
        </div>

   <!-- Floating Action Buttons -->
    <div class="fixed bottom-28 md:bottom-24 right-6 md:right-8 flex flex-col-reverse gap-3 z-[60]">
        <!-- Add Transaction Button -->
        <a href="{{ route('transactions.create') }}" 
           class="w-16 h-16 bg-neutral-900 hover:bg-neutral-800 text-white rounded-full flex items-center justify-center text-3xl shadow-xl hover:scale-110 transition-all focus-ring"
           title="Add Transaction">
            +
        </a>
        
        <!-- Transfer Funds Button -->
        <a href="{{ route('transactions.transfer') }}" 
           class="w-14 h-14 bg-indigo-600 hover:bg-indigo-700 text-white rounded-full flex items-center justify-center shadow-lg hover:scale-110 transition-all focus-ring"
           title="Transfer Funds">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
            </svg>
        </a>
    </div>
@endsection
