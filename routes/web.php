<?php

use App\Http\Controllers\ContributionController;
use App\Http\Controllers\CryptoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProjectionController;
use App\Http\Controllers\ToolsController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard.pulse');
    }
    return view('landing');
})->name('home');

// Authentication routes
Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::post('/login', function (Request $request) {
    $validator = Validator::make($request->all(), [
        'email' => 'required|email',
        'password' => 'required|string|min:6',
    ]);

    if ($validator->fails()) {
        return redirect()->back()
            ->withErrors($validator)
            ->withInput($request->only('email'));
    }

    $credentials = $request->only('email', 'password');
    $remember = $request->has('remember');

    if (Auth::attempt($credentials, $remember)) {
        $request->session()->regenerate();
        return redirect()->intended(route('dashboard.pulse'));
    }

    return redirect()->back()
        ->withErrors(['email' => 'The provided credentials do not match our records.'])
        ->withInput($request->only('email'));
});

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect()->route('home');
})->name('logout');

// Registration routes
Route::get('/register', function () {
    return view('auth.register');
})->name('register');

Route::post('/register', function (Request $request) {
    $validator = Validator::make($request->all(), [
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email',
        'password' => 'required|string|min:6|confirmed',
        'currency' => 'required|string|in:USD,EUR,GBP,JPY,CAD,AUD,CHF,CNY,PHP',
        'terms' => 'accepted',
    ]);

    if ($validator->fails()) {
        return redirect()->back()
            ->withErrors($validator)
            ->withInput($request->except('password', 'password_confirmation'));
    }

    // Create the user
    $user = \App\Models\User::create([
        'name' => $request->name,
        'email' => $request->email,
        'password' => bcrypt($request->password),
        'currency' => $request->currency,
    ]);

    // Log the user in
    Auth::login($user);
    $request->session()->regenerate();

    // Redirect to dashboard
    return redirect()->route('dashboard.pulse');
});

// Dashboard and transaction routes
Route::middleware(['auth'])->group(function () {
    // Dashboard routes
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.pulse');
    Route::get('/dashboard/glow-metric', [DashboardController::class, 'getGlowMetric'])->name('dashboard.glow-metric');
    Route::get('/dashboard/quick-summary', [DashboardController::class, 'getQuickSummary'])->name('dashboard.quick-summary');
    Route::get('/dashboard/recent-activity', [DashboardController::class, 'getRecentActivity'])->name('dashboard.recent-activity');
    Route::get('/dashboard/historical-net-flow', [DashboardController::class, 'getHistoricalNetFlow'])->name('dashboard.historical-net-flow');
    
    // Transaction routes (Ledger)
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/{id}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
    Route::put('/transactions/{id}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('/transactions/{id}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
    Route::get('/transactions/statistics', [TransactionController::class, 'getStatistics'])->name('transactions.statistics');
    Route::post('/transactions/quick-add', [TransactionController::class, 'quickAdd'])->name('transactions.quick-add');
    
    // Transfer routes
    Route::get('/transactions/transfer', [TransactionController::class, 'showTransfer'])->name('transactions.transfer');
    Route::post('/transactions/transfer', [TransactionController::class, 'transfer'])->name('transactions.transfer.store');
    
    // Projection routes (Growth)
    Route::get('/projections', [ProjectionController::class, 'index'])->name('projections.index');
    Route::get('/projections/get-projections', [ProjectionController::class, 'getProjections'])->name('projections.get-projections');
    Route::get('/projections/portfolio-breakdown', [ProjectionController::class, 'getPortfolioBreakdown'])->name('projections.portfolio-breakdown');
    Route::get('/projections/yearly-growth', [ProjectionController::class, 'getYearlyGrowth'])->name('projections.yearly-growth');
    Route::get('/projections/chart-data', [ProjectionController::class, 'getChartData'])->name('projections.chart-data');
    Route::post('/projections/calculate-roi', [ProjectionController::class, 'calculateROI'])->name('projections.calculate-roi');
    
    // Goal routes (Vault)
    Route::get('/goals', [GoalController::class, 'index'])->name('goals.index');
    Route::get('/goals/create', [GoalController::class, 'create'])->name('goals.create');
    Route::post('/goals', [GoalController::class, 'store'])->name('goals.store');
    Route::get('/goals/{goal}', [GoalController::class, 'show'])->name('goals.show');
    Route::get('/goals/{goal}/edit', [GoalController::class, 'edit'])->name('goals.edit');
    Route::put('/goals/{goal}', [GoalController::class, 'update'])->name('goals.update');
    Route::delete('/goals/{goal}', [GoalController::class, 'destroy'])->name('goals.destroy');
    Route::post('/goals/{goal}/contribute', [GoalController::class, 'addContribution'])->name('goals.contribute');
    Route::get('/goals-summary', [GoalController::class, 'getSummary'])->name('goals.summary');
    Route::get('/goals-active', [GoalController::class, 'getActiveGoals'])->name('goals.active');
    Route::get('/goals-celebrations', [GoalController::class, 'getCelebrations'])->name('goals.celebrations');
    Route::get('/goals-recommendations', [GoalController::class, 'getRecommendations'])->name('goals.recommendations');
    
    // Crypto routes
    Route::get('/crypto', [CryptoController::class, 'index'])->name('crypto.index');
    Route::get('/crypto/create', [CryptoController::class, 'create'])->name('crypto.create');
    Route::post('/crypto', [CryptoController::class, 'store'])->name('crypto.store');
    Route::get('/crypto/{id}/edit', [CryptoController::class, 'edit'])->name('crypto.edit');
    Route::put('/crypto/{id}', [CryptoController::class, 'update'])->name('crypto.update');
    Route::delete('/crypto/{id}', [CryptoController::class, 'destroy'])->name('crypto.destroy');
    
    // Contribution routes
    Route::get('/contributions', [ContributionController::class, 'index'])->name('contributions.index');
    Route::get('/contributions/create', [ContributionController::class, 'create'])->name('contributions.create');
    Route::post('/contributions', [ContributionController::class, 'store'])->name('contributions.store');
    Route::get('/contributions/{id}/edit', [ContributionController::class, 'edit'])->name('contributions.edit');
    Route::put('/contributions/{id}', [ContributionController::class, 'update'])->name('contributions.update');
    Route::delete('/contributions/{id}', [ContributionController::class, 'destroy'])->name('contributions.destroy');
    
    // Note routes
    Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
    Route::get('/notes/create', [NoteController::class, 'create'])->name('notes.create');
    Route::post('/notes', [NoteController::class, 'store'])->name('notes.store');
    Route::get('/notes/{id}/edit', [NoteController::class, 'edit'])->name('notes.edit');
    Route::put('/notes/{id}', [NoteController::class, 'update'])->name('notes.update');
    Route::delete('/notes/{id}', [NoteController::class, 'destroy'])->name('notes.destroy');
    
    // Tools route
    Route::get('/tools', [ToolsController::class, 'index'])->name('tools.index');
    
    // Notification routes
    Route::get('/notifications/preferences', [NotificationController::class, 'showPreferences'])->name('notifications.preferences');
    Route::post('/notifications/preferences', [NotificationController::class, 'updatePreferences'])->name('notifications.preferences.update');
    Route::get('/notifications/weekly-analysis', [NotificationController::class, 'getWeeklyAnalysis'])->name('notifications.weekly-analysis');
    Route::post('/notifications/test', [NotificationController::class, 'sendTestNotification'])->name('notifications.test');
    
    // Settings routes
    Route::get('/settings', [App\Http\Controllers\SettingsController::class, 'index'])->name('settings.index');
    Route::get('/profile', [App\Http\Controllers\SettingsController::class, 'profile'])->name('profile');
    Route::put('/settings/profile', [App\Http\Controllers\SettingsController::class, 'updateProfile'])->name('settings.update-profile');
    Route::put('/settings/password', [App\Http\Controllers\SettingsController::class, 'updatePassword'])->name('settings.update-password');
    Route::put('/settings/notifications', [App\Http\Controllers\SettingsController::class, 'updateNotifications'])->name('settings.update-notifications');
    
    // Bank connection placeholder
    Route::get('/bank/connect', function () {
        return 'Bank Connection (Coming Soon)';
    })->name('bank.connect');
});

