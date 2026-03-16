<?php

namespace App\Http\Controllers;

use App\Models\Contribution;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ContributionController extends Controller
{
    /**
     * Display contribution list
     */
    public function index(Request $request)
    {
        $userId = Auth::id();
        
        // Get base query for user's contributions
        $query = Contribution::where('user_id', $userId);

        // Apply type filter
        if ($request->has('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        // Apply sorting
        $sortDirection = $request->input('sort', 'desc'); // newest first by default
        $query->orderBy('contribution_date', $sortDirection)
              ->orderBy('id', $sortDirection);

        // Paginate results
        $contributions = $query->paginate(20);

        // Get filter statistics
        $stats = [
            'total' => Contribution::where('user_id', $userId)->count(),
            'sss' => Contribution::where('user_id', $userId)->where('type', 'sss')->count(),
            'pagibig' => Contribution::where('user_id', $userId)->where('type', 'pagibig')->count(),
            'philhealth' => Contribution::where('user_id', $userId)->where('type', 'philhealth')->count(),
        ];

        // Get total amounts per type
        $totals = [
            'sss' => Contribution::where('user_id', $userId)->where('type', 'sss')->get()->sum(function($c) { return $c->amount; }),
            'pagibig' => Contribution::where('user_id', $userId)->where('type', 'pagibig')->get()->sum(function($c) { return $c->amount; }),
            'philhealth' => Contribution::where('user_id', $userId)->where('type', 'philhealth')->get()->sum(function($c) { return $c->amount; }),
        ];

        return view('contributions.index', [
            'contributions' => $contributions,
            'stats' => $stats,
            'totals' => $totals,
            'currentType' => $request->input('type', 'all'),
            'currentSort' => $sortDirection,
        ]);
    }

    /**
     * Show contribution creation form
     */
    public function create()
    {
        return view('contributions.create');
    }

    /**
     * Store a new contribution
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|in:sss,pagibig,philhealth',
            'amount' => 'required|numeric|min:0.01',
            'contribution_date' => 'nullable|date|before_or_equal:today',
            'description' => 'nullable|string|max:255',
        ], [
            'type.required' => 'Please select a contribution type.',
            'type.in' => 'Please select a valid contribution type.',
            'amount.required' => 'Please enter a contribution amount.',
            'amount.numeric' => 'Amount must be a valid number.',
            'amount.min' => 'Amount must be greater than zero.',
            'contribution_date.before_or_equal' => 'Contribution date cannot be in the future.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $contributionData = [
                'user_id' => Auth::id(),
                'type' => $request->type,
                'amount' => $request->amount,
                'contribution_date' => $request->contribution_date 
                    ? Carbon::parse($request->contribution_date) 
                    : Carbon::now(),
                'description' => $request->description ?: null,
            ];

            Contribution::create($contributionData);

            return redirect()
                ->route('contributions.index')
                ->with('success', 'Contribution added successfully!');
        } catch (\Exception $e) {
            \Log::error('Failed to create contribution', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id()
            ]);
            return redirect()
                ->back()
                ->withErrors(['error' => 'Failed to create contribution. Please try again.'])
                ->withInput();
        }
    }

    /**
     * Show contribution edit form
     */
    public function edit(int $id)
    {
        $contribution = Contribution::where('user_id', Auth::id())
            ->findOrFail($id);

        return view('contributions.edit', [
            'contribution' => $contribution,
        ]);
    }

    /**
     * Update an existing contribution
     */
    public function update(Request $request, int $id)
    {
        $contribution = Contribution::where('user_id', Auth::id())
            ->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'type' => 'required|in:sss,pagibig,philhealth',
            'amount' => 'required|numeric|min:0.01',
            'contribution_date' => 'nullable|date|before_or_equal:today',
            'description' => 'nullable|string|max:255',
        ], [
            'type.required' => 'Please select a contribution type.',
            'type.in' => 'Please select a valid contribution type.',
            'amount.required' => 'Please enter a contribution amount.',
            'amount.numeric' => 'Amount must be a valid number.',
            'amount.min' => 'Amount must be greater than zero.',
            'contribution_date.before_or_equal' => 'Contribution date cannot be in the future.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $contribution->update([
                'type' => $request->type,
                'amount' => $request->amount,
                'contribution_date' => $request->contribution_date 
                    ? Carbon::parse($request->contribution_date) 
                    : $contribution->contribution_date,
                'description' => $request->description ?? '',
            ]);

            return redirect()
                ->route('contributions.index')
                ->with('success', 'Contribution updated successfully!');
        } catch (\Exception $e) {
            \Log::error('Failed to update contribution', [
                'error' => $e->getMessage(),
                'contribution_id' => $id,
                'user_id' => Auth::id()
            ]);
            return redirect()
                ->back()
                ->withErrors(['error' => 'Failed to update contribution. Please try again.'])
                ->withInput();
        }
    }

    /**
     * Delete a contribution
     */
    public function destroy(int $id)
    {
        $contribution = Contribution::where('user_id', Auth::id())
            ->findOrFail($id);

        try {
            $contribution->delete();

            return redirect()
                ->route('contributions.index')
                ->with('success', 'Contribution deleted successfully!');
        } catch (\Exception $e) {
            \Log::error('Failed to delete contribution', [
                'error' => $e->getMessage(),
                'contribution_id' => $id,
                'user_id' => Auth::id()
            ]);
            return redirect()
                ->back()
                ->withErrors(['error' => 'Failed to delete contribution. Please try again.']);
        }
    }
}
