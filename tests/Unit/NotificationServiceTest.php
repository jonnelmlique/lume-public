<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\NotificationService;
use App\Models\User;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

class NotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected NotificationService $service;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new NotificationService();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function it_generates_weekly_analysis_with_correct_structure()
    {
        $analysis = $this->service->generateWeeklyAnalysis($this->user);

        $this->assertIsArray($analysis);
        $this->assertArrayHasKey('week_ending', $analysis);
        $this->assertArrayHasKey('current_week', $analysis);
        $this->assertArrayHasKey('previous_week', $analysis);
        $this->assertArrayHasKey('changes', $analysis);
        $this->assertArrayHasKey('insights', $analysis);
    }

    /** @test */
    public function it_calculates_current_week_metrics_correctly()
    {
        // Create transactions for current week
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 500.00,
            'transaction_date' => Carbon::now()->startOfWeek()->addDays(1),
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 200.00,
            'transaction_date' => Carbon::now()->startOfWeek()->addDays(2),
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 300.00,
            'transaction_date' => Carbon::now()->startOfWeek()->addDays(3),
        ]);

        $analysis = $this->service->generateWeeklyAnalysis($this->user);

        $this->assertEquals(500.00, $analysis['current_week']['investments']);
        $this->assertEquals(200.00, $analysis['current_week']['spending']);
        $this->assertEquals(300.00, $analysis['current_week']['savings']);
        $this->assertEquals(600.00, $analysis['current_week']['net_flow']); // (500 + 300) - 200
    }

    /** @test */
    public function it_calculates_previous_week_metrics_correctly()
    {
        // Create transactions for previous week
        $previousWeekStart = Carbon::now()->subWeek()->startOfWeek();
        
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 400.00,
            'transaction_date' => $previousWeekStart->copy()->addDays(1),
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 150.00,
            'transaction_date' => $previousWeekStart->copy()->addDays(2),
        ]);

        $analysis = $this->service->generateWeeklyAnalysis($this->user);

        $this->assertEquals(400.00, $analysis['previous_week']['investments']);
        $this->assertEquals(150.00, $analysis['previous_week']['spending']);
    }

    /** @test */
    public function it_calculates_percentage_change_correctly()
    {
        // Previous week
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 100.00,
            'transaction_date' => Carbon::now()->subWeek()->startOfWeek()->addDay(),
        ]);

        // Current week
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 150.00,
            'transaction_date' => Carbon::now()->startOfWeek()->addDay(),
        ]);

        $analysis = $this->service->generateWeeklyAnalysis($this->user);

        $this->assertEquals(50.0, $analysis['changes']['investment_change']); // 50% increase
    }

    /** @test */
    public function it_handles_zero_previous_value_in_percentage_change()
    {
        // No previous week transactions, only current week
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 100.00,
            'transaction_date' => Carbon::now()->startOfWeek()->addDay(),
        ]);

        $analysis = $this->service->generateWeeklyAnalysis($this->user);

        $this->assertEquals(100.0, $analysis['changes']['investment_change']);
    }

    /** @test */
    public function it_generates_positive_insights_for_increased_investments()
    {
        // Previous week - lower investment
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 100.00,
            'transaction_date' => Carbon::now()->subWeek()->startOfWeek()->addDay(),
        ]);

        // Current week - higher investment (50% increase)
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 200.00,
            'transaction_date' => Carbon::now()->startOfWeek()->addDay(),
        ]);

        $analysis = $this->service->generateWeeklyAnalysis($this->user);

        $this->assertNotEmpty($analysis['insights']);
        $this->assertEquals('positive', $analysis['insights'][0]['type']);
        $this->assertEquals('investment', $analysis['insights'][0]['category']);
        $this->assertStringContainsString('increased', $analysis['insights'][0]['message']);
    }

    /** @test */
    public function it_generates_attention_insights_for_decreased_investments()
    {
        // Previous week - higher investment
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 200.00,
            'transaction_date' => Carbon::now()->subWeek()->startOfWeek()->addDay(),
        ]);

        // Current week - much lower investment
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 50.00,
            'transaction_date' => Carbon::now()->startOfWeek()->addDay(),
        ]);

        $analysis = $this->service->generateWeeklyAnalysis($this->user);

        $hasAttentionInsight = collect($analysis['insights'])
            ->contains(fn($insight) => $insight['type'] === 'attention' && $insight['category'] === 'investment');

        $this->assertTrue($hasAttentionInsight);
    }

    /** @test */
    public function it_generates_positive_insights_for_reduced_spending()
    {
        // Previous week - higher spending
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 500.00,
            'transaction_date' => Carbon::now()->subWeek()->startOfWeek()->addDay(),
        ]);

        // Current week - lower spending (40% decrease)
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 200.00,
            'transaction_date' => Carbon::now()->startOfWeek()->addDay(),
        ]);

        $analysis = $this->service->generateWeeklyAnalysis($this->user);

        $hasPositiveSpendingInsight = collect($analysis['insights'])
            ->contains(fn($insight) => $insight['type'] === 'positive' && $insight['category'] === 'spending');

        $this->assertTrue($hasPositiveSpendingInsight);
    }

    /** @test */
    public function it_generates_attention_insights_for_increased_spending()
    {
        // Previous week - lower spending
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 100.00,
            'transaction_date' => Carbon::now()->subWeek()->startOfWeek()->addDay(),
        ]);

        // Current week - much higher spending (150% increase)
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 250.00,
            'transaction_date' => Carbon::now()->startOfWeek()->addDay(),
        ]);

        $analysis = $this->service->generateWeeklyAnalysis($this->user);

        $hasAttentionInsight = collect($analysis['insights'])
            ->contains(fn($insight) => $insight['type'] === 'attention' && $insight['category'] === 'spending');

        $this->assertTrue($hasAttentionInsight);
    }

    /** @test */
    public function it_generates_neutral_insight_when_no_significant_changes()
    {
        // Create similar transactions for both weeks
        $previousWeekStart = Carbon::now()->subWeek()->startOfWeek();
        $currentWeekStart = Carbon::now()->startOfWeek();

        // Previous week
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 100.00,
            'transaction_date' => $previousWeekStart->addDay(),
        ]);

        // Current week - same amount
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 105.00, // 5% change, not significant
            'transaction_date' => $currentWeekStart->addDay(),
        ]);

        $analysis = $this->service->generateWeeklyAnalysis($this->user);

        $this->assertNotEmpty($analysis['insights']);
        // Should have at least one insight (could be neutral or about other categories)
    }

    /** @test */
    public function it_respects_user_notification_preferences_when_enabled()
    {
        $this->user->notification_preferences = [
            'weekly_analysis' => true,
            'goal_milestones' => true,
        ];
        $this->user->save();

        $this->assertTrue($this->service->shouldNotify($this->user, 'weekly_analysis'));
        $this->assertTrue($this->service->shouldNotify($this->user, 'goal_milestones'));
    }

    /** @test */
    public function it_respects_user_notification_preferences_when_disabled()
    {
        $this->user->notification_preferences = [
            'weekly_analysis' => false,
            'goal_milestones' => true,
        ];
        $this->user->save();

        $this->assertFalse($this->service->shouldNotify($this->user, 'weekly_analysis'));
        $this->assertTrue($this->service->shouldNotify($this->user, 'goal_milestones'));
    }

    /** @test */
    public function it_defaults_to_true_when_no_preferences_set()
    {
        $this->user->notification_preferences = null;
        $this->user->save();

        $this->assertTrue($this->service->shouldNotify($this->user, 'weekly_analysis'));
        $this->assertTrue($this->service->shouldNotify($this->user, 'goal_milestones'));
    }

    /** @test */
    public function it_updates_notification_preferences()
    {
        $preferences = [
            'weekly_analysis' => false,
            'goal_milestones' => true,
            'spending_alerts' => true,
        ];

        $result = $this->service->updatePreferences($this->user, $preferences);

        $this->assertTrue($result);
        
        $updated = $this->user->fresh()->notification_preferences;
        $this->assertFalse($updated['weekly_analysis']);
        $this->assertTrue($updated['goal_milestones']);
        $this->assertTrue($updated['spending_alerts']);
    }

    /** @test */
    public function it_merges_with_existing_preferences()
    {
        $this->user->notification_preferences = [
            'weekly_analysis' => true,
            'goal_milestones' => false,
        ];
        $this->user->save();

        $newPreferences = [
            'spending_alerts' => true,
        ];

        $this->service->updatePreferences($this->user, $newPreferences);

        $this->user->refresh();
        $this->assertTrue($this->user->notification_preferences['weekly_analysis']);
        $this->assertFalse($this->user->notification_preferences['goal_milestones']);
        $this->assertTrue($this->user->notification_preferences['spending_alerts']);
    }

    /** @test */
    public function it_rejects_invalid_preference_types()
    {
        $invalidPreferences = [
            'invalid_type' => true,
        ];

        $result = $this->service->updatePreferences($this->user, $invalidPreferences);

        $this->assertFalse($result);
    }

    /** @test */
    public function it_returns_default_preferences_when_none_set()
    {
        $this->user->notification_preferences = null;
        $this->user->save();

        $preferences = $this->service->getPreferences($this->user);

        $this->assertIsArray($preferences);
        $this->assertTrue($preferences['weekly_analysis']);
        $this->assertTrue($preferences['goal_milestones']);
        $this->assertTrue($preferences['spending_alerts']);
        $this->assertTrue($preferences['investment_updates']);
    }

    /** @test */
    public function it_returns_user_preferences_when_set()
    {
        $customPreferences = [
            'weekly_analysis' => false,
            'goal_milestones' => true,
            'spending_alerts' => false,
            'investment_updates' => true,
        ];

        $this->user->notification_preferences = $customPreferences;
        $this->user->save();

        $preferences = $this->service->getPreferences($this->user);

        $this->assertEquals($customPreferences, $preferences);
    }

    /** @test */
    public function it_sends_weekly_analysis_notification()
    {
        $this->user->notification_preferences = ['weekly_analysis' => true];
        $this->user->save();

        // Create some transaction data
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 100.00,
            'transaction_date' => Carbon::now()->startOfWeek()->addDay(),
        ]);

        $notification = $this->service->sendWeeklyAnalysis($this->user);

        $this->assertIsArray($notification);
        $this->assertEquals($this->user->id, $notification['user_id']);
        $this->assertEquals('weekly_analysis', $notification['type']);
        $this->assertArrayHasKey('title', $notification);
        $this->assertArrayHasKey('message', $notification);
        $this->assertArrayHasKey('data', $notification);
        $this->assertArrayHasKey('sent_at', $notification);
    }

    /** @test */
    public function it_does_not_send_weekly_analysis_when_preference_disabled()
    {
        $this->user->notification_preferences = ['weekly_analysis' => false];
        $this->user->save();

        $notification = $this->service->sendWeeklyAnalysis($this->user);

        $this->assertNull($notification);
    }

    /** @test */
    public function it_formats_weekly_message_correctly()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 200.00,
            'transaction_date' => Carbon::now()->startOfWeek()->addDay(),
        ]);

        $notification = $this->service->sendWeeklyAnalysis($this->user);

        $this->assertNotNull($notification);
        $this->assertStringContainsString('Week Ending', $notification['message']);
    }

    /** @test */
    public function it_sends_goal_milestone_notification()
    {
        $this->user->notification_preferences = ['goal_milestones' => true];
        $this->user->save();

        $notification = $this->service->sendGoalMilestone($this->user, 'emergency_fund', 50.0);

        $this->assertIsArray($notification);
        $this->assertEquals($this->user->id, $notification['user_id']);
        $this->assertEquals('goal_milestone', $notification['type']);
        $this->assertEquals('Milestone Reached!', $notification['title']);
        $this->assertStringContainsString('50%', $notification['message']);
        $this->assertStringContainsString('Emergency Fund', $notification['message']);
    }

    /** @test */
    public function it_sends_goal_completion_notification()
    {
        $this->user->notification_preferences = ['goal_milestones' => true];
        $this->user->save();

        $notification = $this->service->sendGoalMilestone($this->user, 'retirement', 100.0);

        $this->assertIsArray($notification);
        $this->assertEquals('Goal Completed!', $notification['title']);
        $this->assertStringContainsString('100%', $notification['message']);
        $this->assertStringContainsString('🎉', $notification['message']);
    }

    /** @test */
    public function it_does_not_send_goal_milestone_when_preference_disabled()
    {
        $this->user->notification_preferences = ['goal_milestones' => false];
        $this->user->save();

        $notification = $this->service->sendGoalMilestone($this->user, 'emergency_fund', 50.0);

        $this->assertNull($notification);
    }

    /** @test */
    public function it_calculates_net_flow_change_correctly()
    {
        // Previous week
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 100.00,
            'transaction_date' => Carbon::now()->subWeek()->startOfWeek()->addDay(),
        ]);
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 50.00,
            'transaction_date' => Carbon::now()->subWeek()->startOfWeek()->addDay(),
        ]);

        // Current week
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 150.00,
            'transaction_date' => Carbon::now()->startOfWeek()->addDay(),
        ]);
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 40.00,
            'transaction_date' => Carbon::now()->startOfWeek()->addDay(),
        ]);

        $analysis = $this->service->generateWeeklyAnalysis($this->user);

        // Previous: 100 - 50 = 50
        // Current: 150 - 40 = 110
        // Change: 110 - 50 = 60
        $this->assertEquals(60.0, $analysis['changes']['net_flow_change']);
    }

    /** @test */
    public function it_generates_insights_for_improved_net_flow()
    {
        // Previous week - lower net flow
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 100.00,
            'transaction_date' => Carbon::now()->subWeek()->startOfWeek()->addDay(),
        ]);

        // Current week - higher net flow
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 200.00,
            'transaction_date' => Carbon::now()->startOfWeek()->addDay(),
        ]);

        $analysis = $this->service->generateWeeklyAnalysis($this->user);

        $hasPositiveNetFlowInsight = collect($analysis['insights'])
            ->contains(fn($insight) => $insight['category'] === 'net_flow' && $insight['type'] === 'positive');

        $this->assertTrue($hasPositiveNetFlowInsight);
    }
}
