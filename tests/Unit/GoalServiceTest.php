<?php

namespace Tests\Unit;

use App\Models\Goal;
use App\Models\User;
use App\Services\GoalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoalServiceTest extends TestCase
{
    use RefreshDatabase;

    private GoalService $goalService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->goalService = new GoalService();
    }

    public function test_calculate_progress(): void
    {
        $progress = $this->goalService->calculateProgress(2500, 10000);
        
        $this->assertEquals(25.0, $progress);
    }

    public function test_calculate_progress_with_zero_target(): void
    {
        $progress = $this->goalService->calculateProgress(1000, 0);
        
        $this->assertEquals(0.0, $progress);
    }

    public function test_calculate_progress_caps_at_100(): void
    {
        $progress = $this->goalService->calculateProgress(15000, 10000);
        
        $this->assertEquals(100.0, $progress);
    }

    public function test_calculate_progress_never_negative(): void
    {
        $progress = $this->goalService->calculateProgress(-500, 10000);
        
        $this->assertEquals(0.0, $progress);
    }

    public function test_calculate_remaining_amount(): void
    {
        $remaining = $this->goalService->calculateRemainingAmount(2500, 10000);
        
        $this->assertEquals(7500.0, $remaining);
    }

    public function test_calculate_remaining_amount_with_goal_reached(): void
    {
        $remaining = $this->goalService->calculateRemainingAmount(10000, 10000);
        
        $this->assertEquals(0.0, $remaining);
    }

    public function test_calculate_remaining_amount_with_overfunding(): void
    {
        $remaining = $this->goalService->calculateRemainingAmount(15000, 10000);
        
        $this->assertEquals(0.0, $remaining);
    }

    public function test_is_milestone_reached(): void
    {
        $this->assertTrue($this->goalService->isMilestoneReached(50, 50));
        $this->assertTrue($this->goalService->isMilestoneReached(75, 50));
        $this->assertFalse($this->goalService->isMilestoneReached(25, 50));
    }

    public function test_update_goal_milestones_50_percent(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 10000,
            'current_amount' => 5000,
            'milestone_50_reached' => false,
            'milestone_100_reached' => false,
        ]);

        $newMilestones = $this->goalService->updateGoalMilestones($goal);

        $this->assertContains(50, $newMilestones);
        $this->assertNotContains(100, $newMilestones);
        $this->assertTrue($goal->fresh()->milestone_50_reached);
        $this->assertFalse($goal->fresh()->milestone_100_reached);
        $this->assertFalse($goal->fresh()->is_completed);
    }

    public function test_update_goal_milestones_100_percent(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 10000,
            'current_amount' => 10000,
            'milestone_50_reached' => true,
            'milestone_100_reached' => false,
        ]);

        $newMilestones = $this->goalService->updateGoalMilestones($goal);

        $this->assertContains(100, $newMilestones);
        $this->assertTrue($goal->fresh()->milestone_100_reached);
        $this->assertTrue($goal->fresh()->is_completed);
    }

    public function test_update_goal_milestones_both_at_once(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 10000,
            'current_amount' => 10000,
            'milestone_50_reached' => false,
            'milestone_100_reached' => false,
        ]);

        $newMilestones = $this->goalService->updateGoalMilestones($goal);

        $this->assertContains(50, $newMilestones);
        $this->assertContains(100, $newMilestones);
        $this->assertTrue($goal->fresh()->milestone_50_reached);
        $this->assertTrue($goal->fresh()->milestone_100_reached);
        $this->assertTrue($goal->fresh()->is_completed);
    }

    public function test_update_goal_milestones_no_new_milestones(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 10000,
            'current_amount' => 2500,
            'milestone_50_reached' => false,
            'milestone_100_reached' => false,
        ]);

        $newMilestones = $this->goalService->updateGoalMilestones($goal);

        $this->assertEmpty($newMilestones);
    }

    public function test_get_milestone_celebrations(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'name' => 'Emergency Fund',
            'target_amount' => 10000,
            'current_amount' => 5000,
            'milestone_50_reached' => true,
            'milestone_100_reached' => false,
        ]);

        $celebrations = $this->goalService->getMilestoneCelebrations($goal);

        $this->assertCount(1, $celebrations);
        $this->assertEquals(50, $celebrations[0]['milestone']);
        $this->assertStringContainsString('Emergency Fund', $celebrations[0]['message']);
    }

    public function test_get_milestone_celebrations_completed(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'name' => 'Retirement',
            'target_amount' => 50000,
            'current_amount' => 50000,
            'milestone_50_reached' => true,
            'milestone_100_reached' => true,
            'is_completed' => true,
        ]);

        $celebrations = $this->goalService->getMilestoneCelebrations($goal);

        $this->assertCount(2, $celebrations);
        $this->assertEquals(50, $celebrations[0]['milestone']);
        $this->assertEquals(100, $celebrations[1]['milestone']);
    }

    public function test_get_goals_summary(): void
    {
        $user = User::factory()->create();

        Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 10000,
            'current_amount' => 5000,
            'is_completed' => false,
        ]);

        Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 20000,
            'current_amount' => 20000,
            'is_completed' => true,
        ]);

        $summary = $this->goalService->getGoalsSummary($user->id);

        $this->assertEquals(2, $summary['total_goals']);
        $this->assertEquals(1, $summary['active_goals']);
        $this->assertEquals(1, $summary['completed_goals']);
        $this->assertEquals(30000, $summary['total_target_amount']);
        $this->assertEquals(25000, $summary['total_saved_amount']);
        $this->assertEquals(5000, $summary['total_remaining_amount']);
        $this->assertEqualsWithDelta(83.33, $summary['overall_progress'], 0.1);
    }

    public function test_get_goals_summary_with_no_goals(): void
    {
        $user = User::factory()->create();

        $summary = $this->goalService->getGoalsSummary($user->id);

        $this->assertEquals(0, $summary['total_goals']);
        $this->assertEquals(0, $summary['active_goals']);
        $this->assertEquals(0, $summary['completed_goals']);
        $this->assertEquals(0, $summary['overall_progress']);
    }

    public function test_get_active_goals_by_progress_descending(): void
    {
        $user = User::factory()->create();

        $goal1 = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 10000,
            'current_amount' => 2500, // 25%
            'is_completed' => false,
        ]);

        $goal2 = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 20000,
            'current_amount' => 15000, // 75%
            'is_completed' => false,
        ]);

        $goals = $this->goalService->getActiveGoalsByProgress($user->id, 'desc');

        $this->assertCount(2, $goals);
        $this->assertEquals($goal2->id, $goals->first()->id);
        $this->assertEquals($goal1->id, $goals->last()->id);
    }

    public function test_get_active_goals_by_progress_ascending(): void
    {
        $user = User::factory()->create();

        $goal1 = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 10000,
            'current_amount' => 7500, // 75%
            'is_completed' => false,
        ]);

        $goal2 = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 20000,
            'current_amount' => 5000, // 25%
            'is_completed' => false,
        ]);

        $goals = $this->goalService->getActiveGoalsByProgress($user->id, 'asc');

        $this->assertCount(2, $goals);
        $this->assertEquals($goal2->id, $goals->first()->id);
        $this->assertEquals($goal1->id, $goals->last()->id);
    }

    public function test_get_goals_nearing_completion(): void
    {
        $user = User::factory()->create();

        $goalNearCompletion = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 10000,
            'current_amount' => 9200, // 92%
            'is_completed' => false,
        ]);

        $goalNotNear = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 20000,
            'current_amount' => 10000, // 50%
            'is_completed' => false,
        ]);

        $goalsNearCompletion = $this->goalService->getGoalsNearingCompletion($user->id, 10);

        $this->assertCount(1, $goalsNearCompletion);
        $this->assertEquals($goalNearCompletion->id, $goalsNearCompletion->first()->id);
    }

    public function test_calculate_required_monthly_savings(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 12000,
            'current_amount' => 0,
            'target_date' => now()->addMonths(12),
        ]);

        $requiredMonthlySavings = $this->goalService->calculateRequiredMonthlySavings($goal);

        $this->assertEqualsWithDelta(1000.0, $requiredMonthlySavings, 5.0); // ~1000 per month with variance for day calculations
    }

    public function test_calculate_required_monthly_savings_with_no_target_date(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 10000,
            'current_amount' => 0,
            'target_date' => null,
        ]);

        $requiredMonthlySavings = $this->goalService->calculateRequiredMonthlySavings($goal);

        $this->assertNull($requiredMonthlySavings);
    }

    public function test_calculate_required_monthly_savings_with_past_date(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 10000,
            'current_amount' => 0,
            'target_date' => now()->subMonths(1),
        ]);

        $requiredMonthlySavings = $this->goalService->calculateRequiredMonthlySavings($goal);

        $this->assertNull($requiredMonthlySavings);
    }

    public function test_add_contribution(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 10000,
            'current_amount' => 2000,
            'milestone_50_reached' => false,
            'milestone_100_reached' => false,
        ]);

        $result = $this->goalService->addContribution($goal, 3000);

        $this->assertEquals(20.0, $result['previous_progress']);
        $this->assertEquals(50.0, $result['new_progress']);
        $this->assertContains(50, $result['new_milestones']);
        $this->assertEquals(5000.0, $result['remaining_amount']);
        $this->assertFalse($result['is_completed']);
    }

    public function test_add_contribution_completes_goal(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 10000,
            'current_amount' => 9000,
            'milestone_50_reached' => true,
            'milestone_100_reached' => false,
        ]);

        $result = $this->goalService->addContribution($goal, 1000);

        $this->assertEquals(100.0, $result['new_progress']);
        $this->assertContains(100, $result['new_milestones']);
        $this->assertTrue($result['is_completed']);
    }

    public function test_add_contribution_validates_positive_amount(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 10000,
            'current_amount' => 2000,
        ]);

        $this->goalService->addContribution($goal, -500);
    }

    public function test_create_milestone_notification_50_percent(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'name' => 'Emergency Fund',
            'target_amount' => 10000,
        ]);

        $notification = $this->goalService->createMilestoneNotification($goal, 50);

        $this->assertEquals('milestone_50', $notification['type']);
        $this->assertStringContainsString('Emergency Fund', $notification['message']);
        $this->assertEquals('medium', $notification['priority']);
    }

    public function test_create_milestone_notification_100_percent(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'name' => 'Retirement',
            'target_amount' => 50000,
        ]);

        $notification = $this->goalService->createMilestoneNotification($goal, 100);

        $this->assertEquals('goal_completed', $notification['type']);
        $this->assertStringContainsString('Retirement', $notification['message']);
        $this->assertEquals('high', $notification['priority']);
    }

    public function test_get_goal_recommendations(): void
    {
        $user = User::factory()->create(['liquid_balance' => 1000]);

        $recommendations = $this->goalService->getGoalRecommendations($user->id);

        $this->assertCount(3, $recommendations);
        $this->assertEquals('emergency_fund', $recommendations[0]['goal_type']);
        $this->assertEquals('retirement', $recommendations[1]['goal_type']);
        $this->assertEquals('home_purchase', $recommendations[2]['goal_type']);
    }

    public function test_get_goal_recommendations_excludes_existing(): void
    {
        $user = User::factory()->create(['liquid_balance' => 1000]);
        
        Goal::factory()->create([
            'user_id' => $user->id,
            'goal_type' => 'emergency_fund',
        ]);

        $recommendations = $this->goalService->getGoalRecommendations($user->id);

        $this->assertCount(2, $recommendations);
        $this->assertEquals('retirement', $recommendations[0]['goal_type']);
        $this->assertEquals('home_purchase', $recommendations[1]['goal_type']);
    }

    public function test_is_goal_on_track(): void
    {
        $user = User::factory()->create();
        
        // Goal created 6 months ago with 12 month deadline, 60% complete (ahead of schedule)
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 10000,
            'current_amount' => 6000, // 60% complete
            'target_date' => now()->addMonths(6),
            'created_at' => now()->subMonths(6),
        ]);

        $status = $this->goalService->isGoalOnTrack($goal);

        $this->assertTrue($status['on_track']);
        $this->assertEquals('on_track', $status['status']);
        $this->assertEqualsWithDelta(50.0, $status['expected_progress'], 2.0);
    }

    public function test_is_goal_on_track_behind_schedule(): void
    {
        $user = User::factory()->create();
        
        // Goal created 6 months ago with 12 month deadline, but only 25% complete
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 12000,
            'current_amount' => 3000, // 25% complete
            'target_date' => now()->addMonths(6),
            'created_at' => now()->subMonths(6),
        ]);

        $status = $this->goalService->isGoalOnTrack($goal);

        $this->assertFalse($status['on_track']);
        $this->assertEquals('behind', $status['status']);
    }

    public function test_is_goal_on_track_no_deadline(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 10000,
            'current_amount' => 5000,
            'target_date' => null,
        ]);

        $status = $this->goalService->isGoalOnTrack($goal);

        $this->assertNull($status['on_track']);
        $this->assertEquals('no_deadline', $status['status']);
    }

    public function test_is_goal_on_track_completed(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create([
            'user_id' => $user->id,
            'target_amount' => 10000,
            'current_amount' => 10000,
            'is_completed' => true,
            'target_date' => now()->addMonths(6),
        ]);

        $status = $this->goalService->isGoalOnTrack($goal);

        $this->assertNull($status['on_track']);
        $this->assertEquals('completed', $status['status']);
    }

    public function test_get_supported_milestones(): void
    {
        $milestones = $this->goalService->getSupportedMilestones();

        $this->assertEquals([50, 100], $milestones);
    }
}
