@extends('layouts.app')

@section('title', 'Dashboard - Lume')

@section('content')
    <!-- Dashboard Header -->
    <div class="mb-8">
        <h2 class="text-heading-1 text-neutral-900">Dashboard</h2>
        <p class="text-body-sm text-neutral-600 mt-1">All Time Overview</p>
    </div>

    <!-- Dashboard Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Glow Metric Card - Full Width -->
            <div class="card col-span-1 md:col-span-2 lg:col-span-4 fade-in">
                <div class="text-caption uppercase tracking-wide mb-4">Your Glow Metric</div>
                
                <!-- Status Indicator -->
                <div class="inline-flex items-center px-4 py-2 rounded-full font-semibold text-sm mb-6
                    {{ $glowMetric['status'] === 'positive' ? 'bg-savings-100 text-savings-800 border border-savings-200' : 'bg-spending-100 text-spending-800 border border-spending-200' }}">
                    @if($glowMetric['status'] === 'positive')
                        <span class="mr-2">✓</span> Positive Net Flow
                    @else
                        <span class="mr-2">⚠</span> Negative Net Flow
                    @endif
                </div>

                <!-- Glow Amount -->
                <div class="text-5xl font-bold tracking-tight mb-4
                    {{ $glowMetric['status'] === 'positive' ? 'text-savings-600' : 'text-spending-600' }}">
                    @if($glowMetric['net_flow'] >= 0)
                        +{!! format_currency($glowMetric['net_flow']) !!}
                    @else
                        -{!! format_currency(abs($glowMetric['net_flow'])) !!}
                    @endif
                </div>

                <p class="text-body text-neutral-600 max-w-2xl mb-6">
                    Your net flow this month represents the difference between what you've saved/invested/earned and what you've spent.
                </p>

                <!-- Breakdown -->
                <div class="divider"></div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-6 mt-6">
                    <div>
                        <div class="text-caption uppercase mb-2">Spending</div>
                        <div class="text-heading-3 amount-spending">{!! format_currency($glowMetric['spending']) !!}</div>
                    </div>
                    <div>
                        <div class="text-caption uppercase mb-2">Savings</div>
                        <div class="text-heading-3 amount-savings">{!! format_currency($glowMetric['savings']) !!}</div>
                    </div>
                    <div>
                        <div class="text-caption uppercase mb-2">Investment</div>
                        <div class="text-heading-3 amount-investment">{!! format_currency($glowMetric['investment']) !!}</div>
                    </div>
                    <div>
                        <div class="text-caption uppercase mb-2">Payroll</div>
                        <div class="text-heading-3 text-purple-600">{!! format_currency($glowMetric['payroll']) !!}</div>
                    </div>
                </div>
            </div>

            <!-- Quick Summary Cards -->
            <div class="card fade-in">
                <div class="flex items-center justify-between mb-4">
                    <svg class="w-8 h-8 text-savings-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span class="badge-savings">Savings</span>
                </div>
                <div class="text-heading-2 text-neutral-900 mb-2">{!! format_currency($summary['saved']) !!}</div>
                <div class="text-body-sm text-neutral-600">Saved this month</div>
            </div>

            <div class="card fade-in">
                <div class="flex items-center justify-between mb-4">
                    <svg class="w-8 h-8 text-spending-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                    </svg>
                    <span class="badge-spending">Spending</span>
                </div>
                <div class="text-heading-2 text-neutral-900 mb-2">{!! format_currency($summary['spent']) !!}</div>
                <div class="text-body-sm text-neutral-600">Spent this month</div>
            </div>

            <div class="card fade-in">
                <div class="flex items-center justify-between mb-4">
                    <svg class="w-8 h-8 text-investment-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                    </svg>
                    <span class="badge-investment">Investment</span>
                </div>
                <div class="text-heading-2 text-neutral-900 mb-2">{!! format_currency($summary['invested']) !!}</div>
                <div class="text-body-sm text-neutral-600">Invested this month</div>
            </div>

            <div class="card fade-in">
                <div class="flex items-center justify-between mb-4">
                    <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800">Crypto</span>
                </div>
                <div class="text-heading-2 text-neutral-900 mb-2">{!! format_currency($cryptoTotal) !!}</div>
                <div class="text-body-sm text-neutral-600">Total portfolio value</div>
            </div>

            <!-- Recent Activity Card - Full Width -->
            <div class="card col-span-1 md:col-span-2 lg:col-span-4 fade-in">
                <div class="flex items-center justify-between mb-6">
                    <div class="text-caption uppercase tracking-wide">Recent Activity</div>
                    <a href="{{ route('transactions.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800 transition-colors">
                        View All →
                    </a>
                </div>
                
                @if($recentActivity->count() > 0)
                    <div class="space-y-4">
                        @foreach($recentActivity as $transaction)
                            @php
                                $displayDescription = $transaction['description'] ?? 'Transaction';
                                
                                // Check for transfer - either contains "transfer" or has (From/To) patterns
                                $isTransfer = stripos($displayDescription, 'transfer') !== false || 
                                              stripos($displayDescription, '(From') !== false || 
                                              stripos($displayDescription, '(To') !== false;
                                $fromAccount = null;
                                $toAccount = null;
                                $displayAmount = ($transaction['category'] === 'payroll' && !$isTransfer) ? abs($transaction['amount']) : $transaction['amount'];
                                $isPayrollSource = (isset($transaction['source']) && $transaction['source'] === 'payroll' && in_array($transaction['category'], ['savings', 'investment']));
                                
                                // For transfers, clean up description and extract accounts
                                if ($isTransfer) {
                                    // Remove (From X) and (To X) parts from description
                                    $displayDescription = preg_replace('/\s*\((From|To)\s+\w+\)/i', '', $displayDescription);
                                    $displayDescription = trim($displayDescription);
                                    // If description is empty or just "Transfer", use "Transfer"
                                    if (empty($displayDescription) || strtolower($displayDescription) === 'transfer from to') {
                                        $displayDescription = 'Transfer';
                                    }
                                    $fullTransaction = \App\Models\Transaction::find($transaction['id']);
                                    if ($fullTransaction) {
                                        $fullDesc = $fullTransaction->description;
                                        
                                        // Try multiple extraction patterns to find accounts
                                        if (preg_match('/transfer from (\w+) to (\w+)/i', $fullDesc, $match)) {
                                            // Pattern 1: "transfer from X to Y"
                                            $fromAccount = strtolower(trim($match[1]));
                                            $toAccount = strtolower(trim($match[2]));
                                        } elseif (preg_match('/\(From\s+(\w+)\)/i', $fullDesc, $fromMatch)) {
                                            // Pattern 2: "(From X)" in withdrawal transaction
                                            $fromAccount = strtolower(trim($fromMatch[1]));
                                            
                                            // Get linked deposit transaction to find toAccount
                                            $linkedTx = \App\Models\Transaction::where('parent_transaction_id', $fullTransaction->id)->first();
                                            if ($linkedTx) {
                                                if (preg_match('/\(To\s+(\w+)\)/i', $linkedTx->description, $toMatch)) {
                                                    $toAccount = strtolower(trim($toMatch[1]));
                                                } else {
                                                    // Fallback: use linked transaction's category as toAccount
                                                    $toAccount = $linkedTx->category;
                                                }
                                            }
                                        } elseif (preg_match('/\(To\s+(\w+)\)/i', $fullDesc, $toMatch)) {
                                            // Pattern 3: "(To X)" in deposit transaction
                                            $toAccount = strtolower(trim($toMatch[1]));
                                            
                                            // Get parent withdrawal transaction to find fromAccount
                                            if ($fullTransaction->parent_transaction_id) {
                                                $parentTx = \App\Models\Transaction::find($fullTransaction->parent_transaction_id);
                                                if ($parentTx) {
                                                    if (preg_match('/\(From\s+(\w+)\)/i', $parentTx->description, $fromMatch)) {
                                                        $fromAccount = strtolower(trim($fromMatch[1]));
                                                    } else {
                                                        // Fallback: use parent transaction's category as fromAccount
                                                        $fromAccount = $parentTx->category;
                                                    }
                                                }
                                            }
                                        }
                                        
                                        // Use absolute value for transfers
                                        $displayAmount = abs($transaction['amount']);
                                    }
                                }
                            @endphp
                            
                            <div class="flex items-center justify-between py-4 border-b border-neutral-100 last:border-b-0">
                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-col sm:flex-row sm:items-center gap-2 mb-1">
                                        <span class="text-body font-semibold
                                            {{ $transaction['category'] === 'savings' ? 'text-green-600' : '' }}
                                            {{ $transaction['category'] === 'spending' ? 'text-red-600' : '' }}
                                            {{ $transaction['category'] === 'investment' ? 'text-blue-600' : '' }}
                                            {{ $transaction['category'] === 'payroll' ? 'text-purple-600' : '' }}">
                                            {{ $displayDescription }}
                                        </span>
                                        
                                        <div class="flex items-center gap-2 flex-wrap">
                                        @if($isTransfer && $fromAccount && $toAccount)
                                            <!-- Show both badges for transfers -->
                                            @if($fromAccount === 'savings')
                                                <span class="badge-savings">Savings</span>
                                            @elseif($fromAccount === 'payroll')
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">Payroll</span>
                                            @elseif($fromAccount === 'investment')
                                                <span class="badge-investment">Investment</span>
                                            @endif
                                            
                                            <svg class="w-3 h-3 sm:w-4 sm:h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                                            
                                            <svg class="w-3 h-3 sm:w-4 sm:h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                            </svg>
                                            
                                            @if($transaction['category'] === 'savings')
                                                <span class="badge-savings">Savings</span>
                                            @elseif($transaction['category'] === 'investment')
                                                <span class="badge-investment">Investment</span>
                                            @endif
                                        @else
                                            <!-- Show single badge for non-transfers -->
                                            @if($transaction['category'] === 'savings')
                                                <span class="badge-savings">Savings</span>
                                            @elseif($transaction['category'] === 'spending')
                                                <span class="badge-spending">Spending</span>
                                            @elseif($transaction['category'] === 'payroll')
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">Payroll</span>
                                            @else
                                                <span class="badge-investment">Investment</span>
                                            @endif
                                        @endif
                                        </div>
                                    </div>
                                    <div class="text-body-sm text-neutral-600">{{ $transaction['date'] }}</div>
                                </div>
                                <div class="text-heading-3 font-bold ml-4 flex-shrink-0
                                    {{ $transaction['category'] === 'savings' ? 'text-green-600' : '' }}
                                    {{ $transaction['category'] === 'spending' ? 'text-red-600' : '' }}
                                    {{ $transaction['category'] === 'investment' ? 'text-blue-600' : '' }}
                                    {{ $transaction['category'] === 'payroll' ? 'text-purple-600' : '' }}">
                                    {!! format_currency($displayAmount) !!}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-12">
                        <svg class="w-24 h-24 mx-auto mb-4 text-neutral-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        <p class="text-body text-neutral-600">No transactions yet. Start tracking your finances!</p>
                    </div>
                @endif
            </div>
        </div>
@endsection
