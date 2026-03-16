@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="max-w-4xl mx-auto">
        <div class="mb-8">
            <h2 class="text-heading-1 text-neutral-900">Settings</h2>
            <p class="text-body-sm text-neutral-600 mt-1">Manage your account preferences</p>
        </div>

        <!-- Success Message -->
        @if(session('success'))
            <div class="mb-6 p-4 bg-primary-50 border border-primary-200 rounded-lg">
                <p class="text-body text-primary-900">{{ session('success') }}</p>
            </div>
        @endif

        <!-- Settings Tabs -->
        <div class="flex gap-4 mb-8 border-b border-neutral-200">
            <a href="{{ route('settings.index') }}" 
               class="px-4 py-3 text-sm font-medium border-b-2 border-primary-600 text-primary-600">
                Profile
            </a>
            <a href="{{ route('notifications.preferences') }}" 
               class="px-4 py-3 text-sm font-medium border-b-2 border-transparent text-neutral-600 hover:text-neutral-900">
                Notifications
            </a>
        </div>

        <!-- Profile Settings -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Profile Information -->
            <div class="card">
                <h3 class="text-heading-3 text-neutral-900 mb-6">Profile Information</h3>
                
                <form method="POST" action="{{ route('settings.update-profile') }}">
                    @csrf
                    @method('PUT')

                    <div class="space-y-4">
                        <!-- Name -->
                        <div>
                            <label for="name" class="block text-sm font-medium text-neutral-700 mb-2">
                                Full Name
                            </label>
                            <input 
                                type="text" 
                                id="name" 
                                name="name" 
                                value="{{ old('name', $user->name) }}"
                                required
                                class="w-full px-4 py-2 border border-neutral-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            >
                            @error('name')
                                <p class="mt-1 text-sm text-spending-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Email -->
                        <div>
                            <label for="email" class="block text-sm font-medium text-neutral-700 mb-2">
                                Email Address
                            </label>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                value="{{ old('email', $user->email) }}"
                                required
                                class="w-full px-4 py-2 border border-neutral-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            >
                            @error('email')
                                <p class="mt-1 text-sm text-spending-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Currency -->
                        <div>
                            <label for="currency" class="block text-sm font-medium text-neutral-700 mb-2">
                                Preferred Currency
                            </label>
                            <select 
                                id="currency" 
                                name="currency"
                                class="w-full px-4 py-2 border border-neutral-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            >
                                @foreach($currencies as $code => $details)
                                    <option value="{{ $code }}" {{ old('currency', $user->currency) == $code ? 'selected' : '' }}>
                                        {{ $details['symbol'] }} {{ $details['name'] }} ({{ $code }})
                                    </option>
                                @endforeach
                            </select>
                            @error('currency')
                                <p class="mt-1 text-sm text-spending-600">{{ $message }}</p>
                            @enderror
                            <p class="mt-1 text-xs text-neutral-500">
                                All amounts will be displayed in your preferred currency
                            </p>
                        </div>

                        <button type="submit" class="btn-primary w-full">
                            Update Profile
                        </button>
                    </div>
                </form>
            </div>

            <!-- Change Password -->
            <div class="card">
                <h3 class="text-heading-3 text-neutral-900 mb-6">Change Password</h3>
                
                <form method="POST" action="{{ route('settings.update-password') }}">
                    @csrf
                    @method('PUT')

                    <div class="space-y-4">
                        <!-- Current Password -->
                        <div>
                            <label for="current_password" class="block text-sm font-medium text-neutral-700 mb-2">
                                Current Password
                            </label>
                            <input 
                                type="password" 
                                id="current_password" 
                                name="current_password" 
                                required
                                class="w-full px-4 py-2 border border-neutral-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            >
                            @error('current_password')
                                <p class="mt-1 text-sm text-spending-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- New Password -->
                        <div>
                            <label for="password" class="block text-sm font-medium text-neutral-700 mb-2">
                                New Password
                            </label>
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                required
                                class="w-full px-4 py-2 border border-neutral-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            >
                            @error('password')
                                <p class="mt-1 text-sm text-spending-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Confirm Password -->
                        <div>
                            <label for="password_confirmation" class="block text-sm font-medium text-neutral-700 mb-2">
                                Confirm New Password
                            </label>
                            <input 
                                type="password" 
                                id="password_confirmation" 
                                name="password_confirmation" 
                                required
                                class="w-full px-4 py-2 border border-neutral-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            >
                        </div>

                        <button type="submit" class="btn-primary w-full">
                            Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Account Information -->
        <div class="card mt-6">
            <h3 class="text-heading-3 text-neutral-900 mb-4">Account Information</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <p class="text-sm text-neutral-600 mb-1">Account Created</p>
                    <p class="text-body font-medium text-neutral-900">
                        {{ $user->created_at->format('F j, Y') }}
                    </p>
                </div>
                
                <div>
                    <p class="text-sm text-neutral-600 mb-1">Last Updated</p>
                    <p class="text-body font-medium text-neutral-900">
                        {{ $user->updated_at->diffForHumans() }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-neutral-600 mb-1">Current Currency</p>
                    <p class="text-body font-medium text-neutral-900">
                        {{ $currencies[$user->currency]['symbol'] }} {{ $currencies[$user->currency]['name'] }}
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
