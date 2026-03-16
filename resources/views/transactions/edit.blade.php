@extends('layouts.app')

@section('title', 'Edit Transaction')

@push('styles')
    <style>
        .form-container {
            background: white;
            border-radius: 24px;
            padding: 40px;
            max-width: 500px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            margin: 0 auto;
        }

        .form-header {
            text-align: center;
            margin-bottom: 32px;
        }

        .form-header h1 {
            font-size: 2rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 8px;
        }

        .form-header p {
            color: #6b7280;
            font-size: 1rem;
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            font-size: 0.875rem;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 1rem;
            transition: border-color 0.2s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .category-selector {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .category-option {
            position: relative;
        }

        .category-option input[type="radio"] {
            position: absolute;
            opacity: 0;
        }

        .category-option label {
            display: block;
            padding: 16px 12px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            font-weight: 600;
        }

        .category-option input[type="radio"]:checked + label {
            border-color: #667eea;
            background: #f3f4f6;
        }

        .category-option.spending input[type="radio"]:checked + label {
            border-color: #ef4444;
            background: #fee2e2;
            color: #991b1b;
        }

        .category-option.savings input[type="radio"]:checked + label {
            border-color: #10b981;
            background: #d1fae5;
            color: #065f46;
        }

        .category-option.investment input[type="radio"]:checked + label {
            border-color: #3b82f6;
            background: #dbeafe;
            color: #1e40af;
        }

        .category-option.payroll input[type="radio"]:checked + label {
            border-color: #8b5cf6;
            background: #ede9fe;
            color: #5b21b6;
        }

        .error-message {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.875rem;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 32px;
        }

        .btn {
            flex: 1;
            padding: 14px 24px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-1px);
        }

        .btn-primary:disabled {
            background: #9ca3af;
            cursor: not-allowed;
            transform: none;
        }

        .btn-secondary {
            background: #e5e7eb;
            color: #374151;
        }

        .btn-secondary:hover {
            background: #d1d5db;
        }

        .input-wrapper {
            position: relative;
        }

        .currency-symbol {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #6b7280;
            font-weight: 600;
        }

        .input-wrapper input {
            padding-left: 32px;
        }
    </style>
@endpush

@section('content')
    <div class="max-w-2xl mx-auto py-8">
        <div class="mb-6">
            <a href="{{ route('transactions.index') }}" class="inline-flex items-center text-neutral-600 hover:text-neutral-900 transition-colors">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Back to Ledger
            </a>
        </div>
        
        <div class="form-container" x-data="{ 
        amount: '{{ old('amount', $transaction->amount) }}', 
        category: '{{ old('category', $transaction->category) }}',
        source: '{{ old('source', $transaction->source ?? 'liquid_balance') }}',
        description: '{{ old('description', $transaction->description) }}',
        transaction_date: '{{ old('transaction_date', $transaction->transaction_date->format('Y-m-d')) }}',
        submitting: false,
        isValid() {
            return this.amount > 0 && this.category !== '';
        }
    }">
        <div class="form-header">
            <h1>Edit Transaction</h1>
            <p>Update transaction details</p>
        </div>

        @if($errors->any())
            <div class="error-message">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('transactions.update', $transaction->id) }}" method="POST" @submit="submitting = true">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="amount">Amount *</label>
                <div class="input-wrapper">
                    <span class="currency-symbol">{!! currency_symbol() !!}</span>
                    <input 
                        type="number" 
                        id="amount" 
                        name="amount" 
                        step="0.01" 
                        min="0.01" 
                        placeholder="0.00"
                        x-model="amount"
                        required
                    >
                </div>
            </div>

            <div class="form-group">
                <label>Category *</label>
                <div class="category-selector">
                    <div class="category-option spending">
                        <input 
                            type="radio" 
                            id="spending" 
                            name="category" 
                            value="spending"
                            x-model="category"
                            required
                        >
                        <label for="spending">
                            <svg class="w-6 h-6 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                            </svg>
                            Spending
                        </label>
                    </div>
                    <div class="category-option savings">
                        <input 
                            type="radio" 
                            id="savings" 
                            name="category" 
                            value="savings"
                            x-model="category"
                            required
                        >
                        <label for="savings">
                            <svg class="w-6 h-6 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            Savings
                        </label>
                    </div>
                    <div class="category-option investment">
                        <input 
                            type="radio" 
                            id="investment" 
                            name="category" 
                            value="investment"
                            x-model="category"
                            required
                        >
                        <label for="investment">
                            <svg class="w-6 h-6 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                            </svg>
                            Investment
                        </label>
                    </div>
                    <div class="category-option payroll">
                        <input 
                            type="radio" 
                            id="payroll" 
                            name="category" 
                            value="payroll"
                            x-model="category"
                            required
                        >
                        <label for="payroll">
                            <svg class="w-6 h-6 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Payroll
                        </label>
                    </div>
                </div>
            </div>

            <!-- Source Selector (Only for Spending) -->
            <div class="form-group" x-show="category === 'spending'" x-transition>
                <label for="source">Source of Funds *</label>
                <select 
                    id="source" 
                    name="source" 
                    x-model="source"
                    :required="category === 'spending'"
                >
                    <option value="liquid_balance">Liquid Balance</option>
                    <option value="savings">Savings</option>
                    <option value="investment">Investment</option>
                    <option value="payroll">Payroll</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea 
                    id="description" 
                    name="description" 
                    placeholder="Enter transaction details..."
                    x-model="description"
                ></textarea>
            </div>

            <div class="form-group">
                <label for="transaction_date">Transaction Date</label>
                <input 
                    type="date" 
                    id="transaction_date" 
                    name="transaction_date" 
                    x-model="transaction_date"
                    max="{{ date('Y-m-d') }}"
                >
            </div>

            <div class="form-actions">
                <a href="{{ route('transactions.index') }}" class="btn btn-secondary">Cancel</a>
                <button 
                    type="submit" 
                    class="btn btn-primary"
                    :disabled="!isValid() || submitting"
                    x-text="submitting ? 'Updating...' : 'Update Transaction'"
                >
                </button>
            </div>
        </form>
    </div>
    </div>
@endsection
