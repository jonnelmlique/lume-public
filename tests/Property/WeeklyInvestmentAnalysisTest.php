<?php

namespace Tests\Property;

use App\Models\User;
use App\Models\Transaction;
use App\Services\NotificationService;
use Carbon\Carbon;
use Eris\Generator;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Property-based tests for Weekly Investment Analysis
 * 
 * These tests verify that weekly investment analysis calculations maintain
 * correctness properties across all possible transaction scenarios.
 * 
 * **Property 23: Weekly Investment Analysis**
 * **Validates: Requirements 10.1, 10.2**
 */
class WeeklyInvestmentAnalysisTest extends PropertyTestCase
{
    use RefreshDatabase;

    private NotificationService $notificationService;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->notificationService = new NotificationService();
        $this->user = User::factory()->create();
    }

    /**
     * Property: Percentage Change Calculation Correctness
     * 
     * For any two non-negative amounts, the percentage change should be:
     * - 0% when both amounts are equal
     * - Positive when new amount is greater than old amount
     * - Negative when new amount is less than old amount
     * - Infinite (represented as a large number) when old amount is 0 and new is positive
     * 
     * **Validates: Requirement 10.1 - Weekly investment activity analysis**
     */
    public function testPercentageChangeCalculationIsCorrect(): void
    {
        $this->forAllWithIterations(
            Generator\tuple(
                Generator\choose(0, 100000), // previous amount (0 to 100,000)
                Generator\choose(0, 100000)  // current amount (0 to 100,000)
            ),
            function (array $amounts) {
                [$previousAmount, $currentAmount] = $amounts;
                
                // Create transactions for previous week
                if ($previousAmount > 0) {
                    Transaction::factory()->create([
                        'user_id' => $this->user->id,
                        'amount' => $previousAmount,
                        'category' => 'investment',
                        'transaction_date' => Carbon::now()->subWeek()->startOfWeek(),
                    ]);
                }
                
                // Create transactions for current week
                if ($currentAmount > 0) {
                    Transaction::factory()->create([
                        'user_id' => $this->user->id,
                        'amount' => $currentAmount,
                        'category' => 'investment',
                        'transaction_date' => Carbon::now()->startOfWeek(),
                    ]);
                }
                
                $analysis = $this->notificationService->generateWeeklyAnalysis($this->user);
                
                // Verify structure
                $this->assertIsArray($analysis);
                $this->assertArrayHasKey('changes', $analysis);
                $this->assertArrayHasKey('investment_change', $analysis['changes']);
                
                $percentageChange = $analysis['changes']['investment_change'];
                
                // Property: If amounts are equal, change should be 0%
                if ($previousAmount === $currentAmount) {
                    $this->assertEquals(0.0, $percentageChange);
                }
                
                // Property: If current > previous, change should be positive
                if ($currentAmount > $previousAmount && $previousAmount > 0) {
                    $this->assertGreaterThan(0, $percentageChange);
                }
                
                // Property: If current < previous, change should be negative
                if ($currentAmount < $previousAmount && $previousAmount > 0) {
                    $this->assertLessThan(0, $percentageChange);
                }
                
                // Property: If previous is 0 and current > 0, change should be large positive
                if ($previousAmount === 0 && $currentAmount > 0) {
                    $this->assertGreaterThan(0, $percentageChange);
                }
                
                // Clean up for next iteration
                Transaction::where('user_id', $this->user->id)->delete();
            }
        );
    }

    /**
     * Property: Net Flow Conservation
     * 
     * The net flow should always equal (savings + investments - spending).
     * This verifies the fundamental arithmetic of the analysis.
     * 
     * **Validates: Requirement 10.1 - Financial activity tracking**
     */
    public function testNetFlowConservation(): void
    {
        $this->forAllWithIterations(
            Generator\tuple(
                Generator\choose(0, 10000),  // savings
                Generator\choose(0, 10000),  // investments
                Generator\choose(0, 10000)   // spending
            ),
            function (array $amounts) {
                [$savings, $investments, $spending] = $amounts;
                
                // Create current week transactions
                if ($savings > 0) {
                    Transaction::factory()->create([
                        'user_id' => $this->user->id,
                        'amount' => $savings,
                        'category' => 'savings',
                        'transaction_date' => Carbon::now()->startOfWeek(),
                    ]);
                }
                
                if ($investments > 0) {
                    Transaction::factory()->create([
                        'user_id' => $this->user->id,
                        'amount' => $investments,
                        'category' => 'investment',
                        'transaction_date' => Carbon::now()->startOfWeek(),
                    ]);
                }
                
                if ($spending > 0) {
                    Transaction::factory()->create([
                        'user_id' => $this->user->id,
                        'amount' => $spending,
                        'category' => 'spending',
                        'transaction_date' => Carbon::now()->startOfWeek(),
                    ]);
                }
                
                $analysis = $this->notificationService->generateWeeklyAnalysis($this->user);
                
                $currentWeek = $analysis['current_week'];
                $expectedNetFlow = ($currentWeek['savings'] + $currentWeek['investments']) - $currentWeek['spending'];
                
                // Property: Net flow must equal the sum formula
                $this->assertEquals(
                    $expectedNetFlow,
                    $currentWeek['net_flow'],
                    'Net flow should equal (savings + investments - spending)'
                );
                
                // Clean up
                Transaction::where('user_id', $this->user->id)->delete();
            }
        );
    }

    /**
     * Property: Analysis Structure Completeness
     * 
     * Every weekly analysis must contain all required fields with valid types.
     * This ensures the analysis can be reliably used by notification templates.
     * 
     * **Validates: Requirement 10.2 - Percentage changes and insights**
     */
    public function testAnalysisStructureIsComplete(): void
    {
        $this->forAllWithIterations(
            Generator\tuple(
                Generator\choose(0, 5000),   // current week amount
                Generator\choose(0, 5000)    // previous week amount
            ),
            function (array $amounts) {
                [$currentAmount, $previousAmount] = $amounts;
                
                // Create transactions
                if ($currentAmount > 0) {
                    Transaction::factory()->create([
                        'user_id' => $this->user->id,
                        'amount' => $currentAmount,
                        'category' => 'investment',
                        'transaction_date' => Carbon::now()->startOfWeek(),
                    ]);
                }
                
                if ($previousAmount > 0) {
                    Transaction::factory()->create([
                        'user_id' => $this->user->id,
                        'amount' => $previousAmount,
                        'category' => 'investment',
                        'transaction_date' => Carbon::now()->subWeek()->startOfWeek(),
                    ]);
                }
                
                $analysis = $this->notificationService->generateWeeklyAnalysis($this->user);
                
                // Property: Analysis must have all top-level keys
                $this->assertArrayHasKey('week_ending', $analysis);
                $this->assertArrayHasKey('current_week', $analysis);
                $this->assertArrayHasKey('previous_week', $analysis);
                $this->assertArrayHasKey('changes', $analysis);
                $this->assertArrayHasKey('insights', $analysis);
                
                // Property: Week data must have all metrics
                foreach (['current_week', 'previous_week'] as $weekKey) {
                    $this->assertArrayHasKey('investments', $analysis[$weekKey]);
                    $this->assertArrayHasKey('spending', $analysis[$weekKey]);
                    $this->assertArrayHasKey('savings', $analysis[$weekKey]);
                    $this->assertArrayHasKey('net_flow', $analysis[$weekKey]);
                    
                    // All amounts must be numeric and non-negative
                    $this->assertIsNumeric($analysis[$weekKey]['investments']);
                    $this->assertIsNumeric($analysis[$weekKey]['spending']);
                    $this->assertIsNumeric($analysis[$weekKey]['savings']);
                    $this->assertIsNumeric($analysis[$weekKey]['net_flow']);
                    
                    $this->assertGreaterThanOrEqual(0, $analysis[$weekKey]['investments']);
                    $this->assertGreaterThanOrEqual(0, $analysis[$weekKey]['spending']);
                    $this->assertGreaterThanOrEqual(0, $analysis[$weekKey]['savings']);
                }
                
                // Property: Changes must have all change metrics
                $this->assertArrayHasKey('investment_change', $analysis['changes']);
                $this->assertArrayHasKey('spending_change', $analysis['changes']);
                $this->assertArrayHasKey('savings_change', $analysis['changes']);
                $this->assertArrayHasKey('net_flow_change', $analysis['changes']);
                
                // All changes must be numeric
                $this->assertIsNumeric($analysis['changes']['investment_change']);
                $this->assertIsNumeric($analysis['changes']['spending_change']);
                $this->assertIsNumeric($analysis['changes']['savings_change']);
                $this->assertIsNumeric($analysis['changes']['net_flow_change']);
                
                // Property: Insights must be an array
                $this->assertIsArray($analysis['insights']);
                
                // Clean up
                Transaction::where('user_id', $this->user->id)->delete();
            }
        );
    }

    /**
     * Property: Insight Generation Relevance
     * 
     * Insights should reflect the actual changes in financial behavior:
     * - Positive insights for improved metrics (increased investments, reduced spending)
     * - Attention insights for declined metrics (decreased investments, increased spending)
     * - Neutral insights when no significant changes
     * 
     * **Validates: Requirement 10.2 - Actionable insights**
     */
    public function testInsightGenerationReflectsChanges(): void
    {
        $this->forAllWithIterations(
            Generator\tuple(
                Generator\choose(1000, 5000),  // previous investment
                Generator\choose(1000, 10000)  // current investment
            ),
            function (array $amounts) {
                [$previousAmount, $currentAmount] = $amounts;
                
                // Create transactions
                Transaction::factory()->create([
                    'user_id' => $this->user->id,
                    'amount' => $previousAmount,
                    'category' => 'investment',
                    'transaction_date' => Carbon::now()->subWeek()->startOfWeek(),
                ]);
                
                Transaction::factory()->create([
                    'user_id' => $this->user->id,
                    'amount' => $currentAmount,
                    'category' => 'investment',
                    'transaction_date' => Carbon::now()->startOfWeek(),
                ]);
                
                $analysis = $this->notificationService->generateWeeklyAnalysis($this->user);
                $insights = $analysis['insights'];
                
                // Property: Insights must not be empty
                $this->assertNotEmpty($insights, 'Analysis should always generate insights');
                
                // Property: Each insight must have correct structure
                foreach ($insights as $insight) {
                    $this->assertIsArray($insight, 'Each insight should be an array');
                    $this->assertArrayHasKey('type', $insight);
                    $this->assertArrayHasKey('category', $insight);
                    $this->assertArrayHasKey('message', $insight);
                    $this->assertIsString($insight['message']);
                    $this->assertNotEmpty($insight['message']);
                    $this->assertContains($insight['type'], ['positive', 'attention', 'neutral']);
                }
                
                $investmentChange = $analysis['changes']['investment_change'];
                
                // Property: If investments increased significantly, should have positive insight
                if ($investmentChange > 10) {
                    $insightsMessages = array_column($insights, 'message');
                    $insightsText = implode(' ', $insightsMessages);
                    $this->assertTrue(
                        str_contains(strtolower($insightsText), 'great') ||
                        str_contains(strtolower($insightsText), 'good') ||
                        str_contains(strtolower($insightsText), 'increased'),
                        'Significant investment increase should generate positive insight'
                    );
                }
                
                // Property: If investments decreased significantly, should have attention insight
                if ($investmentChange < -10) {
                    $insightsMessages = array_column($insights, 'message');
                    $insightsText = implode(' ', $insightsMessages);
                    $this->assertTrue(
                        str_contains(strtolower($insightsText), 'decreased') ||
                        str_contains(strtolower($insightsText), 'consider') ||
                        str_contains(strtolower($insightsText), 'attention'),
                        'Significant investment decrease should generate attention insight'
                    );
                }
                
                // Clean up
                Transaction::where('user_id', $this->user->id)->delete();
            }
        );
    }

    /**
     * Property: User Data Isolation
     * 
     * Analysis for one user should never include data from another user's transactions.
     * This ensures data privacy and correctness.
     * 
     * **Validates: Requirement 10.1 - User-specific analysis**
     */
    public function testUserDataIsolation(): void
    {
        $this->forAllWithIterations(
            Generator\tuple(
                Generator\choose(1000, 5000),  // user 1 amount
                Generator\choose(1000, 5000)   // user 2 amount
            ),
            function (array $amounts) {
                [$user1Amount, $user2Amount] = $amounts;
                
                $user2 = User::factory()->create();
                
                // Create transaction for user 1
                Transaction::factory()->create([
                    'user_id' => $this->user->id,
                    'amount' => $user1Amount,
                    'category' => 'investment',
                    'transaction_date' => Carbon::now()->startOfWeek(),
                ]);
                
                // Create transaction for user 2 (should not affect user 1's analysis)
                Transaction::factory()->create([
                    'user_id' => $user2->id,
                    'amount' => $user2Amount,
                    'category' => 'investment',
                    'transaction_date' => Carbon::now()->startOfWeek(),
                ]);
                
                $analysis = $this->notificationService->generateWeeklyAnalysis($this->user);
                
                // Property: User 1's analysis should only include user 1's amount
                $this->assertEquals(
                    $user1Amount,
                    $analysis['current_week']['investments'],
                    'User analysis should only include their own transactions'
                );
                
                // Verify user 2's amount is not included
                $this->assertNotEquals(
                    $user1Amount + $user2Amount,
                    $analysis['current_week']['investments'],
                    'User analysis should not include other users\' transactions'
                );
                
                // Clean up
                Transaction::whereIn('user_id', [$this->user->id, $user2->id])->delete();
                $user2->delete();
            }
        );
    }

    /**
     * Property: Time Period Accuracy
     * 
     * Transactions must be correctly categorized into current week and previous week
     * based on their transaction date.
     * 
     * **Validates: Requirement 10.1 - Weekly period tracking**
     */
    public function testTimePeriodAccuracy(): void
    {
        $this->forAllWithIterations(
            Generator\choose(100, 5000),
            function (int $amount) {
                // Create transaction in current week
                $currentWeekTransaction = Transaction::factory()->create([
                    'user_id' => $this->user->id,
                    'amount' => $amount,
                    'category' => 'investment',
                    'transaction_date' => Carbon::now()->startOfWeek()->addDays(2),
                ]);
                
                // Create transaction in previous week
                $previousWeekTransaction = Transaction::factory()->create([
                    'user_id' => $this->user->id,
                    'amount' => $amount * 2,
                    'category' => 'investment',
                    'transaction_date' => Carbon::now()->subWeek()->startOfWeek()->addDays(2),
                ]);
                
                $analysis = $this->notificationService->generateWeeklyAnalysis($this->user);
                
                // Property: Current week should only include current week transaction
                $this->assertEquals(
                    $amount,
                    $analysis['current_week']['investments'],
                    'Current week analysis should only include current week transactions'
                );
                
                // Property: Previous week should only include previous week transaction
                $this->assertEquals(
                    $amount * 2,
                    $analysis['previous_week']['investments'],
                    'Previous week analysis should only include previous week transactions'
                );
                
                // Clean up
                $currentWeekTransaction->delete();
                $previousWeekTransaction->delete();
            }
        );
    }
}
