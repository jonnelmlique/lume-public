<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Goal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class GoalModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_goal_can_be_created_with_valid_data()
    {
        $user = User::factory()->create();
        
        $goal = Goal::create([
            'user_id' => $user->id,
            'name' => 'Emergency Fund',
            'target_amount' => 10000.00,
            'current_amount' => 2500.00,
            'goal_type' => 'emergency_fund',
            'target_date' => '2025-12-31',
        ]);

        $this->assertInstanceOf(Goal::class, $goal);
        $this->assertEquals('Emergency Fund', $goal->name);
        $this->assertEquals(10000.00, $goal->target_amount);
        $this->assertEquals(2500.00, $goal->current_amount);
        $this->assertEquals('emergency_fund', $goal->goal_type);
        $this->assertFalse($goal->is_completed);
        $this->assertFalse($goal->milestone_50_reached);
        $this->assertFalse($goal->milestone_100_reached);
    }

    public function test_goal_belongs_to_user()
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create(['user_id' => $user->id]);

        $this->assertInstanceOf(User::class, $goal->user);
        $this->assertEquals($user->id, $goal->user->id);
    }

    public function test_user_has_many_goals()
    {
        $user = User::factory()->create();
        $goals = Goal::factory()->count(3)->create(['user_id' => $user->id]);

        $this->assertCount(3, $user->goals);
        $this->assertInstanceOf(Goal::class, $user->goals->first());
    }

    public function test_progress_percentage_calculation()
    {
        $goal = Goal::factory()->create([
            'target_amount' => 10000.00,
            'current_amount' => 2500.00,
        ]);

        $this->assertEquals(25.0, $goal->progress_percentage);
    }

    public function test_progress_percentage_with_zero_target()
    {
        $goal = Goal::factory()->create([
            'target_amount' => 0.00,
            'current_amount' => 1000.00,
        ]);

        $this->assertEquals(0.0, $goal->progress_percentage);
    }

    public function test_progress_percentage_caps_at_100()
    {
        $goal = Goal::factory()->create([
            'target_amount' => 10000.00,
            'current_amount' => 15000.00, // More than target
        ]);

        $this->assertEquals(100.0, $goal->progress_percentage);
    }

    public function test_remaining_amount_calculation()
    {
        $goal = Goal::factory()->create([
            'target_amount' => 10000.00,
            'current_amount' => 2500.00,
        ]);

        $this->assertEquals(7500.00, $goal->remaining_amount);
    }

    public function test_remaining_amount_with_completed_goal()
    {
        $goal = Goal::factory()->create([
            'target_amount' => 10000.00,
            'current_amount' => 12000.00, // More than target
        ]);

        $this->assertEquals(0.0, $goal->remaining_amount);
    }

    public function test_has_reached_milestone()
    {
        $goal = Goal::factory()->create([
            'target_amount' => 10000.00,
            'current_amount' => 6000.00, // 60% progress
        ]);

        $this->assertTrue($goal->hasReachedMilestone(50));
        $this->assertFalse($goal->hasReachedMilestone(100));
    }

    public function test_update_milestones_50_percent()
    {
        $goal = Goal::factory()->create([
            'target_amount' => 10000.00,
            'current_amount' => 5000.00, // Exactly 50%
            'milestone_50_reached' => false,
            'milestone_100_reached' => false,
        ]);

        $newMilestones = $goal->updateMilestones();

        $this->assertContains(50, $newMilestones);
        $this->assertTrue($goal->milestone_50_reached);
        $this->assertFalse($goal->milestone_100_reached);
        $this->assertFalse($goal->is_completed);
    }

    public function test_update_milestones_100_percent()
    {
        $goal = Goal::factory()->create([
            'target_amount' => 10000.00,
            'current_amount' => 10000.00, // Exactly 100%
            'milestone_50_reached' => false,
            'milestone_100_reached' => false,
        ]);

        $newMilestones = $goal->updateMilestones();

        $this->assertContains(50, $newMilestones);
        $this->assertContains(100, $newMilestones);
        $this->assertTrue($goal->milestone_50_reached);
        $this->assertTrue($goal->milestone_100_reached);
        $this->assertTrue($goal->is_completed);
    }

    public function test_update_milestones_no_new_milestones()
    {
        $goal = Goal::factory()->create([
            'target_amount' => 10000.00,
            'current_amount' => 3000.00, // 30% progress
            'milestone_50_reached' => false,
            'milestone_100_reached' => false,
        ]);

        $newMilestones = $goal->updateMilestones();

        $this->assertEmpty($newMilestones);
        $this->assertFalse($goal->milestone_50_reached);
        $this->assertFalse($goal->milestone_100_reached);
        $this->assertFalse($goal->is_completed);
    }

    public function test_is_valid_goal_type()
    {
        $this->assertTrue(Goal::isValidGoalType('emergency_fund'));
        $this->assertTrue(Goal::isValidGoalType('retirement'));
        $this->assertTrue(Goal::isValidGoalType('home_purchase'));
        $this->assertFalse(Goal::isValidGoalType('invalid_type'));
    }

    public function test_scope_by_type()
    {
        $user = User::factory()->create();
        Goal::factory()->emergencyFund()->create(['user_id' => $user->id]);
        Goal::factory()->retirement()->create(['user_id' => $user->id]);
        Goal::factory()->newHouse()->create(['user_id' => $user->id]);

        $emergencyGoals = Goal::byType('emergency_fund')->get();
        $retirementGoals = Goal::byType('retirement')->get();

        $this->assertCount(1, $emergencyGoals);
        $this->assertCount(1, $retirementGoals);
        $this->assertEquals('emergency_fund', $emergencyGoals->first()->goal_type);
        $this->assertEquals('retirement', $retirementGoals->first()->goal_type);
    }

    public function test_scope_for_user()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        
        Goal::factory()->count(2)->create(['user_id' => $user1->id]);
        Goal::factory()->count(3)->create(['user_id' => $user2->id]);

        $user1Goals = Goal::forUser($user1->id)->get();
        $user2Goals = Goal::forUser($user2->id)->get();

        $this->assertCount(2, $user1Goals);
        $this->assertCount(3, $user2Goals);
    }

    public function test_scope_active()
    {
        $user = User::factory()->create();
        Goal::factory()->create(['user_id' => $user->id, 'is_completed' => false]);
        Goal::factory()->create(['user_id' => $user->id, 'is_completed' => false]);
        Goal::factory()->completed()->create(['user_id' => $user->id]);

        $activeGoals = Goal::active()->get();

        $this->assertCount(2, $activeGoals);
        foreach ($activeGoals as $goal) {
            $this->assertFalse($goal->is_completed);
        }
    }

    public function test_scope_completed()
    {
        $user = User::factory()->create();
        Goal::factory()->create(['user_id' => $user->id, 'is_completed' => false]);
        Goal::factory()->completed()->create(['user_id' => $user->id]);
        Goal::factory()->completed()->create(['user_id' => $user->id]);

        $completedGoals = Goal::completed()->get();

        $this->assertCount(2, $completedGoals);
        foreach ($completedGoals as $goal) {
            $this->assertTrue($goal->is_completed);
        }
    }

    public function test_scope_reached_milestone()
    {
        $user = User::factory()->create();
        Goal::factory()->create(['user_id' => $user->id, 'milestone_50_reached' => true]);
        Goal::factory()->create(['user_id' => $user->id, 'milestone_50_reached' => false]);
        Goal::factory()->completed()->create(['user_id' => $user->id]);

        $milestone50Goals = Goal::reachedMilestone(50)->get();
        $milestone100Goals = Goal::reachedMilestone(100)->get();

        $this->assertCount(2, $milestone50Goals); // One explicit + one completed
        $this->assertCount(1, $milestone100Goals); // Only completed
    }

    public function test_amount_encryption_and_decryption()
    {
        $goal = Goal::factory()->create([
            'target_amount' => 12345.67,
            'current_amount' => 6789.01,
        ]);

        // Refresh from database to ensure encryption/decryption works
        $goal->refresh();

        $this->assertEquals(12345.67, $goal->target_amount);
        $this->assertEquals(6789.01, $goal->current_amount);
        
        // Verify that the encrypted values are stored in the database
        $this->assertNotEquals('12345.67', $goal->getAttributes()['target_amount_encrypted']);
        $this->assertNotEquals('6789.01', $goal->getAttributes()['current_amount_encrypted']);
    }

    public function test_current_amount_defaults_to_zero_when_null()
    {
        $goal = Goal::factory()->create([
            'target_amount' => 10000.00,
            'current_amount' => null,
        ]);

        $this->assertEquals(0.0, $goal->current_amount);
    }
}