<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Lume</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
</head>
<body class="auth-shell auth-shell-center">
    <div class="max-w-md w-full px-4">
        <!-- Logo and Back -->
        <div class="text-center mb-8">
            <a href="{{ route('home') }}" class="inline-flex items-center text-neutral-600 hover:text-neutral-900 mb-6 transition-colors duration-200">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Back to Home
            </a>
            <div class="flex items-center justify-center mb-4">
                <svg class="w-12 h-12 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
            <h1 class="text-3xl font-bold text-neutral-900">Create Your Account</h1>
            <p class="text-neutral-600 mt-2">Start your financial journey with Lume</p>
        </div>

        <!-- Register Form Card -->
        <div class="auth-panel">
            @if(session('error'))
                <div class="bg-spending-50 border border-spending-200 text-spending-800 rounded-lg p-4 mb-6">
                    {{ session('error') }}
                </div>
            @endif

            @if(session('success'))
                <div class="bg-savings-50 border border-savings-200 text-savings-800 rounded-lg p-4 mb-6">
                    {{ session('success') }}
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" class="space-y-5">
                @csrf

                <!-- Name Field -->
                <div>
                    <label for="name" class="block text-sm font-medium text-neutral-700 mb-2">
                        Full Name
                    </label>
                    <input 
                        type="text" 
                        id="name" 
                        name="name" 
                        value="{{ old('name') }}"
                        required 
                        autofocus
                        class="w-full px-4 py-3 border border-neutral-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all duration-200"
                        placeholder="John Doe"
                    >
                    @error('name')
                        <p class="mt-2 text-sm text-spending-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Email Field -->
                <div>
                    <label for="email" class="block text-sm font-medium text-neutral-700 mb-2">
                        Email Address
                    </label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        value="{{ old('email') }}"
                        required
                        class="w-full px-4 py-3 border border-neutral-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all duration-200"
                        placeholder="you@example.com"
                    >
                    @error('email')
                        <p class="mt-2 text-sm text-spending-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Password Field -->
                <div>
                    <label for="password" class="block text-sm font-medium text-neutral-700 mb-2">
                        Password
                    </label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        required
                        class="w-full px-4 py-3 border border-neutral-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all duration-200"
                        placeholder="••••••••"
                    >
                    @error('password')
                        <p class="mt-2 text-sm text-spending-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-neutral-500">Must be at least 6 characters</p>
                </div>

                <!-- Confirm Password Field -->
                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-neutral-700 mb-2">
                        Confirm Password
                    </label>
                    <input 
                        type="password" 
                        id="password_confirmation" 
                        name="password_confirmation" 
                        required
                        class="w-full px-4 py-3 border border-neutral-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all duration-200"
                        placeholder="••••••••"
                    >
                </div>

                <!-- Currency Selection -->
                <div>
                    <label for="currency" class="block text-sm font-medium text-neutral-700 mb-2">
                        Preferred Currency
                    </label>
                    <select 
                        id="currency" 
                        name="currency"
                        class="w-full px-4 py-3 border border-neutral-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all duration-200"
                    >
                        <option value="USD" {{ old('currency') == 'USD' ? 'selected' : '' }}>$ US Dollar (USD)</option>
                        <option value="EUR" {{ old('currency') == 'EUR' ? 'selected' : '' }}>€ Euro (EUR)</option>
                        <option value="GBP" {{ old('currency') == 'GBP' ? 'selected' : '' }}>£ British Pound (GBP)</option>
                        <option value="JPY" {{ old('currency') == 'JPY' ? 'selected' : '' }}>¥ Japanese Yen (JPY)</option>
                        <option value="CAD" {{ old('currency') == 'CAD' ? 'selected' : '' }}>$ Canadian Dollar (CAD)</option>
                        <option value="AUD" {{ old('currency') == 'AUD' ? 'selected' : '' }}>$ Australian Dollar (AUD)</option>
                        <option value="CHF" {{ old('currency') == 'CHF' ? 'selected' : '' }}>CHF Swiss Franc (CHF)</option>
                        <option value="CNY" {{ old('currency') == 'CNY' ? 'selected' : '' }}>¥ Chinese Yuan (CNY)</option>
                        <option value="PHP" {{ old('currency') == 'PHP' ? 'selected' : '' }}>₱ Philippine Peso (PHP)</option>
                    </select>
                    @error('currency')
                        <p class="mt-2 text-sm text-spending-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Terms and Conditions -->
                <div class="flex items-start">
                    <input 
                        type="checkbox" 
                        id="terms" 
                        name="terms" 
                        required
                        class="w-4 h-4 mt-1 text-primary-600 border-neutral-300 rounded focus:ring-primary-500"
                    >
                    <label for="terms" class="ml-2 text-sm text-neutral-600">
                        I agree to the 
                        <a href="#" class="text-primary-600 hover:text-primary-700 transition-colors duration-200">Terms of Service</a> 
                        and 
                        <a href="#" class="text-primary-600 hover:text-primary-700 transition-colors duration-200">Privacy Policy</a>
                    </label>
                </div>

                <!-- Submit Button -->
                <button 
                    type="submit" 
                    class="w-full bg-primary-600 text-white px-6 py-3 rounded-lg hover:bg-primary-700 font-medium transition-colors duration-200 shadow-sm hover:shadow-md"
                >
                    Create Account
                </button>
            </form>

            <!-- Sign In Link -->
            <div class="mt-6 text-center">
                <p class="text-sm text-neutral-600">
                    Already have an account? 
                    <a href="{{ route('login') }}" class="text-primary-600 hover:text-primary-700 font-medium transition-colors duration-200">
                        Sign in
                    </a>
                </p>
            </div>
        </div>

        <!-- Features -->
        <div class="mt-6 rounded-xl border border-slate-200 bg-white/85 p-4 backdrop-blur-sm">
            <div class="grid grid-cols-3 gap-4 text-center">
                <div>
                    <svg class="w-6 h-6 mx-auto mb-1 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <p class="text-xs text-neutral-600">Secure</p>
                </div>
                <div>
                    <svg class="w-6 h-6 mx-auto mb-1 text-savings-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    <p class="text-xs text-neutral-600">Track</p>
                </div>
                <div>
                    <svg class="w-6 h-6 mx-auto mb-1 text-investment-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                    </svg>
                    <p class="text-xs text-neutral-600">Grow</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
