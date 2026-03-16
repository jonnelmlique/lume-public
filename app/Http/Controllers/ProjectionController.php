<?php

namespace App\Http\Controllers;

use App\Services\ProjectionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ProjectionController extends Controller
{
    protected ProjectionService $projectionService;

    public function __construct(ProjectionService $projectionService)
    {
        $this->projectionService = $projectionService;
    }

    /**
     * Display the growth projection view with compound interest charts
     * Requirements: 6.1, 6.2, 6.3, 6.5
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            \Log::info('Projections page accessed', ['user_id' => $user->id]);
            
            // Get custom parameters or use defaults
            $years = $request->input('years', [5, 10, 20]);
            $interestRate = $request->input('interest_rate', 7.0); // Default 7% annual return
            $monthlyContribution = $request->input('monthly_contribution', null);
            
            // Get user's projections (returns array of projection objects)
            $projectionsArray = $this->projectionService->getUserProjections(
                $user->id,
                $monthlyContribution,
                $interestRate
            );
            
            // Calculate current investments from transactions
            $currentInvestments = \App\Models\Transaction::where('user_id', $user->id)
                ->where('category', 'investment')
                ->get()
                ->sum('amount');
            
            // Get portfolio breakdown
            $portfolioData = $this->projectionService->calculatePortfolioBreakdown($user->id);
            
            // Get yearly growth data for chart (max years from request)
            $maxYear = max($years);
            $yearlyGrowth = $this->projectionService->calculateYearlyGrowth(
                $currentInvestments,
                $monthlyContribution ?? 0,
                $interestRate,
                $maxYear
            );
            
            // Format projections by year for easy access in view
            $projectionsByYear = [];
            foreach ($projectionsArray as $projection) {
                $projectionsByYear[$projection['years']] = [
                    'total_value' => $projection['final_amount'],
                    'principal' => $currentInvestments,
                    'contributions' => $projection['total_contributed'] - $currentInvestments,
                    'interest_earned' => $projection['interest_earned']
                ];
            }
            
            return view('projections.growth', [
                'projections' => [
                    'projections' => $projectionsByYear,
                    'principal' => $currentInvestments,
                    'monthly_contribution' => $monthlyContribution ?? 0
                ],
                'portfolioBreakdown' => [
                    'investments' => $portfolioData['chart_data'] ?? [],
                    'total_investments' => $portfolioData['total_invested']
                ],
                'yearlyGrowth' => $yearlyGrowth,
                'years' => $years,
                'interestRate' => $interestRate,
                'currentInvestments' => $currentInvestments
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to load projections page', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return back()->with('error', 'Unable to load projections. Please try again.');
        }
    }

    /**
     * Get projection data as JSON for AJAX updates
     * Requirements: 6.3
     */
    public function getProjections(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'years' => 'nullable|array',
                'years.*' => 'integer|min:1|max:50',
                'interest_rate' => 'nullable|numeric|min:0|max:100',
                'monthly_contribution' => 'nullable|numeric|min:0'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = Auth::user();
            $years = $request->input('years', [5, 10, 20]);
            $interestRate = $request->input('interest_rate', 7.0);
            $monthlyContribution = $request->input('monthly_contribution', null);

            $projectionsArray = $this->projectionService->getUserProjections(
                $user->id,
                $monthlyContribution,
                $interestRate
            );
            
            $currentInvestments = \App\Models\Transaction::where('user_id', $user->id)
                ->where('category', 'investment')
                ->get()
                ->sum('amount');

            return response()->json([
                'success' => true,
                'projections' => [
                    'principal' => $currentInvestments,
                    'monthly_contribution' => $monthlyContribution ?? 0,
                    'projections' => $projectionsArray
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to get projections', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to calculate projections.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get portfolio breakdown as JSON
     * Requirements: 6.2
     */
    public function getPortfolioBreakdown(Request $request)
    {
        try {
            $user = Auth::user();
            $portfolioBreakdown = $this->projectionService->calculatePortfolioBreakdown($user->id);

            return response()->json([
                'success' => true,
                'portfolio' => [
                    'investments' => $portfolioBreakdown['chart_data'] ?? [],
                    'total_investments' => $portfolioBreakdown['total_invested']
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to get portfolio breakdown', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to calculate portfolio breakdown.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get yearly growth data for chart
     * Requirements: 6.1, 6.4
     */
    public function getYearlyGrowth(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'principal' => 'required|numeric|min:0',
                'monthly_contribution' => 'nullable|numeric|min:0',
                'interest_rate' => 'required|numeric|min:0|max:100',
                'years' => 'required|integer|min:1|max:50'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }

            $principal = $request->input('principal');
            $monthlyContribution = $request->input('monthly_contribution', 0);
            $interestRate = $request->input('interest_rate');
            $years = $request->input('years');

            $yearlyGrowth = $this->projectionService->calculateYearlyGrowth(
                $principal,
                $monthlyContribution,
                $interestRate,
                $years
            );

            return response()->json([
                'success' => true,
                'growth' => $yearlyGrowth
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to calculate yearly growth', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to calculate yearly growth.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get chart data formatted for frontend chart library
     * Requirements: 6.1, 6.5
     */
    public function getChartData(Request $request)
    {
        try {
            $user = Auth::user();
            
            $years = $request->input('years', [5, 10, 20]);
            $interestRate = $request->input('interest_rate', 7.0);
            $monthlyContribution = $request->input('monthly_contribution', null);

            // Get projections
            $projectionsArray = $this->projectionService->getUserProjections(
                $user->id,
                $monthlyContribution,
                $interestRate
            );
            
            $currentInvestments = \App\Models\Transaction::where('user_id', $user->id)
                ->where('category', 'investment')
                ->get()
                ->sum('amount');

            // Format data for chart
            $chartData = [
                'labels' => [],
                'datasets' => [
                    [
                        'label' => 'Projected Growth',
                        'data' => [],
                        'borderColor' => 'rgb(59, 130, 246)', // Blue
                        'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                        'tension' => 0.4
                    ]
                ]
            ];

            // Get yearly growth data
            $maxYears = max($years);
            $yearlyGrowth = $this->projectionService->calculateYearlyGrowth(
                $currentInvestments,
                $monthlyContribution ?? 0,
                $interestRate,
                $maxYears
            );

            // Add data points for each year (skip year 0)
            foreach ($yearlyGrowth as $growth) {
                if ($growth['year'] > 0) {
                    $chartData['labels'][] = 'Year ' . $growth['year'];
                    $chartData['datasets'][0]['data'][] = round($growth['amount'], 2);
                }
            }
            
            // Build milestones from projections
            $milestones = [];
            foreach ($projectionsArray as $projection) {
                $milestones[$projection['years'] . '_year'] = [
                    'total_value' => $projection['final_amount'],
                    'contributions' => $projection['total_contributed'],
                    'interest' => $projection['interest_earned']
                ];
            }

            return response()->json([
                'success' => true,
                'chartData' => $chartData,
                'milestones' => $milestones
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to get chart data', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to generate chart data.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Calculate ROI (Return on Investment)
     * Requirements: 6.4
     */
    public function calculateROI(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'initial_investment' => 'required|numeric|min:0',
                'final_value' => 'required|numeric|min:0'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }

            $initialInvestment = $request->input('initial_investment');
            $finalValue = $request->input('final_value');

            // Calculate ROI: ((Final Value - Initial Investment) / Initial Investment) * 100
            if ($initialInvestment == 0) {
                $roi = 0;
            } else {
                $roi = (($finalValue - $initialInvestment) / $initialInvestment) * 100;
            }

            return response()->json([
                'success' => true,
                'roi' => $roi,
                'formatted' => number_format($roi, 2) . '%'
            ]);
        } catch (\Exception $e) {
            \Log::error('Failed to calculate ROI', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to calculate ROI.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
