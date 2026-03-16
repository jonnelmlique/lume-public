<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\User;
use App\Services\GoalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoalServiceIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private GoalService $goalService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->goalService = app(GoalService::class);
    }

    public function test_complete_goal_tracking_workflow(): void
    {
        $user = User::factory()->create(['liquid_balance' => 2000]);

        // Create a goal
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'name' => 'Emergency Fund',
            'goal_type' => 'emergency_fund',
            'target_amount' => 10000,
            'current_amount' => 0,
            'target_date' => now()->addMonths(12),
            'milestone_50_reached' => false,
            'milestone_100_reached' => false,
        ]);

        // Initial state
        $this->assertEquals(0.0, $goal->progress_percentage);
        $this->assertFalse($goal->milestone_50_reached);
        $this->assertFalse($goal->milestone_100_reached);

        // Add first contribution (25%)
        $result1 = $this->goalService->addContribution($goal, 2500);
        $this->assertEquals(25.0, $result1['new_progress']);
        $this->assertEmpty($result1['new_milestones']);

        // Add second contribution (reaching 50%)
        $result2 = $this->goalService->addContribution($goal, 2500);
        $this->assertEquals(50.0, $result2['new_progress']);
        $this->assertContains(50, $result2['new_milestones']);

        // Verify milestone celebration
        $celebrations = $this->goalService->getMilestoneCelebrations($goal->fresh());
        $this->assertCount(1, $celebrations);
        $this->assertEquals(50, $celebrations[0]['milestone']);

        // Add final contribution (reaching 100%)
        $result3 = $this->goalService->addContribution($goal, 5000);
        $this->assertEquals(100.0, $result3['new_progress']);
        $this->assertContains(100, $result3['new_milestones']);
        $this->assertTrue($result3['is_completed']);

        // Verify goal is completed
        $goal->refresh();
        $this->assertTrue($goal->is_completed);
        $this->assertTrue($goal->milestone_50_reached);
        $this->assertTrue($goal->milestone_100_reached);
    }

    public function test_multiple_goals_management(): void
    {
        $user = User::factory()->create();

        // Create multiple goals
        $emergencyFund = Goal::factory()->create([
            'user_id' => $user->id,
            'goal_type' => 'emergency_fund',
            'target_amount' => 5000,
            'current_amount' => 2500, // 50%
        ]);

        $retirement = Goal::factory()->create([
            'user_id' => $user->id,
            'goal_type' => 'retirement',
            'target_amount' => 100000,
            'current_amount' => 10000, // 10%
        ]);

        $house = Goal::factory()->create([
            'user_id' => $user->id,
            'goal_type' => 'home_purchase',
            'target_amount' => 50000,
            'current_amount' => 45000, // 90%
            'is_completed' => false,
        ]);

        // Get goals summary
        $summary = $this->goalService->getGoalsSummary($user->id);
        $this->assertEquals(3, $summary['total_goals']);
        $this->assertEquals(3, $summary['active_goals']);
        $this->assertEquals(155000, $summary['total_target_amount']);
        $this->assertEquals(57500, $summary['total_saved_amount']);

        // Get goals by progress
        $goalsByProgress = $this->goalService->getActiveGoalsByProgress($user->id, 'desc');
        $this->assertEquals($house->id, $goalsByProgress->first()->id);
        $this->assertEquals($retirement->id, $goalsByProgress->last()->id);

        // Get goals nearing completion
        $nearingCompletion = $this->goalService->getGoalsNearingCompletion($user->id, 10);
        $this->assertCount(1, $nearingCompletion);
        $this->assertEquals($house->id, $nearingCompletion->first()->id);
    }

    public function test_goal_recommendations_system(): void
    {
        $user = User::factory()->create(['liquid_balance' => 3000]);

        // Get initial recommendations (all 3)
        $recommendations = $this->goalService->getGoalRecommendations($user->id);
        $this->assertCount(3, $recommendations);

        // Create emergency fund goal
        Goal::factory()->create([
            'user_id' => $user->id,
            'goal_type' => 'emergency_fund',
        ]);

        // Get updated recommendations (should have 2)
        $updatedRecommendations = $this->goalService->getGoalRecommendations($user->id);
        $this->assertCount(2, $updatedRecommendations);
        
        $goalTypes = array_column($updatedRecommendations, 'goal_type');
        $this->assertNotContains('emergency_fund', $goalTypes);
        $this->assertContains('retirement', $goalTypes);
        $this->assertContains('home_purchase', $goalTypes);
    }

    public function test_goal_timeline_tracking(): void
    {
        $user = User::factory()->create();

        // Goal with 10 month deadline, 55% complete after 5 months (ahead of schedule)
        $onTrackGoal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 10000,
            'current_amount' => 5500,
            'target_date' => now()->addMonths(5),
            'created_at' => now()->subMonths(5),
        ]);

        $onTrackStatus = $this->goalService->isGoalOnTrack($onTrackGoal);
        $this->assertTrue($onTrackStatus['on_track']);
        $this->assertEquals('on_track', $onTrackStatus['status']);

        // Goal with 10 month deadline, only 20% complete after 5 months
        $behindGoal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 10000,
            'current_amount' => 2000,
            'target_date' => now()->addMonths(5),
            'created_at' => now()->subMonths(5),
        ]);

        $behindStatus = $this->goalService->isGoalOnTrack($behindGoal);
        $this->assertFalse($behindStatus['on_track']);
        $this->assertEquals('behind', $behindStatus['status']);

        // Calculate required monthly savings
        $requiredSavings = $this->goalService->calculateRequiredMonthlySavings($behindGoal);
        $this->assertEqualsWithDelta(1600.0, $requiredSavings, 20.0); // 8000 remaining / ~5 months (variance due to exact day calculations)
    }

    public function test_milestone_notification_creation(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'name' => 'Vacation Fund',
            'target_amount' => 5000,
        ]);

        // Create 50% milestone notification
        $notification50 = $this->goalService->createMilestoneNotification($goal, 50);
        $this->assertEquals('milestone_50', $notification50['type']);
        $this->assertEquals('Halfway to Your Goal!', $notification50['title']);
        $this->assertStringContainsString('Vacation Fund', $notification50['message']);
        $this->assertEquals('medium', $notification50['priority']);

        // Create 100% milestone notification
        $notification100 = $this->goalService->createMilestoneNotification($goal, 100);
        $this->assertEquals('goal_completed', $notification100['type']);
        $this->assertEquals('Goal Achieved! 🎉', $notification100['title']);
        $this->assertStringContainsString('Vacation Fund', $notification100['message']);
        $this->assertStringContainsString('5,000', $notification100['message']);
        $this->assertEquals('high', $notification100['priority']);
    }

    public function test_contribution_with_milestone_progression(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 1000,
            'current_amount' => 0,
            'milestone_50_reached' => false,
            'milestone_100_reached' => false,
        ]);

        // Contribute to 30%
        $result1 = $this->goalService->addContribution($goal, 300);
        $this->assertEquals(30.0, $result1['new_progress']);
        $this->assertEmpty($result1['new_milestones']);

        // Contribute to 50% exactly (reaches 50% milestone)
        $result2 = $this->goalService->addContribution($goal, 200);
        $this->assertEquals(50.0, $result2['new_progress']);
        $this->assertContains(50, $result2['new_milestones']);

        // Contribute to 110% (crosses 100% milestone)
        $result3 = $this->goalService->addContribution($goal, 600);
        $this->assertEquals(100.0, $result3['new_progress']);
        $this->assertContains(100, $result3['new_milestones']);
        $this->assertTrue($result3['is_completed']);

        // Verify final state
        $goal->refresh();
        $this->assertEquals(1100, $goal->current_amount);
        $this->assertTrue($goal->is_completed);
        $this->assertTrue($goal->milestone_50_reached);
        $this->assertTrue($goal->milestone_100_reached);
    }

    public function test_goals_with_different_types(): void
    {
        $user = User::factory()->create();

        $types = ['emergency_fund', 'retirement', 'home_purchase'];
        
        foreach ($types as $type) {
            Goal::factory()->create([
                'user_id' => $user->id,
                'goal_type' => $type,
                'target_amount' => 10000,
                'current_amount' => 2500,
            ]);
        }

        $summary = $this->goalService->getGoalsSummary($user->id);
        $this->assertEquals(3, $summary['total_goals']);
        $this->assertEquals(30000, $summary['total_target_amount']);
        $this->assertEquals(7500, $summary['total_saved_amount']);
    }

    public function test_progress_calculations_with_encrypted_amounts(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 12345.67,
            'current_amount' => 6789.01,
        ]);

        // Verify amounts are encrypted in database
        $rawGoal = \DB::table('goals')->find($goal->id);
        $this->assertNotEquals('12345.67', $rawGoal->target_amount_encrypted);
        $this->assertNotEquals('6789.01', $rawGoal->current_amount_encrypted);

        // Verify service can calculate with encrypted data
        $progress = $this->goalService->calculateProgress(
            $goal->current_amount,
            $goal->target_amount
        );
        $this->assertEqualsWithDelta(55.0, $progress, 0.1);

        $remaining = $this->goalService->calculateRemainingAmount(
            $goal->current_amount,
            $goal->target_amount
        );
        $this->assertEqualsWithDelta(5556.66, $remaining, 0.1);
    }

    public function test_concurrent_contributions_to_same_goal(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 5000,
            'current_amount' => 0,
        ]);

        // Simulate multiple contributions
        $this->goalService->addContribution($goal, 1000);
        $goal->refresh();
        
        $this->goalService->addContribution($goal, 1500);
        $goal->refresh();
        
        $this->goalService->addContribution($goal, 1000);
        $goal->refresh();

        // Verify final state
        $this->assertEquals(3500, $goal->current_amount);
        $this->assertEquals(70.0, $goal->progress_percentage);
        $this->assertTrue($goal->milestone_50_reached);
        $this->assertFalse($goal->milestone_100_reached);
    }
}
