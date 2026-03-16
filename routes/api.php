<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Authentication routes
Route::group(['prefix' => 'auth'], function () {
    // Public authentication endpoints
    Route::post('login', [AuthController::class, 'login']);
    Route::post('register', [AuthController::class, 'register']);
    
    // Protected authentication endpoints
    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::get('me', [AuthController::class, 'me']);
        Route::get('check-session', [AuthController::class, 'checkSession']);
    });
});

// Protected API routes that require authentication
Route::middleware('auth:api')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    
    // Export routes
    Route::get('/export/transactions', [\App\Http\Controllers\ExportController::class, 'exportTransactions']);
    Route::get('/export/goals', [\App\Http\Controllers\ExportController::class, 'exportGoals']);
    Route::get('/export/summary', [\App\Http\Controllers\ExportController::class, 'exportSummary']);
});