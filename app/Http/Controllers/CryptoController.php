<?php

namespace App\Http\Controllers;

use App\Models\CryptoHolding;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class CryptoController extends Controller
{
    /**
     * Display crypto holdings list
     */
    public function index(Request $request)
    {
        $userId = Auth::id();
        
        $holdings = CryptoHolding::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get();

        // Calculate totals
        $totalInvested = $holdings->sum(function($holding) {
            return $holding->quantity * $holding->purchase_price;
        });
        
        $totalCurrentValue = $holdings->sum(function($holding) {
            return $holding->total_value;
        });
        $totalProfitLoss = $totalCurrentValue - $totalInvested;
        $totalProfitLossPercentage = $totalInvested > 0 
            ? (($totalCurrentValue - $totalInvested) / $totalInvested) * 100 
            : 0;

        // Group by cryptocurrency
        $cryptoSummary = $holdings->groupBy('crypto_symbol')->map(function($group) {
            $totalQuantity = $group->sum(function($holding) {
                return $holding->quantity;
            });
            $totalValue = $group->sum(function($holding) {
                return $holding->total_value;
            });
            $totalInvested = $group->sum(function($holding) {
                return $holding->quantity * $holding->purchase_price;
            });
            $profitLoss = $totalValue - $totalInvested;
            $profitLossPercentage = $totalInvested > 0 
                ? (($totalValue - $totalInvested) / $totalInvested) * 100 
                : 0;
            
            return [
                'symbol' => $group->first()->crypto_symbol,
                'name' => $group->first()->crypto_name,
                'total_quantity' => $totalQuantity,
                'total_value' => $totalValue,
                'total_invested' => $totalInvested,
                'profit_loss' => $profitLoss,
                'profit_loss_percentage' => $profitLossPercentage,
                'holdings_count' => $group->count(),
            ];
        })->sortByDesc('total_value');

        return view('crypto.index', [
            'holdings' => $holdings,
            'cryptoSummary' => $cryptoSummary,
            'totalInvested' => $totalInvested,
            'totalCurrentValue' => $totalCurrentValue,
            'totalProfitLoss' => $totalProfitLoss,
            'totalProfitLossPercentage' => $totalProfitLossPercentage,
        ]);
    }

    /**
     * Show form to create new crypto holding
     */
    public function create()
    {
        return view('crypto.create', [
            'cryptos' => CryptoHolding::CRYPTOS,
        ]);
    }

    /**
     * Store new crypto holding
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'crypto_symbol' => 'required|in:' . implode(',', array_keys(CryptoHolding::CRYPTOS)),
            'quantity' => 'required|numeric|min:0.00000001',
            'purchase_price' => 'required|numeric|min:0.01',
            'current_price' => 'nullable|numeric|min:0',
            'purchase_date' => 'nullable|date|before_or_equal:today',
        ], [
            'crypto_symbol.required' => 'Please select a cryptocurrency.',
            'quantity.required' => 'Please enter the quantity.',
            'quantity.min' => 'Quantity must be greater than zero.',
            'purchase_price.required' => 'Please enter the purchase price.',
            'purchase_price.min' => 'Purchase price must be greater than zero.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $currentPrice = $request->current_price ?? $request->purchase_price;
            $totalValue = $request->quantity * $currentPrice;

            CryptoHolding::create([
                'user_id' => Auth::id(),
                'crypto_symbol' => $request->crypto_symbol,
                'crypto_name' => CryptoHolding::CRYPTOS[$request->crypto_symbol],
                'quantity' => $request->quantity,
                'purchase_price' => $request->purchase_price,
                'current_price' => $currentPrice,
                'total_value' => $totalValue,
                'purchase_date' => $request->purchase_date 
                    ? Carbon::parse($request->purchase_date) 
                    : Carbon::now(),
            ]);

            return redirect()
                ->route('crypto.index')
                ->with('success', 'Crypto holding added successfully!');
        } catch (\Exception $e) {
            \Log::error('Failed to create crypto holding', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id()
            ]);
            
            return redirect()
                ->back()
                ->withErrors(['error' => 'Failed to add crypto holding. Please try again.'])
                ->withInput();
        }
    }

    /**
     * Show form to edit crypto holding
     */
    public function edit(int $id)
    {
        $holding = CryptoHolding::where('user_id', Auth::id())
            ->findOrFail($id);

        return view('crypto.edit', [
            'holding' => $holding,
            'cryptos' => CryptoHolding::CRYPTOS,
        ]);
    }

    /**
     * Update crypto holding
     */
    public function update(Request $request, int $id)
    {
        $holding = CryptoHolding::where('user_id', Auth::id())
            ->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'crypto_symbol' => 'required|in:' . implode(',', array_keys(CryptoHolding::CRYPTOS)),
            'quantity' => 'required|numeric|min:0.00000001',
            'purchase_price' => 'required|numeric|min:0.01',
            'current_price' => 'nullable|numeric|min:0',
            'purchase_date' => 'nullable|date|before_or_equal:today',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $currentPrice = $request->current_price ?? $request->purchase_price;
            $totalValue = $request->quantity * $currentPrice;

            $holding->update([
                'crypto_symbol' => $request->crypto_symbol,
                'crypto_name' => CryptoHolding::CRYPTOS[$request->crypto_symbol],
                'quantity' => $request->quantity,
                'purchase_price' => $request->purchase_price,
                'current_price' => $currentPrice,
                'total_value' => $totalValue,
                'purchase_date' => $request->purchase_date 
                    ? Carbon::parse($request->purchase_date) 
                    : $holding->purchase_date,
            ]);

            return redirect()
                ->route('crypto.index')
                ->with('success', 'Crypto holding updated successfully!');
        } catch (\Exception $e) {
            \Log::error('Failed to update crypto holding', [
                'error' => $e->getMessage(),
                'holding_id' => $id,
                'user_id' => Auth::id()
            ]);
            
            return redirect()
                ->back()
                ->withErrors(['error' => 'Failed to update crypto holding. Please try again.'])
                ->withInput();
        }
    }

    /**
     * Delete crypto holding
     */
    public function destroy(int $id)
    {
        $holding = CryptoHolding::where('user_id', Auth::id())
            ->findOrFail($id);

        try {
            $holding->delete();

            return redirect()
                ->route('crypto.index')
                ->with('success', 'Crypto holding deleted successfully!');
        } catch (\Exception $e) {
            \Log::error('Failed to delete crypto holding', [
                'error' => $e->getMessage(),
                'holding_id' => $id,
                'user_id' => Auth::id()
            ]);
            
            return redirect()
                ->back()
                ->withErrors(['error' => 'Failed to delete crypto holding. Please try again.']);
        }
    }

    /**
     * Update current prices for all holdings
     */
    public function updatePrices(Request $request)
    {
        // This would typically call an API to get current prices
        // For now, it's a placeholder for manual price updates
        
        return redirect()
            ->route('crypto.index')
            ->with('info', 'Price update feature coming soon!');
    }
}
