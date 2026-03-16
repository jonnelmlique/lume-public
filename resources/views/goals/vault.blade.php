@extends('layouts.app')

@section('title', 'Vault - Goals')

@section('content')
    <div x-data="vaultManager()">
        
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-4 mb-8">
            <div>
                <h2 class="text-heading-1 text-neutral-900">Your Financial Vault</h2>
                <p class="text-body-sm text-neutral-600 mt-2">Track your goals and celebrate your achievements</p>
            </div>
            <a href="{{ route('goals.create') }}" class="btn-primary inline-flex items-center justify-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                New Goal
            </a>
        </div>

        <!-- Goals Summary -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6 mb-8">
            <div class="card-compact fade-in">
                <div class="flex items-center justify-between mb-3">
                    <div class="bg-neutral-100 rounded-full p-2">
                        <svg class="w-5 h-5 text-neutral-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"></path>
                        </svg>
                    </div>
                </div>
                <p class="text-caption uppercase mb-1">Total Goals</p>
                <h4 class="text-heading-2 text-neutral-900">{{ $summary['total_goals'] }}</h4>
            </div>

            <div class="card-compact fade-in">
                <div class="flex items-center justify-between mb-3">
                    <div class="bg-investment-100 rounded-full p-2">
                        <svg class="w-5 h-5 text-investment-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                        </svg>
                    </div>
                </div>
                <p class="text-caption uppercase mb-1">Active Goals</p>
                <h4 class="text-heading-2 text-investment-600">{{ $summary['active_goals'] }}</h4>
            </div>

            <div class="card-compact fade-in">
                <div class="flex items-center justify-between mb-3">
                    <div class="bg-savings-100 rounded-full p-2">
                        <svg class="w-5 h-5 text-savings-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                </div>
                <p class="text-caption uppercase mb-1">Completed</p>
                <h4 class="text-heading-2 text-savings-600">{{ $summary['completed_goals'] }}</h4>
            </div>

            <div class="card-compact fade-in">
                <div class="flex items-center justify-between mb-3">
                    <div class="bg-gold-100 rounded-full p-2">
                        <svg class="w-5 h-5 text-gold-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
                <p class="text-caption uppercase mb-1">Total Saved</p>
                <h4 class="text-heading-2 text-gold-600">{!! format_currency($summary['total_saved_amount'], null, true) !!}</h4>
            </div>
        </div>

        <!-- Recent Celebrations -->
        @if(count($celebrations) > 0)
        <div class="bg-gold-50 border border-gold-200 rounded-xl p-6 mb-8 fade-in">
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <svg class="w-8 h-8 text-gold-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path>
                    </svg>
                </div>
                <div class="flex-1">
                    <h3 class="text-heading-3 text-neutral-900 mb-3 flex items-center gap-2">
                        <svg class="w-6 h-6 text-gold-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                        </svg>
                        Recent Achievements
                    </h3>
                    <div class="space-y-2">
                        @foreach($celebrations as $celebration)
                        <p class="text-body text-neutral-700">
                            <span class="font-semibold">{{ ucfirst(str_replace('_', ' ', $celebration['goal_type'])) }}</span> - 
                            {{ $celebration['milestone'] }}% milestone reached!
                        </p>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Active Goals -->
        @if(count($activeGoals) > 0)
        <div class="mb-8">
            <h3 class="text-heading-2 text-neutral-900 mb-6">Active Goals</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach($activeGoals as $goal)
                <div class="card hover:shadow-lg transition-smooth fade-in">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <h4 class="text-heading-3 text-neutral-900 capitalize mb-1">
                                {{ str_replace('_', ' ', $goal->goal_type) }}
                            </h4>
                            @if($goal->target_date)
                            <p class="text-body-sm text-neutral-600">
                                Target: {{ \Carbon\Carbon::parse($goal->target_date)->format('M Y') }}
                            </p>
                            @endif
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ route('goals.show', $goal) }}" class="p-2 text-neutral-400 hover:text-neutral-700 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                            </a>
                            <a href="{{ route('goals.edit', $goal) }}" class="p-2 text-neutral-400 hover:text-neutral-700 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                            </a>
                        </div>
                    </div>

                    <!-- Progress -->
                    <div class="mb-4">
                        <div class="flex justify-between items-center mb-2">
                            <span class="text-body-sm text-neutral-600">Progress</span>
                            <span class="text-body-sm font-semibold text-neutral-900">{{ number_format($goal->progress_percentage, 1) }}%</span>
                        </div>
                        <div class="w-full bg-neutral-200 rounded-full h-3">
                            <div class="progress-savings h-3 rounded-full transition-smooth" 
                                 style="width: {{ min($goal->progress_percentage, 100) }}%"></div>
                        </div>
                    </div>

                    <!-- Amounts -->
                    <div class="flex justify-between items-end mb-4">
                        <div>
                            <p class="text-caption uppercase mb-1">Current</p>
                            <p class="text-heading-3 amount-savings">{!! format_currency($goal->current_amount) !!}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-caption uppercase mb-1">Target</p>
                            <p class="text-heading-3 text-neutral-900">{!! format_currency($goal->target_amount) !!}</p>
                        </div>
                    </div>

                    <!-- Quick Contribute -->
                    <div class="pt-4 border-t border-neutral-200">
                        <form @submit.prevent="addContribution({{ $goal->id }}, $refs['amount_{{ $goal->id }}'].value)">
                            <div class="flex gap-2">
                                <input type="number" 
                                       x-ref="amount_{{ $goal->id }}"
                                       step="0.01" 
                                       min="0.01"
                                       placeholder="Amount to add"
                                       class="flex-1 px-3 py-2 border border-neutral-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-neutral-900 focus:border-transparent text-body transition-all">
                                <button type="submit" class="btn-savings px-4 py-2 text-sm whitespace-nowrap">
                                    Add Funds
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @else
        <!-- Empty State -->
        <div class="card text-center py-12 fade-in">
            <svg class="mx-auto h-16 w-16 text-neutral-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"></path>
            </svg>
            <h3 class="text-heading-2 text-neutral-900 mb-2">No goals yet</h3>
            <p class="text-body text-neutral-600 mb-6">Start your journey by creating your first financial goal</p>
            <a href="{{ route('goals.create') }}" class="btn-primary inline-flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Create Your First Goal
            </a>
        </div>
        @endif

        <!-- Goals Nearing Completion -->
        @if(count($nearingCompletion) > 0)
        <div class="mt-8 fade-in">
            <h3 class="text-heading-2 text-neutral-900 mb-6 flex items-center gap-2">
                <svg class="w-7 h-7 text-savings-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                </svg>
                Almost There!
            </h3>
            <div class="card">
                <div class="space-y-4">
                    @foreach($nearingCompletion as $goal)
                    <div class="flex items-center justify-between py-4 border-b border-neutral-100 last:border-0 last:py-0">
                        <div class="flex-1">
                            <h4 class="text-body font-semibold text-neutral-900 capitalize mb-1">{{ str_replace('_', ' ', $goal->goal_type) }}</h4>
                            <p class="text-body-sm text-neutral-600">
                                {!! format_currency($goal->remaining_amount) !!} remaining
                            </p>
                        </div>
                        <div class="text-right">
                            <span class="badge-savings text-lg">
                                {{ number_format($goal->progress_percentage, 1) }}%
                            </span>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif
    </div>

    <script>
        function vaultManager() {
            return {
                async addContribution(goalId, amount) {
                    if (!amount || amount <= 0) {
                        alert('Please enter a valid amount');
                        return;
                    }

                    try {
                        const response = await fetch(`/goals/${goalId}/contribute`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({ amount: parseFloat(amount) })
                        });

                        const data = await response.json();

                        if (data.success) {
                            if (data.celebration) {
                                alert(data.celebration.message);
                            }
                            window.location.reload();
                        } else {
                            alert('Failed to add contribution');
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        alert('An error occurred');
                    }
                }
            };
        }
    </script>
@endsection
