@extends('layouts.app')

@section('title', 'Edit Contribution')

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
            grid-template-columns: repeat(3, 1fr);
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

        .category-option.sss input[type="radio"]:checked + label {
            border-color: #3b82f6;
            background: #dbeafe;
            color: #1e40af;
        }

        .category-option.pagibig input[type="radio"]:checked + label {
            border-color: #10b981;
            background: #d1fae5;
            color: #065f46;
        }

        .category-option.philhealth input[type="radio"]:checked + label {
            border-color: #ef4444;
            background: #fee2e2;
            color: #991b1b;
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
            <a href="{{ route('contributions.index') }}" class="inline-flex items-center text-neutral-600 hover:text-neutral-900 transition-colors">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Back to Contributions
            </a>
        </div>
        
        <div class="form-container" x-data="{ 
            amount: '{{ old('amount', $contribution->amount) }}', 
            type: '{{ old('type', $contribution->type) }}',
            description: '{{ old('description', $contribution->description) }}',
            contribution_date: '{{ old('contribution_date', $contribution->contribution_date->format('Y-m-d')) }}',
            submitting: false,
            isValid() {
                return this.amount > 0 && this.type !== '';
            }
        }">
            <div class="form-header">
                <h1>Edit Contribution</h1>
                <p>Update your contribution details</p>
            </div>

            @if($errors->any())
                <div class="error-message">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('contributions.update', $contribution->id) }}" method="POST" @submit="submitting = true">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label>Contribution Type *</label>
                    <div class="category-selector">
                        <div class="category-option sss">
                            <input 
                                type="radio" 
                                id="sss" 
                                name="type" 
                                value="sss"
                                x-model="type"
                                required
                            >
                            <label for="sss">
                                <svg class="w-6 h-6 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                                SSS
                            </label>
                        </div>
                        <div class="category-option pagibig">
                            <input 
                                type="radio" 
                                id="pagibig" 
                                name="type" 
                                value="pagibig"
                                x-model="type"
                                required
                            >
                            <label for="pagibig">
                                <svg class="w-6 h-6 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                </svg>
                                Pag-IBIG
                            </label>
                        </div>
                        <div class="category-option philhealth">
                            <input 
                                type="radio" 
                                id="philhealth" 
                                name="type" 
                                value="philhealth"
                                x-model="type"
                                required
                            >
                            <label for="philhealth">
                                <svg class="w-6 h-6 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                </svg>
                                PhilHealth
                            </label>
                        </div>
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
                    <label for="contribution_date">Contribution Date</label>
                    <input 
                        type="date" 
                        id="contribution_date" 
                        name="contribution_date" 
                        x-model="contribution_date"
                        max="{{ date('Y-m-d') }}"
                    >
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea 
                        id="description" 
                        name="description" 
                        placeholder="Add any notes about this contribution..."
                        x-model="description"
                    ></textarea>
                </div>

                <div class="form-actions">
                    <a href="{{ route('contributions.index') }}" class="btn btn-secondary">Cancel</a>
                    <button 
                        type="submit" 
                        class="btn btn-primary"
                        :disabled="!isValid() || submitting"
                        x-text="submitting ? 'Updating...' : 'Update Contribution'"
                    >
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
