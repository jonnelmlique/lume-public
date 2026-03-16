@extends('layouts.app')

@section('title', 'Goal Details')

@push('styles')
    <style>
        .progress-circle {
            transform: rotate(-90deg);
        }
    </style>
@endpush

@section('content')
    <div class="max-w-5xl mx-auto" x-data="goalDetail()">
        
        <!-- Header -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-4">
                    <a href="{{ route('goals.index') }}" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                        </svg>
                    </a>
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900 capitalize">{{ str_replace('_', ' ', $goal->goal_type) }}</h2>
                        <p class="mt-1 text-sm text-gray-600">Track your progress and add contributions</p>
                    </div>
                </div>
                <div class="flex space-x-3">
                    <a href="{{ route('goals.edit', $goal) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 font-medium rounded-lg hover:bg-gray-50 transition">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                        </svg>
                        Edit
                    </a>
                    <form action="{{ route('goals.destroy', $goal) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this goal?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex items-center px-4 py-2 border border-red-300 text-red-700 font-medium rounded-lg hover:bg-red-50 transition">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                            Delete
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Left Column - Progress Circle -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-md p-8 border border-gray-100 text-center sticky top-8">
                    <!-- Progress Circle -->
                    <div class="relative inline-flex items-center justify-center mb-6">
                        <svg class="w-48 h-48">
                            <circle cx="96" cy="96" r="88" stroke="#E5E7EB" stroke-width="12" fill="none" />
                            <circle cx="96" cy="96" r="88" 
                                    stroke="url(#gradient)" 
                                    stroke-width="12" 
                                    fill="none" 
                                    class="progress-circle"
                                    stroke-dasharray="{{ 2 * 3.14159 * 88 }}"
                                    stroke-dashoffset="{{ 2 * 3.14159 * 88 * (1 - min($progress, 100) / 100) }}"
                                    stroke-linecap="round" />
                            <defs>
                                <linearGradient id="gradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" style="stop-color:#9333EA;stop-opacity:1" />
                                    <stop offset="100%" style="stop-color:#3B82F6;stop-opacity:1" />
                                </linearGradient>
                            </defs>
                        </svg>
                        <div class="absolute">
                            <div class="text-4xl font-bold text-gray-900">{{ number_format($progress, 0) }}%</div>
                            <div class="text-sm text-gray-500 mt-1">Complete</div>
                        </div>
                    </div>

                    <!-- Milestone Badges -->
                    <div class="space-y-2 mb-6">
                        @if($goal->milestone_50_reached)
                        <div class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                            </svg>
                            Halfway There!
                        </div>
                        @endif
                        @if($goal->milestone_100_reached)
                        <div class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                            </svg>
                            Goal Completed!
                        </div>
                        @endif
                    </div>

                    <!-- On Track Status -->
                    @if($onTrack)
                    <div class="flex items-center justify-center space-x-2 text-green-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span class="text-sm font-medium">On Track</span>
                    </div>
                    @else
                    <div class="flex items-center justify-center space-x-2 text-orange-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        <span class="text-sm font-medium">Needs Attention</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Right Column - Details & Actions -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Amount Details -->
                <div class="bg-white rounded-xl shadow-md border border-gray-100 overflow-hidden">
                    <div class="px-6 py-4 bg-gradient-to-r from-purple-600 to-blue-600">
                        <h3 class="text-lg font-semibold text-white">Financial Details</h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-2 gap-6">
                            <div>
                                <p class="text-sm text-gray-600 mb-1">Current Amount</p>
                                <p class="text-2xl font-bold text-purple-600">{!! format_currency($goal->current_amount) !!}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600 mb-1">Target Amount</p>
                                <p class="text-2xl font-bold text-gray-900">{!! format_currency($goal->target_amount) !!}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600 mb-1">Remaining</p>
                                <p class="text-2xl font-bold text-orange-600">{!! format_currency($remaining) !!}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600 mb-1">Required Monthly</p>
                                <p class="text-2xl font-bold text-blue-600">{!! format_currency($requiredMonthlySavings) !!}</p>
                            </div>
                        </div>
                        @if($goal->target_date)
                        <div class="mt-6 pt-6 border-t border-gray-100">
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-600">Target Date</span>
                                <span class="text-sm font-medium text-gray-900">{{ \Carbon\Carbon::parse($goal->target_date)->format('F j, Y') }}</span>
                            </div>
                            <div class="flex items-center justify-between mt-2">
                                <span class="text-sm text-gray-600">Days Remaining</span>
                                <span class="text-sm font-medium text-gray-900">{{ max(0, \Carbon\Carbon::now()->diffInDays($goal->target_date, false)) }} days</span>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Add Contribution -->
                <div class="bg-white rounded-xl shadow-md border border-gray-100 overflow-hidden">
                    <div class="px-6 py-4 bg-gradient-to-r from-green-600 to-teal-600">
                        <h3 class="text-lg font-semibold text-white">Add Contribution</h3>
                    </div>
                    <div class="p-6">
                        <form @submit.prevent="addContribution()">
                            <div class="space-y-4">
                                <div>
                                    <label for="amount" class="block text-sm font-medium text-gray-700 mb-2">
                                        Amount
                                    </label>
                                    <div class="relative">
                                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 font-medium">{!! currency_symbol() !!}</span>
                                        <input type="number" 
                                               id="amount"
                                               x-model="contributionAmount"
                                               step="0.01" 
                                               min="0.01"
                                               required
                                               class="w-full pl-8 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                               placeholder="0.00">
                                    </div>
                                </div>
                                <button type="submit" 
                                        :disabled="loading"
                                        :class="loading ? 'opacity-50 cursor-not-allowed' : ''"
                                        class="w-full px-6 py-3 bg-purple-600 hover:bg-purple-700 text-white font-medium rounded-lg shadow-sm transition">
                                    <span x-show="!loading">Add Contribution</span>
                                    <span x-show="loading">Adding...</span>
                                </button>
                            </div>
                        </form>
                        <p class="mt-4 text-sm text-gray-500 text-center">
                            💡 Regular contributions help you reach your goal faster
                        </p>
                    </div>
                </div>

                <!-- Progress Timeline -->
                <div class="bg-white rounded-xl shadow-md border border-gray-100 overflow-hidden">
                    <div class="px-6 py-4 bg-gray-50 border-b border-gray-100">
                        <h3 class="text-lg font-semibold text-gray-900">Progress Milestones</h3>
                    </div>
                    <div class="p-6">
                        <div class="space-y-4">
                            <!-- 25% Milestone -->
                            <div class="flex items-start">
                                <div class="flex-shrink-0">
                                    @if($progress >= 25)
                                    <div class="w-8 h-8 rounded-full bg-green-100 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    </div>
                                    @else
                                    <div class="w-8 h-8 rounded-full bg-gray-200"></div>
                                    @endif
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-900">25% Complete</p>
                                    <p class="text-xs text-gray-500">{!! format_currency($goal->target_amount * 0.25) !!}</p>
                                </div>
                            </div>

                            <!-- 50% Milestone -->
                            <div class="flex items-start">
                                <div class="flex-shrink-0">
                                    @if($progress >= 50)
                                    <div class="w-8 h-8 rounded-full bg-green-100 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    </div>
                                    @else
                                    <div class="w-8 h-8 rounded-full bg-gray-200"></div>
                                    @endif
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-900">50% Complete</p>
                                    <p class="text-xs text-gray-500">{!! format_currency($goal->target_amount * 0.50) !!}</p>
                                </div>
                            </div>

                            <!-- 75% Milestone -->
                            <div class="flex items-start">
                                <div class="flex-shrink-0">
                                    @if($progress >= 75)
                                    <div class="w-8 h-8 rounded-full bg-green-100 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    </div>
                                    @else
                                    <div class="w-8 h-8 rounded-full bg-gray-200"></div>
                                    @endif
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-900">75% Complete</p>
                                    <p class="text-xs text-gray-500">{!! format_currency($goal->target_amount * 0.75) !!}</p>
                                </div>
                            </div>

                            <!-- 100% Milestone -->
                            <div class="flex items-start">
                                <div class="flex-shrink-0">
                                    @if($progress >= 100)
                                    <div class="w-8 h-8 rounded-full bg-green-100 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    </div>
                                    @else
                                    <div class="w-8 h-8 rounded-full bg-gray-200"></div>
                                    @endif
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-900">100% Complete</p>
                                    <p class="text-xs text-gray-500">{!! format_currency($goal->target_amount) !!}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function goalDetail() {
            return {
                contributionAmount: '',
                loading: false,

                async addContribution() {
                    if (!this.contributionAmount || this.contributionAmount <= 0) {
                        alert('Please enter a valid amount');
                        return;
                    }

                    this.loading = true;

                    try {
                        const response = await fetch('{{ route('goals.contribute', $goal) }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({ 
                                amount: parseFloat(this.contributionAmount) 
                            })
                        });

                        const data = await response.json();

                        if (data.success) {
                            // Show celebration if milestone reached
                            if (data.celebration) {
                                alert(data.celebration.message);
                            }
                            
                            // Reload page to show updated progress
                            window.location.reload();
                        } else {
                            alert(data.message || 'Failed to add contribution');
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        alert('An error occurred while adding the contribution');
                    } finally {
                        this.loading = false;
                    }
                }
            };
        }
    </script>
@endsection
