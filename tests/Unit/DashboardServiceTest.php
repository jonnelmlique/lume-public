<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Models\User;
use App\Services\DashboardService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardServiceTest extends TestCase
{
    use RefreshDatabase;

    protected DashboardService $dashboardService;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dashboardService = new DashboardService();
        $this->user = User::factory()->create();
    }

    public function test_calculate_glow_metric_with_positive_net_flow()
    {
        // Create transactions for current month
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 1000,
            'transaction_date' => Carbon::now(),
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 300,
            'transaction_date' => Carbon::now(),
        ]);

        $result = $this->dashboardService->calculateGlowMetric($this->user->id);

        $this->assertEquals(700, $result['net_flow']);
        $this->assertEquals('positive', $result['status']);
        $this->assertEquals(300, $result['spending']);
        $this->assertEquals(1000, $result['savings']);
        $this->assertEquals(0, $result['investment']);
    }

    public function test_calculate_glow_metric_with_negative_net_flow()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 2000,
            'transaction_date' => Carbon::now(),
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 500,
            'transaction_date' => Carbon::now(),
        ]);

        $result = $this->dashboardService->calculateGlowMetric($this->user->id);

        $this->assertEquals(-1500, $result['net_flow']);
        $this->assertEquals('negative', $result['status']);
        $this->assertEquals(2000, $result['spending']);
        $this->assertEquals(500, $result['savings']);
    }

    public function test_calculate_glow_metric_with_investments()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 800,
            'transaction_date' => Carbon::now(),
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 400,
            'transaction_date' => Carbon::now(),
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 600,
            'transaction_date' => Carbon::now(),
        ]);

        $result = $this->dashboardService->calculateGlowMetric($this->user->id);

        $this->assertEquals(600, $result['net_flow']); // (800 + 400) - 600 = 600
        $this->assertEquals('positive', $result['status']);
        $this->assertEquals(600, $result['spending']);
        $this->assertEquals(400, $result['savings']);
        $this->assertEquals(800, $result['investment']);
    }

    public function test_calculate_glow_metric_only_includes_current_month()
    {
        // Current month transaction
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 500,
            'transaction_date' => Carbon::now(),
        ]);

        // Last month transaction (should not be included)
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 1000,
            'transaction_date' => Carbon::now()->subMonth(),
        ]);

        $result = $this->dashboardService->calculateGlowMetric($this->user->id);

        $this->assertEquals(500, $result['savings']);
        $this->assertEquals(500, $result['net_flow']);
    }

    public function test_calculate_glow_metric_with_zero_net_flow()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 500,
            'transaction_date' => Carbon::now(),
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 500,
            'transaction_date' => Carbon::now(),
        ]);

        $result = $this->dashboardService->calculateGlowMetric($this->user->id);

        $this->assertEquals(0, $result['net_flow']);
        $this->assertEquals('positive', $result['status']); // Zero is considered positive
    }

    public function test_get_quick_summary_returns_correct_totals()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 1200,
            'transaction_date' => Carbon::now(),
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 800,
            'transaction_date' => Carbon::now(),
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 500,
            'transaction_date' => Carbon::now(),
        ]);

        $result = $this->dashboardService->getQuickSummary($this->user->id);

        $this->assertEquals(1200, $result['saved']);
        $this->assertEquals(800, $result['spent']);
        $this->assertEquals(500, $result['invested']);
    }

    public function test_get_quick_summary_only_includes_current_month()
    {
        // Current month
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 600,
            'transaction_date' => Carbon::now(),
        ]);

        // Last month
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 2000,
            'transaction_date' => Carbon::now()->subMonth(),
        ]);

        $result = $this->dashboardService->getQuickSummary($this->user->id);

        $this->assertEquals(600, $result['saved']);
    }

    public function test_get_quick_summary_with_multiple_transactions()
    {
        // Multiple savings
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 300,
            'transaction_date' => Carbon::now(),
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 700,
            'transaction_date' => Carbon::now(),
        ]);

        // Multiple spending
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 150,
            'transaction_date' => Carbon::now(),
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 250,
            'transaction_date' => Carbon::now(),
        ]);

        $result = $this->dashboardService->getQuickSummary($this->user->id);

        $this->assertEquals(1000, $result['saved']);
        $this->assertEquals(400, $result['spent']);
    }

    public function test_get_recent_activity_returns_limited_transactions()
    {
        // Create 10 transactions
        for ($i = 0; $i < 10; $i++) {
            Transaction::factory()->create([
                'user_id' => $this->user->id,
                'category' => 'savings',
                'amount' => 100 * ($i + 1),
                'transaction_date' => Carbon::now()->subDays($i),
            ]);
        }

        $result = $this->dashboardService->getRecentActivity($this->user->id, 5);

        $this->assertCount(5, $result);
    }

    public function test_get_recent_activity_returns_most_recent_first()
    {
        $oldTransaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 100,
            'transaction_date' => Carbon::now()->subDays(5),
        ]);

        $newTransaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 200,
            'transaction_date' => Carbon::now(),
        ]);

        $result = $this->dashboardService->getRecentActivity($this->user->id, 5);

        $this->assertEquals($newTransaction->id, $result->first()['id']);
        $this->assertEquals($oldTransaction->id, $result->last()['id']);
    }

    public function test_get_recent_activity_formats_data_correctly()
    {
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 1234.56,
            'description' => 'Test Transaction',
            'transaction_date' => Carbon::now(),
        ]);

        $result = $this->dashboardService->getRecentActivity($this->user->id);

        $firstItem = $result->first();
        $this->assertEquals($transaction->id, $firstItem['id']);
        $this->assertEquals('savings', $firstItem['category']);
        $this->assertEquals(1234.56, $firstItem['amount']);
        $this->assertEquals('Test Transaction', $firstItem['description']);
        $this->assertEquals('$1,234.56', $firstItem['formatted_amount']);
        $this->assertStringContainsString(Carbon::now()->format('M'), $firstItem['date']);
    }

    public function test_get_recent_activity_respects_custom_limit()
    {
        for ($i = 0; $i < 10; $i++) {
            Transaction::factory()->create([
                'user_id' => $this->user->id,
                'category' => 'savings',
                'amount' => 100,
                'transaction_date' => Carbon::now()->subDays($i),
            ]);
        }

        $result = $this->dashboardService->getRecentActivity($this->user->id, 3);

        $this->assertCount(3, $result);
    }

    public function test_get_dashboard_data_aggregates_all_data()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 1000,
            'transaction_date' => Carbon::now(),
        ]);

        $result = $this->dashboardService->getDashboardData($this->user->id);

        $this->assertArrayHasKey('glow_metric', $result);
        $this->assertArrayHasKey('quick_summary', $result);
        $this->assertArrayHasKey('recent_activity', $result);

        $this->assertIsArray($result['glow_metric']);
        $this->assertIsArray($result['quick_summary']);
        $this->assertInstanceOf(\Illuminate\Support\Collection::class, $result['recent_activity']);
    }

    public function test_calculate_monthly_net_flow_for_specific_month()
    {
        $targetMonth = Carbon::now()->subMonths(2);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 800,
            'transaction_date' => $targetMonth,
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 300,
            'transaction_date' => $targetMonth,
        ]);

        // Current month transaction (should not be included)
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 1000,
            'transaction_date' => Carbon::now(),
        ]);

        $result = $this->dashboardService->calculateMonthlyNetFlow($this->user->id, $targetMonth);

        $this->assertEquals(500, $result); // 800 - 300
    }

    public function test_get_historical_net_flow_returns_correct_number_of_months()
    {
        // Create some transactions
        for ($i = 0; $i < 6; $i++) {
            Transaction::factory()->create([
                'user_id' => $this->user->id,
                'category' => 'savings',
                'amount' => 500,
                'transaction_date' => Carbon::now()->subMonths($i),
            ]);
        }

        $result = $this->dashboardService->getHistoricalNetFlow($this->user->id, 6);

        $this->assertCount(6, $result);
        $this->assertArrayHasKey('month', $result[0]);
        $this->assertArrayHasKey('net_flow', $result[0]);
        $this->assertArrayHasKey('status', $result[0]);
    }

    public function test_get_historical_net_flow_orders_from_oldest_to_newest()
    {
        for ($i = 5; $i >= 0; $i--) {
            Transaction::factory()->create([
                'user_id' => $this->user->id,
                'category' => 'savings',
                'amount' => 100 * ($i + 1),
                'transaction_date' => Carbon::now()->subMonths($i),
            ]);
        }

        $result = $this->dashboardService->getHistoricalNetFlow($this->user->id, 6);

        // First item should be oldest month
        $firstMonth = Carbon::now()->subMonths(5)->format('M Y');
        $this->assertEquals($firstMonth, $result[0]['month']);

        // Last item should be current month
        $lastMonth = Carbon::now()->format('M Y');
        $this->assertEquals($lastMonth, $result[5]['month']);
    }

    public function test_glow_metric_handles_decimal_precision()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 123.456,
            'transaction_date' => Carbon::now(),
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 45.678,
            'transaction_date' => Carbon::now(),
        ]);

        $result = $this->dashboardService->calculateGlowMetric($this->user->id);

        // Net flow should be rounded to 2 decimals
        $this->assertEquals(77.78, $result['net_flow']); // 123.456 - 45.678 = 77.778 rounded to 77.78
    }

    public function test_glow_metric_includes_month_label()
    {
        $result = $this->dashboardService->calculateGlowMetric($this->user->id);

        $expectedMonth = Carbon::now()->format('F Y');
        $this->assertEquals($expectedMonth, $result['month']);
    }
}
