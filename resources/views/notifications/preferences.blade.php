@extends('layouts.app')

@section('title', 'Notification Preferences')

@section('content')
    <div class="max-w-4xl mx-auto">
        <div class="mb-8">
            <h2 class="text-heading-1 text-neutral-900">Notification Preferences</h2>
            <p class="text-body-sm text-neutral-600 mt-1">Manage how you receive notifications</p>
        </div>

        @if(session('success'))
            <div class="mb-6 p-4 bg-primary-50 border border-primary-200 rounded-lg">
                <p class="text-body text-primary-900">{{ session('success') }}</p>
            </div>
        @endif

        <div class="card">
            <form action="{{ route('notifications.preferences.update') }}" method="POST" class="space-y-6">
                @csrf

                <!-- Weekly Analysis -->
                <div class="flex items-center justify-between py-4 border-b border-neutral-200">
                    <div class="flex items-start gap-4 flex-1">
                        <div class="flex-shrink-0 w-12 h-12 rounded-lg bg-investment-100 flex items-center justify-center">
                            <svg class="w-6 h-6 text-investment-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-heading-3 text-neutral-900 mb-1">Weekly Investment Analysis</h3>
                            <p class="text-body-sm text-neutral-600">Receive weekly summaries of your investment activity and financial progress</p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer ml-4">
                        <input type="checkbox" 
                               name="weekly_analysis" 
                               value="1"
                               {{ old('weekly_analysis', $preferences['weekly_analysis'] ?? true) ? 'checked' : '' }}
                               class="sr-only peer">
                        <div class="w-11 h-6 bg-neutral-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-neutral-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                    </label>
                </div>

                <!-- Goal Milestones -->
                <div class="flex items-center justify-between py-4 border-b border-neutral-200">
                    <div class="flex items-start gap-4 flex-1">
                        <div class="flex-shrink-0 w-12 h-12 rounded-lg bg-savings-100 flex items-center justify-center">
                            <svg class="w-6 h-6 text-savings-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-heading-3 text-neutral-900 mb-1">Goal Milestones</h3>
                            <p class="text-body-sm text-neutral-600">Get notified when you reach 50% and 100% of your savings goals</p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer ml-4">
                        <input type="checkbox" 
                               name="goal_milestones" 
                               value="1"
                               {{ old('goal_milestones', $preferences['goal_milestones'] ?? true) ? 'checked' : '' }}
                               class="sr-only peer">
                        <div class="w-11 h-6 bg-neutral-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-neutral-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                    </label>
                </div>

                <!-- Spending Alerts -->
                <div class="flex items-center justify-between py-4 border-b border-neutral-200">
                    <div class="flex items-start gap-4 flex-1">
                        <div class="flex-shrink-0 w-12 h-12 rounded-lg bg-spending-100 flex items-center justify-center">
                            <svg class="w-6 h-6 text-spending-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-heading-3 text-neutral-900 mb-1">Spending Alerts</h3>
                            <p class="text-body-sm text-neutral-600">Receive alerts when your spending increases significantly</p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer ml-4">
                        <input type="checkbox" 
                               name="spending_alerts" 
                               value="1"
                               {{ old('spending_alerts', $preferences['spending_alerts'] ?? true) ? 'checked' : '' }}
                               class="sr-only peer">
                        <div class="w-11 h-6 bg-neutral-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-neutral-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                    </label>
                </div>

                <!-- Investment Updates -->
                <div class="flex items-center justify-between py-4">
                    <div class="flex items-start gap-4 flex-1">
                        <div class="flex-shrink-0 w-12 h-12 rounded-lg bg-investment-100 flex items-center justify-center">
                            <svg class="w-6 h-6 text-investment-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-heading-3 text-neutral-900 mb-1">Investment Updates</h3>
                            <p class="text-body-sm text-neutral-600">Stay informed about changes in your investment activity</p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer ml-4">
                        <input type="checkbox" 
                               name="investment_updates" 
                               value="1"
                               {{ old('investment_updates', $preferences['investment_updates'] ?? true) ? 'checked' : '' }}
                               class="sr-only peer">
                        <div class="w-11 h-6 bg-neutral-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-neutral-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                    </label>
                </div>

                @if ($errors->any())
                    <div class="alert-error mt-6">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="flex justify-end gap-3 pt-6 border-t border-neutral-200">
                    <a href="{{ route('dashboard.pulse') }}" class="btn-secondary">
                        Cancel
                    </a>
                    <button type="submit" class="btn-primary">
                        Save Preferences
                    </button>
                </div>
            </form>
        </div>

        <!-- Notification Preview -->
        <div class="card mt-6">
            <h2 class="text-heading-2 text-neutral-900 mb-6">Notification Examples</h2>
            <div class="space-y-4">
                <!-- Weekly Analysis Example -->
                <div class="p-4 border-l-4 border-investment-500 bg-investment-50 rounded-lg">
                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0 w-10 h-10 rounded-full bg-investment-100 flex items-center justify-center">
                            <svg class="w-5 h-5 text-investment-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h4 class="text-heading-3 text-investment-800 mb-1">Weekly Investment Analysis</h4>
                            <p class="text-body text-neutral-700 mb-2">Great job! Your investment activity increased by 15.5% this week.</p>
                            <p class="text-caption text-neutral-500">Week Ending Feb 9, 2026</p>
                        </div>
                    </div>
                </div>

                <!-- Goal Milestone Example -->
                <div class="p-4 border-l-4 border-savings-500 bg-savings-50 rounded-lg">
                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0 w-10 h-10 rounded-full bg-savings-100 flex items-center justify-center">
                            <svg class="w-5 h-5 text-savings-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h4 class="text-heading-3 text-savings-800 mb-1">Milestone Reached!</h4>
                            <p class="text-body text-neutral-700 mb-2">You've reached 50% of your Emergency Fund goal!</p>
                            <p class="text-caption text-neutral-500">Just now</p>
                        </div>
                    </div>
                </div>

                <!-- Spending Alert Example -->
                <div class="p-4 border-l-4 border-spending-500 bg-spending-50 rounded-lg">
                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0 w-10 h-10 rounded-full bg-spending-100 flex items-center justify-center">
                            <svg class="w-5 h-5 text-spending-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h4 class="text-heading-3 text-spending-800 mb-1">Spending Alert</h4>
                            <p class="text-body text-neutral-700 mb-2">Your spending increased by 25% this week. Review your expenses to stay on track.</p>
                            <p class="text-caption text-neutral-500">2 hours ago</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
