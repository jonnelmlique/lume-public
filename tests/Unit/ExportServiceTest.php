<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Models\Goal;
use App\Models\User;
use App\Services\ExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests for ExportService
 * 
 * Requirements: 8.1, 8.2
 */
class ExportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected ExportService $exportService;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->exportService = new ExportService();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function it_exports_transactions_to_csv()
    {
        // Create test transactions
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 100.50,
            'category' => 'spending',
            'description' => 'Test transaction',
            'transaction_date' => now(),
        ]);

        $csv = $this->exportService->exportTransactions($this->user->id);

        // Check CSV structure
        $this->assertStringContainsString('Date,Amount,Category,Description,Currency', $csv);
        $this->assertStringContainsString('100.50', $csv);
        $this->assertStringContainsString('Spending', $csv);
        $this->assertStringContainsString('Test transaction', $csv);
    }

    /** @test */
    public function it_exports_empty_transactions_with_header_only()
    {
        $csv = $this->exportService->exportTransactions($this->user->id);

        // Should only have header
        $lines = explode("\n", trim($csv));
        $this->assertCount(1, $lines);
        $this->assertStringContainsString('Date,Amount,Category,Description,Currency', $csv);
    }

    /** @test */
    public function it_filters_transactions_by_date_range()
    {
        // Create transactions with different dates
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 100,
            'category' => 'spending',
            'transaction_date' => '2024-01-01',
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 200,
            'category' => 'spending',
            'transaction_date' => '2024-02-01',
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 300,
            'category' => 'spending',
            'transaction_date' => '2024-03-01',
        ]);

        $csv = $this->exportService->exportTransactions($this->user->id, [
            'date_from' => '2024-01-15',
            'date_to' => '2024-02-15',
        ]);

        // Should only include February transaction
        $this->assertStringNotContainsString('100.00', $csv);
        $this->assertStringContainsString('200.00', $csv);
        $this->assertStringNotContainsString('300.00', $csv);
    }

    /** @test */
    public function it_filters_transactions_by_category()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 100,
            'category' => 'spending',
            'transaction_date' => now(),
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 200,
            'category' => 'savings',
            'transaction_date' => now(),
        ]);

        $csv = $this->exportService->exportTransactions($this->user->id, [
            'category' => 'savings',
        ]);

        // Should only include savings transaction
        $this->assertStringNotContainsString('100.00', $csv);
        $this->assertStringContainsString('200.00', $csv);
        $this->assertStringContainsString('Savings', $csv);
    }

    /** @test */
    public function it_exports_goals_to_csv()
    {
        Goal::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Emergency Fund',
            'goal_type' => 'emergency_fund',
            'target_amount' => 10000,
            'current_amount' => 5000,
            'target_date' => '2025-12-31',
        ]);

        $csv = $this->exportService->exportGoals($this->user->id);

        $this->assertStringContainsString('Goal Name', $csv);
        $this->assertStringContainsString('Target Amount', $csv);
        $this->assertStringContainsString('Emergency Fund', $csv);
        $this->assertStringContainsString('Emergency fund', $csv);
        $this->assertStringContainsString('10000.00', $csv);
        $this->assertStringContainsString('5000.00', $csv);
        $this->assertStringContainsString('50.00', $csv); // Progress percentage
    }

    /** @test */
    public function it_exports_goals_without_target_date()
    {
        Goal::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Vacation',
            'goal_type' => 'vacation',
            'target_amount' => 5000,
            'current_amount' => 1000,
            'target_date' => null,
        ]);

        $csv = $this->exportService->exportGoals($this->user->id);

        $this->assertStringContainsString('Vacation', $csv);
        $this->assertStringContainsString('No deadline', $csv);
    }

    /** @test */
    public function it_generates_correct_transaction_filename()
    {
        $filename = $this->exportService->getTransactionExportFilename($this->user);

        $this->assertStringStartsWith('lume-transactions-', $filename);
        $this->assertStringEndsWith('.csv', $filename);
        $this->assertStringContainsString($this->user->id, $filename);
        $this->assertStringContainsString(now()->format('Y-m-d'), $filename);
    }

    /** @test */
    public function it_generates_correct_goals_filename()
    {
        $filename = $this->exportService->getGoalsExportFilename($this->user);

        $this->assertStringStartsWith('lume-goals-', $filename);
        $this->assertStringEndsWith('.csv', $filename);
        $this->assertStringContainsString($this->user->id, $filename);
        $this->assertStringContainsString(now()->format('Y-m-d'), $filename);
    }

    /** @test */
    public function it_exports_financial_summary()
    {
        // Create test data
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 100,
            'category' => 'spending',
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 200,
            'category' => 'savings',
        ]);

        Goal::factory()->create([
            'user_id' => $this->user->id,
            'target_amount' => 10000,
            'current_amount' => 5000,
        ]);

        $csv = $this->exportService->exportFinancialSummary($this->user);

        // Check for summary sections
        $this->assertStringContainsString('Lume Financial Tracker - Summary Report', $csv);
        $this->assertStringContainsString('Current Liquid Balance', $csv);
        $this->assertStringContainsString('Transaction Summary', $csv);
        $this->assertStringContainsString('Goals Summary', $csv);
        $this->assertStringContainsString('Total Transactions', $csv);
        $this->assertStringContainsString(',2', $csv); // Value of 2 transactions
    }

    /** @test */
    public function it_only_exports_user_specific_transactions()
    {
        $otherUser = User::factory()->create();

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 100,
            'category' => 'spending',
            'description' => 'My transaction',
        ]);

        Transaction::factory()->create([
            'user_id' => $otherUser->id,
            'amount' => 200,
            'category' => 'spending',
            'description' => 'Other transaction',
        ]);

        $csv = $this->exportService->exportTransactions($this->user->id);

        $this->assertStringContainsString('My transaction', $csv);
        $this->assertStringNotContainsString('Other transaction', $csv);
    }

    /** @test */
    public function it_only_exports_user_specific_goals()
    {
        $otherUser = User::factory()->create();

        Goal::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'My Goal',
        ]);

        Goal::factory()->create([
            'user_id' => $otherUser->id,
            'name' => 'Other Goal',
        ]);

        $csv = $this->exportService->exportGoals($this->user->id);

        $this->assertStringContainsString('My Goal', $csv);
        $this->assertStringNotContainsString('Other Goal', $csv);
    }

    /** @test */
    public function it_formats_amounts_with_two_decimal_places()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 100,
            'category' => 'spending',
        ]);

        $csv = $this->exportService->exportTransactions($this->user->id);

        $this->assertStringContainsString('100.00', $csv);
    }

    /** @test */
    public function it_orders_transactions_by_date_descending()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 100,
            'transaction_date' => '2024-01-01',
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 200,
            'transaction_date' => '2024-03-01',
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 300,
            'transaction_date' => '2024-02-01',
        ]);

        $csv = $this->exportService->exportTransactions($this->user->id);
        $lines = explode("\n", trim($csv));

        // Remove header
        array_shift($lines);

        // First transaction should be 2024-03-01 (200.00)
        $this->assertStringContainsString('2024-03-01', $lines[0]);
        $this->assertStringContainsString('200.00', $lines[0]);
    }

    /** @test */
    public function it_handles_special_characters_in_csv()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 100,
            'category' => 'spending',
            'description' => 'Transaction with "quotes" and, commas',
        ]);

        $csv = $this->exportService->exportTransactions($this->user->id);

        // CSV should properly escape special characters
        $this->assertStringContainsString('Transaction with', $csv);
    }

    /** @test */
    public function it_shows_goal_completion_status()
    {
        Goal::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Completed Goal',
            'target_amount' => 1000,
            'current_amount' => 1000,
            'is_completed' => true,
        ]);

        Goal::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Active Goal',
            'target_amount' => 1000,
            'current_amount' => 500,
            'is_completed' => false,
        ]);

        $csv = $this->exportService->exportGoals($this->user->id);

        $this->assertStringContainsString('Completed', $csv);
        $this->assertStringContainsString('Active', $csv);
    }
}
