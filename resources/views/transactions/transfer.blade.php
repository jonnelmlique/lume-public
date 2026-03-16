@extends('layouts.app')

@section('title', 'Transfer Funds')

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

        .transfer-visual {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
            margin: 24px 0;
            padding: 20px;
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            border-radius: 16px;
        }

        .transfer-box {
            flex: 1;
            text-align: center;
            padding: 16px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .transfer-box.from {
            border: 2px solid #8b5cf6;
        }

        .transfer-box.to {
            border: 2px solid #10b981;
        }

        .transfer-box.from.payroll {
            border-color: #8b5cf6;
        }

        .transfer-box.from.savings {
            border-color: #10b981;
        }

        .transfer-box.to.payroll {
            border-color: #8b5cf6;
        }

        .transfer-box.to.savings {
            border-color: #10b981;
        }

        .transfer-label {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            color: #6b7280;
            margin-bottom: 4px;
        }

        .transfer-category {
            font-size: 1.125rem;
            font-weight: 700;
        }

        .transfer-box.from.payroll .transfer-category {
            color: #8b5cf6;
        }

        .transfer-box.from.savings .transfer-category {
            color: #10b981;
        }

        .transfer-box.to.payroll .transfer-category {
            color: #8b5cf6;
        }

        .transfer-box.to.savings .transfer-category {
            color: #10b981;
        }

        .transfer-arrow {
            font-size: 2rem;
            color: #667eea;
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

        .info-box {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 24px;
        }

        .info-box p {
            color: #0c4a6e;
            font-size: 0.875rem;
            line-height: 1.5;
            margin: 0;
        }

        .info-icon {
            display: inline-block;
            margin-right: 8px;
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
            amount: '{{ old('amount') }}',
            fromAccount: '{{ old('from_account', 'payroll') }}',
            toAccount: '{{ old('to_account', 'savings') }}',
            description: '{{ old('description') }}',
            transaction_date: '{{ old('transaction_date', date('Y-m-d')) }}',
            submitting: false,
            payrollBalance: {{ $payrollBalance }},
            savingsBalance: {{ $savingsBalance }},
            getFromLabel() {
                return this.fromAccount === 'payroll' ? 'Payroll' : 'Savings';
            },
            getToLabel() {
                return this.toAccount === 'payroll' ? 'Payroll' : 'Savings';
            },
            getFromBalance() {
                return this.fromAccount === 'payroll' ? this.payrollBalance : this.savingsBalance;
            },
            getToBalance() {
                return this.toAccount === 'payroll' ? this.payrollBalance : this.savingsBalance;
            },
            swapAccounts() {
                const temp = this.fromAccount;
                this.fromAccount = this.toAccount;
                this.toAccount = temp;
            },
            isValid() {
                return this.amount > 0 && this.fromAccount !== this.toAccount;
            }
        }">
            <div class="form-header">
                <h1>Transfer Funds</h1>
                <p>Move funds between Payroll and Savings</p>
            </div>

            <div class="transfer-visual">
                <div class="transfer-box from" :class="fromAccount">
                    <div class="transfer-label">From</div>
                    <div class="transfer-category" x-text="getFromLabel()"></div>
                    <div class="text-sm text-gray-600 mt-1">
                        Balance: <span class="font-semibold">{!! currency_symbol() !!}<span x-text="getFromBalance().toFixed(2)"></span></span>
                    </div>
                </div>
                <div class="transfer-arrow" @click="swapAccounts()" style="cursor: pointer;" title="Swap accounts">⇄</div>
                <div class="transfer-box to" :class="toAccount">
                    <div class="transfer-label">To</div>
                    <div class="transfer-category" x-text="getToLabel()"></div>
                    <div class="text-sm text-gray-600 mt-1">
                        Balance: <span class="font-semibold">{!! currency_symbol() !!}<span x-text="getToBalance().toFixed(2)"></span></span>
                    </div>
                </div>
            </div>

            <div class="info-box">
                <p>
                    <span class="info-icon">💡</span>
                    Click the ⇄ arrow to swap accounts. Transfer amount will be deducted from source and added to destination.
                </p>
            </div>

            <div x-show="fromAccount === toAccount" class="error-message" style="display: none;">
                ⚠️ Cannot transfer to the same account. Please select different accounts.
            </div>

            @if($errors->any())
                <div class="error-message">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('transactions.transfer.store') }}" method="POST" @submit="submitting = true">
                @csrf

                <!-- Hidden inputs for account selection -->
                <input type="hidden" name="from_account" x-model="fromAccount">
                <input type="hidden" name="to_account" x-model="toAccount">

                <div class="grid grid-cols-2 gap-4 mb-6">
                    <div class="form-group mb-0">
                        <label for="from_account_select">From Account *</label>
                        <select 
                            id="from_account_select" 
                            x-model="fromAccount"
                            class="w-full px-4 py-2 border-2 border-neutral-300 rounded-lg focus:outline-none focus:border-indigo-600 transition-colors"
                            required
                        >
                            <option value="payroll">Payroll</option>
                            <option value="savings">Savings</option>
                        </select>
                    </div>

                    <div class="form-group mb-0">
                        <label for="to_account_select">To Account *</label>
                        <select 
                            id="to_account_select" 
                            x-model="toAccount"
                            class="w-full px-4 py-2 border-2 border-neutral-300 rounded-lg focus:outline-none focus:border-indigo-600 transition-colors"
                            required
                        >
                            <option value="payroll">Payroll</option>
                            <option value="savings">Savings</option>
                        </select>
                    </div>
                </div>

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
                    <label for="description">Description (Optional)</label>
                    <textarea 
                        id="description" 
                        name="description" 
                        placeholder="E.g., Monthly savings allocation..."
                        x-model="description"
                    ></textarea>
                </div>

                <div class="form-group">
                    <label for="transaction_date">Transfer Date</label>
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
                        x-text="submitting ? 'Transferring...' : 'Transfer Funds'"
                    >
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
