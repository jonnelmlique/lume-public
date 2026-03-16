<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * DashboardController
 * 
 * Handles the main Pulse dashboard display with Glow Metric,
 * quick summary statistics, and recent activity.
 * 
 * Requirements: 3.1, 3.2, 3.3, 3.4, 3.5
 */
class DashboardController extends Controller
{
    protected DashboardService $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    /**
     * Display the main Pulse dashboard
     * 
     * Requirements: 3.1, 3.2, 3.3, 3.4, 3.5
     * 
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        try {
            $userId = Auth::id();
            \Log::info('Dashboard accessed', ['user_id' => $userId]);
            
            $dashboardData = $this->dashboardService->getDashboardData($userId);

            return view('dashboard.pulse', [
                'glowMetric' => $dashboardData['glow_metric'],
                'summary' => $dashboardData['quick_summary'],
                'recentActivity' => $dashboardData['recent_activity'],
                'cryptoTotal' => $dashboardData['crypto_total'],
                'user' => Auth::user(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to load dashboard', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return back()->with('error', 'Unable to load dashboard. Please try again.');
        }
    }

    /**
     * Get Glow Metric data (for AJAX requests)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getGlowMetric(Request $request)
    {
        try {
            $userId = Auth::id();
            $glowMetric = $this->dashboardService->calculateGlowMetric($userId);

            return response()->json($glowMetric);
        } catch (\Exception $e) {
            \Log::error('Failed to calculate Glow Metric', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to calculate Glow Metric.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get quick summary data (for AJAX requests)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getQuickSummary(Request $request)
    {
        try {
            $userId = Auth::id();
            $summary = $this->dashboardService->getQuickSummary($userId);

            return response()->json($summary);
        } catch (\Exception $e) {
            \Log::error('Failed to get quick summary', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to load summary.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get recent activity data (for AJAX requests)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRecentActivity(Request $request)
    {
        try {
            $userId = Auth::id();
            $limit = $request->input('limit', 5);
            $recentActivity = $this->dashboardService->getRecentActivity($userId, $limit);

            return response()->json($recentActivity);
        } catch (\Exception $e) {
            \Log::error('Failed to get recent activity', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to load recent activity.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get historical net flow data (for charts)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getHistoricalNetFlow(Request $request)
    {
        try {
            $userId = Auth::id();
            $months = $request->input('months', 6);
            $historicalData = $this->dashboardService->getHistoricalNetFlow($userId, $months);

            return response()->json($historicalData);
        } catch (\Exception $e) {
            \Log::error('Failed to get historical net flow', [
                'user_id' => Auth::id(),
                'months' => $request->input('months', 6),
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to load historical data.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
