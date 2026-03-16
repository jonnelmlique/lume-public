<?php

namespace App\Http\Controllers;

use App\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * Controller for handling data export operations
 * 
 * Requirements: 8.1, 8.2
 */
class ExportController extends Controller
{
    protected ExportService $exportService;

    public function __construct(ExportService $exportService)
    {
        $this->exportService = $exportService;
    }

    /**
     * Export transactions to CSV
     * 
     * @param Request $request Request with optional filters
     * @return Response CSV download response
     * 
     * Requirements: 8.1, 8.2
     */
    public function exportTransactions(Request $request): Response
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'category' => 'nullable|in:spending,savings,investment',
        ]);

        try {
            $userId = Auth::id();
            $filters = $request->only(['date_from', 'date_to', 'category']);

            $csv = $this->exportService->exportTransactions($userId, $filters);
            $filename = $this->exportService->getTransactionExportFilename(Auth::user());

            \Log::info('Transactions exported', [
                'user_id' => $userId,
                'filters' => $filters,
                'filename' => $filename
            ]);

            return response($csv, 200)
                ->header('Content-Type', 'text/csv')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
        } catch (\Exception $e) {
            \Log::error('Failed to export transactions', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response('Unable to export transactions. Please try again.', 500)
                ->header('Content-Type', 'text/plain');
        }
    }

    /**
     * Export goals to CSV
     * 
     * @return Response CSV download response
     */
    public function exportGoals(): Response
    {
        try {
            $userId = Auth::id();

            $csv = $this->exportService->exportGoals($userId);
            $filename = $this->exportService->getGoalsExportFilename(Auth::user());

            \Log::info('Goals exported', [
                'user_id' => $userId,
                'filename' => $filename
            ]);

            return response($csv, 200)
                ->header('Content-Type', 'text/csv')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
        } catch (\Exception $e) {
            \Log::error('Failed to export goals', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response('Unable to export goals. Please try again.', 500)
                ->header('Content-Type', 'text/plain');
        }
    }

    /**
     * Export complete financial summary
     * 
     * @return Response CSV download response
     */
    public function exportSummary(): Response
    {
        try {
            $user = Auth::user();

            $csv = $this->exportService->exportFinancialSummary($user);
            $filename = $this->exportService->getFinancialSummaryFilename($user);

            \Log::info('Financial summary exported', [
                'user_id' => $user->id,
                'filename' => $filename
            ]);

            return response($csv, 200)
                ->header('Content-Type', 'text/csv')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
        } catch (\Exception $e) {
            \Log::error('Failed to export financial summary', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response('Unable to export financial summary. Please try again.', 500)
                ->header('Content-Type', 'text/plain');
        }
    }
}
