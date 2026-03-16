<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Services\ProjectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectionServiceIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private ProjectionService $projectionService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->projectionService = app(ProjectionService::class);
    }

    public function test_complete_projection_workflow(): void
    {
        // Create user with investment history
        $user = User::factory()->create();

        // Create realistic investment portfolio
        $investments = [
            ['amount' => 5000, 'description' => 'Tesla Stock', 'date' => now()->subMonths(12)],
            ['amount' => 3000, 'description' => 'US Treasury Bonds', 'date' => now()->subMonths(9)],
            ['amount' => 2000, 'description' => 'Bitcoin', 'date' => now()->subMonths(6)],
            ['amount' => 4000, 'description' => 'Vanguard ETF', 'date' => now()->subMonths(3)],
            ['amount' => 1500, 'description' => 'Real Estate REIT', 'date' => now()->subMonth()],
        ];

        foreach ($investments as $investment) {
            Transaction::factory()->investment()->create([
                'user_id' => $user->id,
                'amount' => $investment['amount'],
                'description' => $investment['description'],
                'transaction_date' => $investment['date'],
            ]);
        }

        // Test portfolio breakdown
        $breakdown = $this->projectionService->calculatePortfolioBreakdown($user->id);
        
        $this->assertEquals(15500, $breakdown['total_invested']);
        $this->assertNotEmpty($breakdown['chart_data']);
        $this->assertGreaterThan(0, count($breakdown['breakdown']));

        // Test user projections
        $projections = $this->projectionService->getUserProjections($user->id);
        
        $this->assertNotEmpty($projections);
        $this->assertCount(3, $projections); // Default 5, 10, 20 years
        
        // Verify 5-year projection
        $fiveYear = $projections[0];
        $this->assertEquals(5, $fiveYear['years']);
        $this->assertGreaterThan(15500, $fiveYear['final_amount']);
        
        // Verify 10-year projection is greater than 5-year
        $tenYear = $projections[1];
        $this->assertGreaterThan($fiveYear['final_amount'], $tenYear['final_amount']);
        
        // Verify 20-year projection is greatest
        $twentyYear = $projections[2];
        $this->assertGreaterThan($tenYear['final_amount'], $twentyYear['final_amount']);
    }

    public function test_real_time_projection_updates_with_new_transactions(): void
    {
        $user = User::factory()->create();

        // Initial investment
        Transaction::factory()->investment()->create([
            'user_id' => $user->id,
            'amount' => 10000,
            'transaction_date' => now()->subYear(),
        ]);

        // Get initial projections
        $initialProjections = $this->projectionService->getUserProjections($user->id);
        $initialFiveYear = collect($initialProjections)->firstWhere('years', 5);

        // Add new investment
        Transaction::factory()->investment()->create([
            'user_id' => $user->id,
            'amount' => 5000,
            'transaction_date' => now(),
        ]);

        // Get updated projections
        $updatedProjections = $this->projectionService->getUserProjections($user->id);
        $updatedFiveYear = collect($updatedProjections)->firstWhere('years', 5);

        // Updated projection should be higher
        $this->assertGreaterThan(
            $initialFiveYear['final_amount'],
            $updatedFiveYear['final_amount']
        );
    }

    public function test_portfolio_diversification_analysis(): void
    {
        $user = User::factory()->create();

        // Create diversified portfolio
        Transaction::factory()->investment()->create([
            'user_id' => $user->id,
            'amount' => 10000,
            'description' => 'Tech Stocks Portfolio',
        ]);

        Transaction::factory()->investment()->create([
            'user_id' => $user->id,
            'amount' => 5000,
            'description' => 'Government Bonds',
        ]);

        Transaction::factory()->investment()->create([
            'user_id' => $user->id,
            'amount' => 3000,
            'description' => 'Cryptocurrency Portfolio',
        ]);

        Transaction::factory()->investment()->create([
            'user_id' => $user->id,
            'amount' => 2000,
            'description' => 'Real Estate Investment Trust',
        ]);

        $breakdown = $this->projectionService->calculatePortfolioBreakdown($user->id);

        // Verify total
        $this->assertEquals(20000, $breakdown['total_invested']);

        // Verify diversification across multiple types
        $this->assertGreaterThan(3, count($breakdown['breakdown']));

        // Verify percentages
        $chartData = $breakdown['chart_data'];
        $totalPercentage = array_sum(array_column($chartData, 'percentage'));
        $this->assertEquals(100, $totalPercentage);

        // Verify largest allocation is stocks
        $this->assertEquals('Stocks', $chartData[0]['type']);
        $this->assertEquals(50, $chartData[0]['percentage']);
    }

    public function test_yearly_growth_chart_data_generation(): void
    {
        $user = User::factory()->create();

        // Create investment portfolio
        Transaction::factory()->investment()->create([
            'user_id' => $user->id,
            'amount' => 10000,
        ]);

        // Add some recent monthly investments for contribution estimation
        for ($i = 0; $i < 6; $i++) {
            Transaction::factory()->investment()->create([
                'user_id' => $user->id,
                'amount' => 500,
                'transaction_date' => now()->subMonths($i),
            ]);
        }

        // Generate yearly growth data
        $yearlyData = $this->projectionService->calculateYearlyGrowth(
            principal: 10000,
            monthlyContribution: 500,
            annualRate: 0.07,
            maxYears: 10
        );

        $this->assertCount(11, $yearlyData); // Years 0-10

        // Verify data is suitable for charting
        foreach ($yearlyData as $data) {
            $this->assertArrayHasKey('year', $data);
            $this->assertArrayHasKey('amount', $data);
            $this->assertIsInt($data['year']);
            $this->assertIsFloat($data['amount']);
            $this->assertGreaterThanOrEqual(0, $data['amount']);
        }

        // Verify growth trend
        $firstYearAmount = $yearlyData[1]['amount'];
        $lastYearAmount = $yearlyData[10]['amount'];
        $this->assertGreaterThan($firstYearAmount, $lastYearAmount);
    }

    public function test_multiple_users_independent_projections(): void
    {
        // Create two users with different investment profiles
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User 1: Conservative investor
        Transaction::factory()->investment()->create([
            'user_id' => $user1->id,
            'amount' => 50000,
            'description' => 'Government Bonds',
        ]);

        // User 2: Aggressive investor
        Transaction::factory()->investment()->create([
            'user_id' => $user2->id,
            'amount' => 50000,
            'description' => 'Tech Stocks',
        ]);

        // Get projections for both users
        $user1Projections = $this->projectionService->getUserProjections($user1->id);
        $user2Projections = $this->projectionService->getUserProjections($user2->id);

        // Both should have valid projections
        $this->assertNotEmpty($user1Projections);
        $this->assertNotEmpty($user2Projections);

        // Get portfolio breakdowns
        $user1Breakdown = $this->projectionService->calculatePortfolioBreakdown($user1->id);
        $user2Breakdown = $this->projectionService->calculatePortfolioBreakdown($user2->id);

        // Verify independent calculations
        $this->assertEquals(50000, $user1Breakdown['total_invested']);
        $this->assertEquals(50000, $user2Breakdown['total_invested']);

        // Verify different portfolio compositions
        $this->assertNotEquals(
            $user1Breakdown['breakdown'],
            $user2Breakdown['breakdown']
        );
    }

    public function test_projection_with_no_investment_history(): void
    {
        $user = User::factory()->create();

        // No investments yet
        $breakdown = $this->projectionService->calculatePortfolioBreakdown($user->id);
        
        $this->assertEquals(0, $breakdown['total_invested']);
        $this->assertEmpty($breakdown['breakdown']);
        $this->assertEmpty($breakdown['chart_data']);

        // Can still calculate hypothetical projections
        $projections = $this->projectionService->calculateProjections(
            principal: 5000,
            monthlyContribution: 200,
            annualRate: 0.07
        );

        $this->assertNotEmpty($projections);
        $this->assertCount(3, $projections);
    }

    public function test_service_integration_with_encryption(): void
    {
        $user = User::factory()->create();

        // Create investment with encrypted amount
        $transaction = Transaction::factory()->investment()->create([
            'user_id' => $user->id,
            'amount' => 12345.67,
            'description' => 'Index Fund Investment',
        ]);

        // Verify encryption is working
        $this->assertNotEquals(
            '12345.67',
            $transaction->getAttributes()['amount_encrypted']
        );

        // Service should properly decrypt and calculate
        $breakdown = $this->projectionService->calculatePortfolioBreakdown($user->id);
        
        $this->assertEquals(12345.67, $breakdown['total_invested']);
    }

    public function test_monthly_contribution_estimation_from_history(): void
    {
        $user = User::factory()->create();

        // Create consistent monthly investments over 6 months
        for ($i = 0; $i < 6; $i++) {
            Transaction::factory()->investment()->create([
                'user_id' => $user->id,
                'amount' => 1000,
                'transaction_date' => now()->subMonths($i),
            ]);
        }

        // Get projections (should estimate ~$1000/month contribution)
        $projections = $this->projectionService->getUserProjections($user->id);
        
        $tenYearProjection = collect($projections)->firstWhere('years', 10);
        
        // With ~$1000/month, 10 years should have significant contributions
        // Principal: ~$6000 + Contributions: ~$120,000 = ~$126,000
        $this->assertGreaterThanOrEqual(120000, $tenYearProjection['total_contributed']);
    }
}
