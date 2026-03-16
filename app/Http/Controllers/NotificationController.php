<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controller;
use App\Services\NotificationService;

class NotificationController extends Controller
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->middleware('auth');
        $this->notificationService = $notificationService;
    }

    /**
     * Display the notification preferences form
     *
     * @return \Illuminate\View\View
     */
    public function showPreferences()
    {
        try {
            $user = Auth::user();
            $preferences = $this->notificationService->getPreferences($user);

            return view('notifications.preferences', [
                'preferences' => $preferences
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to load notification preferences', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            
            return back()->with('error', 'Unable to load notification preferences. Please try again.');
        }
    }

    /**
     * Update notification preferences
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updatePreferences(Request $request)
    {
        try {
            $user = Auth::user();

            // Convert checkbox values to boolean
            $preferences = [
                'weekly_analysis' => $request->has('weekly_analysis'),
                'goal_milestones' => $request->has('goal_milestones'),
                'spending_alerts' => $request->has('spending_alerts'),
                'investment_updates' => $request->has('investment_updates'),
            ];

            $success = $this->notificationService->updatePreferences($user, $preferences);

            if ($success) {
                \Log::info('Notification preferences updated', [
                    'user_id' => $user->id,
                    'preferences' => $preferences
                ]);
                
                return redirect()
                    ->route('notifications.preferences')
                    ->with('success', 'Notification preferences updated successfully.');
            }

            return redirect()
                ->route('notifications.preferences')
                ->withErrors(['error' => 'Failed to update preferences. Please try again.']);
        } catch (\Exception $e) {
            \Log::error('Failed to update notification preferences', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return back()->with('error', 'Unable to update notification preferences. Please try again.');
        }
    }

    /**
     * Get weekly analysis for the current user
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getWeeklyAnalysis()
    {
        try {
            $user = Auth::user();
            $analysis = $this->notificationService->generateWeeklyAnalysis($user);

            return response()->json([
                'success' => true,
                'data' => $analysis
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to get weekly analysis', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to generate weekly analysis.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Send test notification to preview notification format
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendTestNotification(Request $request)
    {
        $request->validate([
            'type' => 'required|in:weekly_analysis,goal_milestone'
        ]);

        try {
            $user = Auth::user();
            $notification = null;

            if ($request->type === 'weekly_analysis') {
                $notification = $this->notificationService->sendWeeklyAnalysis($user);
            } elseif ($request->type === 'goal_milestone') {
                $notification = $this->notificationService->sendGoalMilestone(
                    $user, 
                    'emergency_fund', 
                    50.0
                );
            }

            if ($notification) {
                \Log::info('Test notification sent', [
                    'user_id' => $user->id,
                    'notification_type' => $request->type
                ]);
                
                return response()->json([
                    'success' => true,
                    'notification' => $notification
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Notification is disabled in your preferences.'
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Failed to send test notification', [
                'user_id' => Auth::id(),
                'notification_type' => $request->type ?? null,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to send test notification.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
