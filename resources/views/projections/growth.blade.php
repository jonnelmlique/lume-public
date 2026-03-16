@extends('layouts.app')

@section('title', 'Growth Projections')

@push('styles')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
@endpush

@section('content')
    <div x-data="projectionManager()">
        
        <!-- Page Header -->
        <div class="mb-8">
            <h2 class="text-heading-1 text-neutral-900 mb-2">Growth Projections</h2>
            <p class="text-body text-neutral-600">Visualize your financial future with compound interest projections</p>
        </div>

        <!-- Current Investment Summary -->
        <div class="card mb-8 fade-in">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <p class="text-caption uppercase mb-2">Current Investments</p>
                    <p class="text-heading-2 amount-investment">
                        {!! format_currency($currentInvestments) !!}
                    </p>
                </div>
                <div>
                    <p class="text-caption uppercase mb-2">Monthly Contribution</p>
                    <p class="text-heading-2 amount-savings">
                        {!! format_currency($projections['monthly_contribution'] ?? 0) !!}
                    </p>
                </div>
                <div>
                    <p class="text-caption uppercase mb-2">Expected Return</p>
                    <p class="text-heading-2 amount-investment">
                        {{ number_format($interestRate, 1) }}%
                    </p>
                </div>
            </div>
        </div>

        <!-- Projection Controls -->
        <div class="card mb-8 fade-in">
            <h3 class="text-heading-3 text-neutral-900 mb-6">Customize Projections</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-body-sm font-semibold text-neutral-700 mb-2">Annual Return Rate (%)</label>
                    <input type="number" 
                           x-model.number="customInterestRate" 
                           @change="updateProjections()"
                           step="0.1" 
                           min="0" 
                           max="100"
                           class="w-full px-4 py-2 border border-neutral-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-neutral-900 focus:border-transparent transition-all">
                </div>
                <div>
                    <label class="block text-body-sm font-semibold text-neutral-700 mb-2">Monthly Contribution ($)</label>
                    <input type="number" 
                           x-model.number="customMonthlyContribution" 
                           @change="updateProjections()"
                           step="50" 
                           min="0"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Years to Project</label>
                    <select x-model="selectedTimeframe" 
                            @change="updateChart()"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                        <option value="5">5 Years</option>
                        <option value="10">10 Years</option>
                        <option value="20">20 Years</option>
                        <option value="30">30 Years</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Projection Milestones -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            @foreach($projections['projections'] as $year => $projection)
                <div class="bg-gradient-to-br from-blue-500 to-purple-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-sm font-medium opacity-90">{{ $year }}-Year Projection</p>
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                        </svg>
                    </div>
                    <p class="text-4xl font-bold mb-2">
                        {!! format_currency($projection['total_value']) !!}
                    </p>
                    <div class="text-sm opacity-90 space-y-1">
                        <p>Principal: {!! format_currency($projection['principal']) !!}</p>
                        <p>Contributions: {!! format_currency($projection['contributions']) !!}</p>
                        <p>Interest: {!! format_currency($projection['interest_earned']) !!}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Compound Interest Chart -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-8">
            <h3 class="text-lg font-semibold text-gray-900 mb-6">Growth Over Time</h3>
            <div class="relative" style="height: 400px;">
                <canvas id="growthChart"></canvas>
            </div>
        </div>

        <!-- Portfolio Breakdown -->
        @if(!empty($portfolioBreakdown['investments']) && count($portfolioBreakdown['investments']) > 0)
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-8">
            <h3 class="text-lg font-semibold text-gray-900 mb-6">Portfolio Breakdown</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Pie Chart -->
                <div>
                    <div class="relative" style="height: 300px;">
                        <canvas id="portfolioChart"></canvas>
                    </div>
                </div>
                
                <!-- Portfolio Details -->
                <div class="space-y-4">
                    @foreach($portfolioBreakdown['investments'] as $investment)
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                        <div class="flex items-center space-x-3">
                            <div class="w-4 h-4 rounded-full" style="background-color: {{ $investment['color'] ?? '#3B82F6' }};"></div>
                            <div>
                                <p class="font-medium text-gray-900">{{ $investment['type'] }}</p>
                                <p class="text-sm text-gray-600">{!! format_currency($investment['amount']) !!}</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold text-gray-900">{{ number_format($investment['percentage'], 1) }}%</p>
                        </div>
                    </div>
                    @endforeach
                    
                    <div class="mt-6 pt-6 border-t border-gray-200">
                        <div class="flex items-center justify-between">
                            <p class="font-semibold text-gray-900">Total Portfolio Value</p>
                            <p class="text-2xl font-bold text-blue-600">
                                {!! format_currency($portfolioBreakdown['total_investments']) !!}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @else
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-12 text-center">
            <svg class="w-24 h-24 mx-auto mb-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
            <h3 class="text-xl font-semibold text-gray-900 mb-2">No Investment Data Yet</h3>
            <p class="text-gray-600 mb-6">Start adding investment transactions to see your portfolio breakdown</p>
            <a href="{{ route('transactions.create') }}" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-purple-600 to-blue-600 text-white font-medium rounded-lg hover:from-purple-700 hover:to-blue-700 transition">
                Add Investment Transaction
            </a>
        </div>
        @endif

    </div>

    <script>
        function projectionManager() {
            return {
                customInterestRate: {{ $interestRate }},
                customMonthlyContribution: {{ $projections['monthly_contribution'] ?? 0 }},
                selectedTimeframe: 20,
                growthChart: null,
                portfolioChart: null,

                init() {
                    this.initializeGrowthChart();
                    this.initializePortfolioChart();
                },

                initializeGrowthChart() {
                    const ctx = document.getElementById('growthChart');
                    if (!ctx) return;

                    const yearlyData = @json($yearlyGrowth);
                    
                    this.growthChart = new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: yearlyData.map(d => 'Year ' + d.year),
                            datasets: [{
                                label: 'Total Value',
                                data: yearlyData.map(d => d.total_value),
                                borderColor: 'rgb(59, 130, 246)',
                                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                                tension: 0.4,
                                fill: true
                            }, {
                                label: 'Principal + Contributions',
                                data: yearlyData.map(d => d.principal + d.contributions),
                                borderColor: 'rgb(168, 85, 247)',
                                backgroundColor: 'rgba(168, 85, 247, 0.1)',
                                tension: 0.4,
                                fill: true,
                                borderDash: [5, 5]
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'top',
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            return context.dataset.label + ': $' + context.parsed.y.toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
                                        }
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        callback: function(value) {
                                            return '$' + value.toFixed(0).replace(/\d(?=(\d{3})+$)/g, '$&,');
                                        }
                                    }
                                }
                            }
                        }
                    });
                },

                initializePortfolioChart() {
                    const ctx = document.getElementById('portfolioChart');
                    if (!ctx) return;

                    const portfolioData = @json($portfolioBreakdown);
                    
                    if (!portfolioData.investments || portfolioData.investments.length === 0) {
                        return;
                    }

                    this.portfolioChart = new Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels: portfolioData.investments.map(i => i.type),
                            datasets: [{
                                data: portfolioData.investments.map(i => i.percentage),
                                backgroundColor: portfolioData.investments.map(i => i.color || '#3B82F6'),
                                borderWidth: 2,
                                borderColor: '#ffffff'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            const investment = portfolioData.investments[context.dataIndex];
                                            return context.label + ': $' + investment.amount.toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,') + ' (' + context.parsed.toFixed(1) + '%)';
                                        }
                                    }
                                }
                            }
                        }
                    });
                },

                async updateProjections() {
                    // Fetch updated projections
                    const response = await fetch('{{ route('projections.get-projections') }}?' + new URLSearchParams({
                        interest_rate: this.customInterestRate,
                        monthly_contribution: this.customMonthlyContribution,
                        years: [5, 10, 20]
                    }));
                    
                    const data = await response.json();
                    if (data.success) {
                        // Update the page (reload for simplicity)
                        window.location.href = '{{ route('projections.index') }}?' + new URLSearchParams({
                            interest_rate: this.customInterestRate,
                            monthly_contribution: this.customMonthlyContribution
                        });
                    }
                },

                updateChart() {
                    // Update chart based on selected timeframe
                    // This would fetch new data and update the chart
                    console.log('Updating chart for', this.selectedTimeframe, 'years');
                }
            }
        }
    </script>
@endsection
