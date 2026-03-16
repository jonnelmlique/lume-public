@extends('layouts.app')

@section('title', 'Crypto Portfolio - Lume')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Crypto Portfolio</h1>
        <p class="mt-1 text-sm text-gray-600">Track your cryptocurrency holdings</p>
    </div>

    <!-- Success/Error Messages -->
    @if(session('success'))
        <div class="mb-6 bg-green-100 border-l-4 border-green-500 text-green-700 p-4" role="alert">
            <p>{{ session('success') }}</p>
        </div>
    @endif

    @if(session('info'))
        <div class="mb-6 bg-blue-100 border-l-4 border-blue-500 text-blue-700 p-4" role="alert">
            <p>{{ session('info') }}</p>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-6 bg-red-100 border-l-4 border-red-500 text-red-700 p-4" role="alert">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Portfolio Summary -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="text-sm font-medium text-gray-500 mb-1">Total Invested</div>
            <div class="text-2xl font-bold text-gray-900">₱{{ number_format($totalInvested, 2) }}</div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="text-sm font-medium text-gray-500 mb-1">Current Value</div>
            <div class="text-2xl font-bold text-gray-900">₱{{ number_format($totalCurrentValue, 2) }}</div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="text-sm font-medium text-gray-500 mb-1">Total P/L</div>
            <div class="text-2xl font-bold {{ $totalProfitLoss >= 0 ? 'text-green-600' : 'text-red-600' }}">
                ₱{{ number_format($totalProfitLoss, 2) }}
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="text-sm font-medium text-gray-500 mb-1">Total P/L %</div>
            <div class="text-2xl font-bold {{ $totalProfitLossPercentage >= 0 ? 'text-green-600' : 'text-red-600' }}">
                {{ number_format($totalProfitLossPercentage, 2) }}%
            </div>
        </div>
    </div>

    <!-- Crypto Summary by Coin -->
    @if(!$holdings->isEmpty() && $cryptoSummary->isNotEmpty())
        <div class="mb-8">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Holdings by Cryptocurrency</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($cryptoSummary as $crypto)
                    <div class="bg-white rounded-lg shadow hover:shadow-lg transition-shadow p-6">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 h-12 w-12 bg-gradient-to-br from-indigo-400 to-indigo-600 rounded-full flex items-center justify-center">
                                    <span class="text-white font-bold text-sm">{{ $crypto['symbol'] }}</span>
                                </div>
                                <div class="ml-3">
                                    <div class="text-lg font-semibold text-gray-900">{{ $crypto['name'] }}</div>
                                    <div class="text-sm text-gray-500">{{ $crypto['holdings_count'] }} {{ $crypto['holdings_count'] == 1 ? 'holding' : 'holdings' }}</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="space-y-3">
                            <div>
                                <div class="text-xs font-medium text-gray-500 mb-1">Total Quantity</div>
                                <div class="text-xl font-bold text-gray-900">{{ number_format($crypto['total_quantity'], 8) }}</div>
                            </div>
                            
                            <div class="flex justify-between items-end pt-2 border-t border-gray-100">
                                <div>
                                    <div class="text-xs font-medium text-gray-500 mb-1">Total Value</div>
                                    <div class="text-lg font-semibold text-gray-900">₱{{ number_format($crypto['total_value'], 2) }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs font-medium text-gray-500 mb-1">P/L</div>
                                    <div class="text-sm font-semibold {{ $crypto['profit_loss'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                        ₱{{ number_format($crypto['profit_loss'], 2) }}
                                        <span class="text-xs">({{ number_format($crypto['profit_loss_percentage'], 2) }}%)</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Holdings List -->
    @if($holdings->isEmpty())
        <div class="bg-white rounded-lg shadow p-12 text-center">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900">No crypto holdings</h3>
            <p class="mt-1 text-sm text-gray-500">Get started by adding your first cryptocurrency holding.</p>
            <div class="mt-6">
                <a href="{{ route('crypto.create') }}" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    Add Crypto
                </a>
            </div>
        </div>
    @else
        <div class="mb-4">
            <h2 class="text-xl font-bold text-gray-900">Detailed Holdings</h2>
            <p class="text-sm text-gray-600">All individual cryptocurrency purchases</p>
        </div>
        <div class="bg-white shadow rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Crypto</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Quantity</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Purchase Price</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Current Price</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total Value</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">P/L</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">P/L %</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Purchase Date</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($holdings as $holding)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10 bg-indigo-100 rounded-full flex items-center justify-center">
                                        <span class="text-indigo-800 font-bold text-xs">{{ $holding->crypto_symbol }}</span>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">{{ $holding->crypto_name }}</div>
                                        <div class="text-sm text-gray-500">{{ $holding->crypto_symbol }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">
                                {{ number_format($holding->quantity, 8) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">
                                ₱{{ number_format($holding->purchase_price, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">
                                ₱{{ number_format($holding->current_price ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 text-right">
                                ₱{{ number_format($holding->total_value, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                                <span class="font-medium {{ $holding->profit_loss >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                    ₱{{ number_format($holding->profit_loss, 2) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                                <span class="font-medium {{ $holding->profit_loss_percentage >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                    {{ number_format($holding->profit_loss_percentage, 2) }}%
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-right">
                                {{ $holding->purchase_date->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex justify-end space-x-2">
                                    <a href="{{ route('crypto.edit', $holding->id) }}" 
                                       class="text-indigo-600 hover:text-indigo-900">
                                        Edit
                                    </a>
                                    <form action="{{ route('crypto.destroy', $holding->id) }}" 
                                          method="POST" 
                                          class="inline"
                                          onsubmit="return confirm('Are you sure you want to delete this crypto holding?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-900">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

    <!-- Floating Add Button -->
    <a href="{{ route('crypto.create') }}" 
       class="fixed bottom-28 md:bottom-24 right-6 md:right-8 w-16 h-16 bg-neutral-900 hover:bg-neutral-800 text-white rounded-full flex items-center justify-center text-3xl shadow-xl hover:scale-110 transition-all focus-ring z-[60]">
        +
    </a>
@endsection
