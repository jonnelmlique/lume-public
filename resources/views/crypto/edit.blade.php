@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center mb-2">
            <a href="{{ route('crypto.index') }}" class="text-indigo-600 hover:text-indigo-900 mr-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <h1 class="text-3xl font-bold text-gray-900">Edit Crypto Holding</h1>
        </div>
        <p class="text-sm text-gray-600 ml-9">Update your {{ $holding->crypto_name }} holding</p>
    </div>

    <!-- Error Messages -->
    @if($errors->any())
        <div class="mb-6 bg-red-100 border-l-4 border-red-500 text-red-700 p-4" role="alert">
            <p class="font-bold">Please fix the following errors:</p>
            <ul class="mt-2 list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form -->
    <form action="{{ route('crypto.update', $holding->id) }}" 
          method="POST" 
          class="bg-white shadow rounded-lg p-6"
          x-data="{ submitting: false }"
          @submit="submitting = true">
        @csrf
        @method('PUT')

        <!-- Cryptocurrency Selection -->
        <div class="mb-6">
            <label for="crypto_symbol" class="block text-sm font-medium text-gray-700 mb-2">
                Cryptocurrency <span class="text-red-600">*</span>
            </label>
            <select name="crypto_symbol" 
                    id="crypto_symbol" 
                    required
                    class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                <option value="">Select a cryptocurrency</option>
                @foreach($cryptos as $symbol => $name)
                    <option value="{{ $symbol }}" {{ (old('crypto_symbol', $holding->crypto_symbol) == $symbol) ? 'selected' : '' }}>
                        {{ $symbol }} - {{ $name }}
                    </option>
                @endforeach
            </select>
            @error('crypto_symbol')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Quantity -->
        <div class="mb-6">
            <label for="quantity" class="block text-sm font-medium text-gray-700 mb-2">
                Quantity <span class="text-red-600">*</span>
            </label>
            <input type="number" 
                   name="quantity" 
                   id="quantity" 
                   step="0.00000001"
                   value="{{ old('quantity', $holding->quantity) }}"
                   required
                   placeholder="0.00000000"
                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
            @error('quantity')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
            <p class="mt-1 text-sm text-gray-500">Enter the amount of cryptocurrency you own</p>
        </div>

        <!-- Purchase Price -->
        <div class="mb-6">
            <label for="purchase_price" class="block text-sm font-medium text-gray-700 mb-2">
                Purchase Price (₱) <span class="text-red-600">*</span>
            </label>
            <input type="number" 
                   name="purchase_price" 
                   id="purchase_price" 
                   step="0.01"
                   value="{{ old('purchase_price', $holding->purchase_price) }}"
                   required
                   placeholder="0.00"
                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
            @error('purchase_price')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
            <p class="mt-1 text-sm text-gray-500">Price per unit when you purchased</p>
        </div>

        <!-- Current Price -->
        <div class="mb-6">
            <label for="current_price" class="block text-sm font-medium text-gray-700 mb-2">
                Current Price (₱)
            </label>
            <input type="number" 
                   name="current_price" 
                   id="current_price" 
                   step="0.01"
                   value="{{ old('current_price', $holding->current_price) }}"
                   placeholder="0.00"
                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
            @error('current_price')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
            <p class="mt-1 text-sm text-gray-500">Update to reflect current market price</p>
        </div>

        <!-- Purchase Date -->
        <div class="mb-6">
            <label for="purchase_date" class="block text-sm font-medium text-gray-700 mb-2">
                Purchase Date
            </label>
            <input type="date" 
                   name="purchase_date" 
                   id="purchase_date" 
                   value="{{ old('purchase_date', $holding->purchase_date->format('Y-m-d')) }}"
                   max="{{ date('Y-m-d') }}"
                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
            @error('purchase_date')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Current Stats (Read-only) -->
        <div class="mb-6 bg-gray-50 rounded-lg p-4 border border-gray-200">
            <h3 class="text-sm font-medium text-gray-700 mb-3">Current Performance</h3>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <p class="text-sm text-gray-500">Total Value</p>
                    <p class="text-lg font-semibold text-gray-900">₱{{ number_format($holding->total_value, 2) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Profit/Loss</p>
                    <p class="text-lg font-semibold {{ $holding->profit_loss >= 0 ? 'text-green-600' : 'text-red-600' }}">
                        ₱{{ number_format($holding->profit_loss, 2) }} ({{ number_format($holding->profit_loss_percentage, 2) }}%)
                    </p>
                </div>
            </div>
        </div>

        <!-- Form Actions -->
        <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-200">
            <a href="{{ route('crypto.index') }}" 
               class="inline-flex justify-center py-2 px-4 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                Cancel
            </a>
            <button type="submit" 
                    :disabled="submitting"
                    class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed">
                <span x-show="!submitting">Update Crypto</span>
                <span x-show="submitting">Updating...</span>
            </button>
        </div>
    </form>
</div>
@endsection
