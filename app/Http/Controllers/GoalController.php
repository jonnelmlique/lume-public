<?php

namespace App\Http\Controllers;

use App\Models\Goal;
use App\Services\GoalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

/**
 * GoalController
 * 
 * Handles goal management operations including CRUD, progress tracking,
 * milestone detection, and goal completion celebrations.
 * 
 * Requirements: 7.1, 7.2, 7.3, 7.5
 */
class GoalController extends Controller
{
    protected GoalService $goalService;

    public function __construct(GoalService $goalService)
    {
        $this->goalService = $goalService;
    }

    /**
     * Display the Vault (goals management) page
     * 
     * Requirements: 7.1, 7.5
     * 
     * @return \Illuminate\View\View
     */
    public function index()
    {
        try {
            $userId = Auth::id();
            \Log::info('Goals vault accessed', ['user_id' => $userId]);
            
            // Get goals summary
            $summary = $this->goalService->getGoalsSummary($userId);
            
            // Get active goals ordered by progress
            $activeGoals = $this->goalService->getActiveGoalsByProgress($userId, 'desc');
            
            // Get goals nearing completion (>= 80% progress)
            $nearingCompletion = $this->goalService->getGoalsNearingCompletion($userId, 80);
            
            // Get recent milestone celebrations from all goals
            $allGoals = Goal::where('user_id', $userId)->get();
            $celebrations = [];
            foreach ($allGoals as $goal) {
                if ($goal->milestone_50_reached || $goal->milestone_100_reached) {
                    $celebrations[] = [
                        'goal_type' => $goal->goal_type,
                        'milestone' => $goal->milestone_100_reached ? 100 : 50,
                    ];
                }
            }
            $celebrations = array_slice($celebrations, 0, 5);

            return view('goals.vault', [
                'summary' => $summary,
                'activeGoals' => $activeGoals,
                'nearingCompletion' => $nearingCompletion,
                'celebrations' => $celebrations,
                'user' => Auth::user(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to load goals vault', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return back()->with('error', 'Unable to load goals. Please try again.');
        }
    }

    /**
     * Show the form for creating a new goal
     * 
     * Requirements: 7.1
     * 
     * @return \Illuminate\View\View
     */
    public function create()
    {
        try {
            return view('goals.create', [
                'goalTypes' => ['emergency_fund', 'vacation', 'home_purchase', 'retirement', 'debt_payoff', 'other']
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to load goal creation form', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            
            return back()->with('error', 'Unable to load goal creation form. Please try again.');
        }
    }

    /**
     * Store a newly created goal
     * 
     * Requirements: 7.1, 7.2
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'type' => 'required|string|in:emergency_fund,vacation,home_purchase,retirement,debt_payoff,other',
                'target_amount' => 'required|numeric|min:0.01',
                'target_date' => 'nullable|date|after:today',
                'current_amount' => 'nullable|numeric|min:0',
            ]);

            if ($validator->fails()) {
                return back()->withErrors($validator)->withInput();
            }

            $userId = Auth::id();
            
            $goal = Goal::create([
                'user_id' => $userId,
                'name' => $request->name ?? ucfirst(str_replace('_', ' ', $request->type)),
                'goal_type' => $request->type,
                'target_amount' => $request->target_amount,
                'current_amount' => $request->current_amount ?? 0,
                'target_date' => $request->target_date,
                'milestone_50_reached' => false,
                'milestone_100_reached' => false,
            ]);

            // Update milestones if current amount is already set
            if ($goal->current_amount > 0) {
                $this->goalService->updateGoalMilestones($goal);
            }

            \Log::info('Goal created', [
                'user_id' => $userId,
                'goal_id' => $goal->id,
                'goal_type' => $goal->goal_type,
                'target_amount' => $goal->target_amount
            ]);

            return redirect()->route('goals.index')->with('success', 'Goal created successfully!');
        } catch (\Exception $e) {
            \Log::error('Failed to create goal', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return back()->with('error', 'Unable to create goal. Please try again.');
        }
    }

    /**
     * Display the specified goal
     * 
     * Requirements: 7.1, 7.2
     * 
     * @param Goal $goal
     * @return \Illuminate\View\View
     */
    public function show(Goal $goal)
    {
        // Ensure user owns this goal
        if ($goal->user_id !== Auth::id()) {
            return redirect()->back()->with('error', 'Unauthorized access to goal.')->setStatusCode(403);
        }

        try {

            // Calculate progress metrics
            $progress = $this->goalService->calculateProgress($goal->current_amount, $goal->target_amount);
            $remaining = $this->goalService->calculateRemainingAmount($goal->current_amount, $goal->target_amount);
            $requiredMonthlySavings = $this->goalService->calculateRequiredMonthlySavings($goal);
            $onTrack = $this->goalService->isGoalOnTrack($goal);

            return view('goals.show', [
                'goal' => $goal,
                'progress' => $progress,
                'remaining' => $remaining,
                'requiredMonthlySavings' => $requiredMonthlySavings,
                'onTrack' => $onTrack,
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to load goal details', [
                'user_id' => Auth::id(),
                'goal_id' => $goal->id ?? null,
                'error' => $e->getMessage()
            ]);
            
            return back()->with('error', 'Unable to load goal details. Please try again.');
        }
    }

    /**
     * Show the form for editing a goal
     * 
     * Requirements: 7.1
     * 
     * @param Goal $goal
     * @return \Illuminate\View\View
     */
    public function edit(Goal $goal)
    {
        // Ensure user owns this goal
        if ($goal->user_id !== Auth::id()) {
            return redirect()->back()->with('error', 'Unauthorized access to goal.')->setStatusCode(403);
        }

        try {

            return view('goals.edit', [
                'goal' => $goal,
                'goalTypes' => ['emergency_fund', 'vacation', 'home_purchase', 'retirement', 'debt_payoff', 'other']
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to load goal edit form', [
                'user_id' => Auth::id(),
                'goal_id' => $goal->id ?? null,
                'error' => $e->getMessage()
            ]);
            
            return back()->with('error', 'Unable to load goal edit form. Please try again.');
        }
    }

    /**
     * Update the specified goal
     * 
     * Requirements: 7.1, 7.2
     * 
     * @param Request $request
     * @param Goal $goal
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, Goal $goal)
    {
        // Ensure user owns this goal
        if ($goal->user_id !== Auth::id()) {
            return redirect()->back()->with('error', 'Unauthorized access to goal.')->setStatusCode(403);
        }

        try {

            $validator = Validator::make($request->all(), [
                'type' => 'required|string|in:emergency_fund,vacation,home_purchase,retirement,debt_payoff,other',            'name' => 'nullable|string|max:255',            'target_amount' => 'required|numeric|min:0.01',
                'target_date' => 'nullable|date|after:today',
            ]);

            if ($validator->fails()) {
                return back()->withErrors($validator)->withInput();
            }

            $goal->update([
                'name' => $request->name ?? $goal->name,
                'goal_type' => $request->type,
                'target_amount' => $request->target_amount,
                'target_date' => $request->target_date,
            ]);

            // Recalculate milestones in case target changed
            $this->goalService->updateGoalMilestones($goal);

            \Log::info('Goal updated', [
                'user_id' => Auth::id(),
                'goal_id' => $goal->id,
                'goal_type' => $goal->goal_type
            ]);

            return redirect()->route('goals.index')->with('success', 'Goal updated successfully!');
        } catch (\Exception $e) {
            \Log::error('Failed to update goal', [
                'user_id' => Auth::id(),
                'goal_id' => $goal->id ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return back()->with('error', 'Unable to update goal. Please try again.');
        }
    }

    /**
     * Remove the specified goal
     * 
     * Requirements: 7.1
     * 
     * @param Goal $goal
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Goal $goal)
    {
        // Ensure user owns this goal
        if ($goal->user_id !== Auth::id()) {
            return redirect()->back()->with('error', 'Unauthorized access to goal.')->setStatusCode(403);
        }

        try {

            $goalId = $goal->id;
            $goalType = $goal->goal_type;
            
            $goal->delete();

            \Log::info('Goal deleted', [
                'user_id' => Auth::id(),
                'goal_id' => $goalId,
                'goal_type' => $goalType
            ]);

            return redirect()->route('goals.index')->with('success', 'Goal deleted successfully!');
        } catch (\Exception $e) {
            \Log::error('Failed to delete goal', [
                'user_id' => Auth::id(),
                'goal_id' => $goal->id ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return back()->with('error', 'Unable to delete goal. Please try again.');
        }
    }

    /**
     * Add a contribution to a goal
     * 
     * Requirements: 7.2, 7.3, 7.5
     * 
     * @param Request $request
     * @param Goal $goal
     * @return \Illuminate\Http\JsonResponse
     */
    public function addContribution(Request $request, Goal $goal)
    {
        try {
            // Ensure user owns this goal
            if ($goal->user_id !== Auth::id()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }

            $validator = Validator::make($request->all(), [
                'amount' => 'required|numeric|min:0.01',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }

            // Add contribution and check for milestones
            $contributionResult = $this->goalService->addContribution($goal, $request->amount);

            // Refresh goal data
            $goal->refresh();
            
            $progress = $this->goalService->calculateProgress($goal->current_amount, $goal->target_amount);
            $remaining = $this->goalService->calculateRemainingAmount($goal->current_amount, $goal->target_amount);

            $response = [
                'success' => true,
                'message' => 'Contribution added successfully!',
                'goal' => [
                    'current_amount' => $goal->current_amount,
                    'progress' => $progress,
                    'remaining' => $remaining,
                ],
            ];

            // Add celebration if milestones were reached
            if (!empty($contributionResult['new_milestones'])) {
                $response['celebration'] = [
                    'milestones' => $contributionResult['new_milestones'],
                    'message' => $this->getCelebrationMessage($contributionResult['new_milestones']),
                ];
            }

            \Log::info('Goal contribution added', [
                'user_id' => Auth::id(),
                'goal_id' => $goal->id,
                'amount' => $request->amount,
                'new_milestones' => $contributionResult['new_milestones'] ?? []
            ]);

            return response()->json($response);
        } catch (\Exception $e) {
            \Log::error('Failed to add goal contribution', [
                'user_id' => Auth::id(),
                'goal_id' => $goal->id ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to add contribution. Please try again.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get goals summary (AJAX endpoint)
     * 
     * Requirements: 7.1
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSummary()
    {
        try {
            $userId = Auth::id();
            $summary = $this->goalService->getGoalsSummary($userId);

            return response()->json($summary);
        } catch (\Exception $e) {
            \Log::error('Failed to get goals summary', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to load goals summary.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get active goals ordered by progress (AJAX endpoint)
     * 
     * Requirements: 7.1, 7.2
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getActiveGoals(Request $request)
    {
        try {
            $userId = Auth::id();
            $order = $request->input('order', 'desc');
            
            $goals = $this->goalService->getActiveGoalsByProgress($userId, $order);

            // Add calculated fields
            $goalsData = $goals->map(function ($goal) {
                return [
                    'id' => $goal->id,
                    'type' => $goal->goal_type,
                    'target_amount' => $goal->target_amount,
                    'current_amount' => $goal->current_amount,
                    'target_date' => $goal->target_date,
                    'progress' => $this->goalService->calculateProgress($goal->current_amount, $goal->target_amount),
                    'remaining' => $this->goalService->calculateRemainingAmount($goal->current_amount, $goal->target_amount),
                    'on_track' => $this->goalService->isGoalOnTrack($goal),
                ];
            });

            return response()->json([
                'success' => true,
                'goals' => $goalsData,
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to get active goals', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to load active goals.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get milestone celebrations (AJAX endpoint)
     * 
     * Requirements: 7.5
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCelebrations(Request $request)
    {
        try {
            $userId = Auth::id();
            $limit = $request->input('limit', 5);
            
            // Get all user goals and gather celebrations
            $allGoals = Goal::where('user_id', $userId)->get();
            $celebrations = [];
            
            foreach ($allGoals as $goal) {
                if ($goal->milestone_50_reached || $goal->milestone_100_reached) {
                    $celebrations[] = [
                        'goal_type' => $goal->goal_type,
                        'milestone' => $goal->milestone_100_reached ? 100 : 50,
                        'goal_id' => $goal->id,
                    ];
                }
            }
            
            // Limit results
            $celebrations = array_slice($celebrations, 0, $limit);

            return response()->json([
                'success' => true,
                'celebrations' => $celebrations,
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to get goal celebrations', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to load celebrations.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get goal recommendations (AJAX endpoint)
     * 
     * Requirements: 7.1
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRecommendations()
    {
        try {
            $userId = Auth::id();
            $recommendations = $this->goalService->getGoalRecommendations($userId);

            return response()->json([
                'success' => true,
                'recommendations' => $recommendations,
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to get goal recommendations', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to load recommendations.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate celebration message based on milestones reached
     * 
     * @param array $milestones
     * @return string
     */
    protected function getCelebrationMessage(array $milestones): string
    {
        if (in_array(100, $milestones)) {
            return '🎉 Congratulations! You\'ve reached your goal!';
        }
        
        if (in_array(50, $milestones)) {
            return '🎊 Amazing! You\'re halfway there!';
        }

        return '🌟 Great progress on your goal!';
    }
}
