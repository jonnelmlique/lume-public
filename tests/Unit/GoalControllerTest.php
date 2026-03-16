<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\User;
use App\Models\Goal;
use App\Services\GoalService;
use App\Http\Controllers\GoalController;
use Illuminate\Foundation\Testing\RefreshDatabase;

class GoalControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create([
            'liquid_balance' => 5000.00
        ]);
        
        $this->otherUser = User::factory()->create([
            'liquid_balance' => 3000.00
        ]);
    }

    // Index view tests
    public function test_index_displays_vault_view()
    {
        $response = $this->actingAs($this->user)->get(route('goals.index'));

        $response->assertStatus(200);
        $response->assertViewIs('goals.vault');
        $response->assertViewHas(['summary', 'activeGoals', 'nearingCompletion', 'celebrations', 'user']);
    }

    public function test_index_shows_goals_summary()
    {
        Goal::factory()->create([
            'user_id' => $this->user->id,
            'goal_type' => 'emergency_fund',
            'target_amount' => 10000,
            'current_amount' => 5000,
        ]);

        $response = $this->actingAs($this->user)->get(route('goals.index'));

        $response->assertStatus(200);
        $summary = $response->viewData('summary');
        $this->assertArrayHasKey('total_goals', $summary);
        $this->assertArrayHasKey('active_goals', $summary);
    }

    public function test_index_shows_only_users_own_goals()
    {
        // User's goal
        $userGoal = Goal::factory()->create([
            'user_id' => $this->user->id,
            'goal_type' => 'vacation',
            'target_amount' => 5000,
        ]);

        // Other user's goal
        $otherGoal = Goal::factory()->create([
            'user_id' => $this->otherUser->id,
            'goal_type' => 'home_purchase',
            'target_amount' => 50000,
        ]);

        $response = $this->actingAs($this->user)->get(route('goals.index'));

        $response->assertStatus(200);
        $activeGoals = $response->viewData('activeGoals');
        
        $this->assertTrue($activeGoals->contains('id', $userGoal->id));
        $this->assertFalse($activeGoals->contains('id', $otherGoal->id));
    }

    public function test_index_requires_authentication()
    {
        $response = $this->get(route('goals.index'));

        $response->assertRedirect(route('login'));
    }

    // Create tests
    public function test_create_displays_goal_form()
    {
        $response = $this->actingAs($this->user)->get(route('goals.create'));

        $response->assertStatus(200);
        $response->assertViewIs('goals.create');
        $response->assertViewHas('goalTypes');
    }

    public function test_create_requires_authentication()
    {
        $response = $this->get(route('goals.create'));

        $response->assertRedirect(route('login'));
    }

    // Store tests
    public function test_store_creates_goal_successfully()
    {
        $goalData = [
            'type' => 'emergency_fund',
            'target_amount' => 10000,
            'current_amount' => 0,
            'target_date' => now()->addMonths(12)->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->user)->post(route('goals.store'), $goalData);

        $response->assertRedirect(route('goals.index'));
        $response->assertSessionHas('success');
        
        // Check goal was created with correct data
        $goal = Goal::where('user_id', $this->user->id)
            ->where('goal_type', 'emergency_fund')
            ->first();
        
        $this->assertNotNull($goal);
        $this->assertEquals(10000, $goal->target_amount);
        $this->assertEquals(0, $goal->current_amount);
    }

    public function test_store_validates_required_fields()
    {
        $response = $this->actingAs($this->user)->post(route('goals.store'), []);

        $response->assertSessionHasErrors(['type', 'target_amount']);
    }

    public function test_store_validates_positive_target_amount()
    {
        $goalData = [
            'type' => 'vacation',
            'target_amount' => -100,
        ];

        $response = $this->actingAs($this->user)->post(route('goals.store'), $goalData);

        $response->assertSessionHasErrors('target_amount');
    }

    public function test_store_validates_goal_type()
    {
        $goalData = [
            'type' => 'invalid_type',
            'target_amount' => 5000,
        ];

        $response = $this->actingAs($this->user)->post(route('goals.store'), $goalData);

        $response->assertSessionHasErrors('type');
    }

    public function test_store_validates_future_target_date()
    {
        $goalData = [
            'type' => 'retirement',
            'target_amount' => 100000,
            'target_date' => now()->subDays(1)->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->user)->post(route('goals.store'), $goalData);

        $response->assertSessionHasErrors('target_date');
    }

    public function test_store_updates_milestones_if_current_amount_set()
    {
        $goalData = [
            'type' => 'vacation',
            'target_amount' => 10000,
            'current_amount' => 6000, // 60% progress, should trigger 50% milestone
        ];

        $response = $this->actingAs($this->user)->post(route('goals.store'), $goalData);

        $goal = Goal::where('user_id', $this->user->id)->first();
        $this->assertTrue($goal->milestone_50_reached);
    }

    // Show tests
    public function test_show_displays_goal_details()
    {
        $goal = Goal::factory()->create([
            'user_id' => $this->user->id,
            'goal_type' => 'emergency_fund',
            'target_amount' => 10000,
            'current_amount' => 3000,
        ]);

        $response = $this->actingAs($this->user)->get(route('goals.show', $goal));

        $response->assertStatus(200);
        $response->assertViewIs('goals.show');
        $response->assertViewHas(['goal', 'progress', 'remaining', 'requiredMonthlySavings', 'onTrack']);
    }

    public function test_show_prevents_viewing_other_users_goals()
    {
        $goal = Goal::factory()->create([
            'user_id' => $this->otherUser->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('goals.show', $goal));

        $response->assertStatus(403);
    }

    // Edit tests
    public function test_edit_displays_goal_edit_form()
    {
        $goal = Goal::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('goals.edit', $goal));

        $response->assertStatus(200);
        $response->assertViewIs('goals.edit');
        $response->assertViewHas(['goal', 'goalTypes']);
    }

    public function test_edit_prevents_editing_other_users_goals()
    {
        $goal = Goal::factory()->create([
            'user_id' => $this->otherUser->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('goals.edit', $goal));

        $response->assertStatus(403);
    }

    // Update tests
    public function test_update_modifies_goal_successfully()
    {
        $goal = Goal::factory()->create([
            'user_id' => $this->user->id,
            'goal_type' => 'vacation',
            'target_amount' => 5000,
        ]);

        $updateData = [
            'type' => 'home_purchase',
            'target_amount' => 50000,
            'target_date' => now()->addYears(5)->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->user)->put(route('goals.update', $goal), $updateData);

        $response->assertRedirect(route('goals.index'));
        $response->assertSessionHas('success');
        
        $goal->refresh();
        $this->assertEquals('home_purchase', $goal->goal_type);
        $this->assertEquals(50000, $goal->target_amount);
    }

    public function test_update_validates_input()
    {
        $goal = Goal::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->put(route('goals.update', $goal), [
            'target_amount' => -500,
        ]);

        $response->assertSessionHasErrors('target_amount');
    }

    public function test_update_prevents_modifying_other_users_goals()
    {
        $goal = Goal::factory()->create([
            'user_id' => $this->otherUser->id,
        ]);

        $response = $this->actingAs($this->user)->put(route('goals.update', $goal), [
            'type' => 'vacation',
            'target_amount' => 10000,
        ]);

        $response->assertStatus(403);
    }

    public function test_update_recalculates_milestones()
    {
        $goal = Goal::factory()->create([
            'user_id' => $this->user->id,
            'goal_type' => 'vacation',
            'target_amount' => 10000,
            'current_amount' => 6000,
            'milestone_50_reached' => true,
            'milestone_100_reached' => false,
        ]);

        // Reduce target to trigger 100% milestone
        $updateData = [
            'type' => 'vacation',
            'target_amount' => 5000,
        ];

        $response = $this->actingAs($this->user)->put(route('goals.update', $goal), $updateData);

        $goal->refresh();
        $this->assertTrue($goal->milestone_100_reached);
    }

    // Destroy tests
    public function test_destroy_deletes_goal_successfully()
    {
        $goal = Goal::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->delete(route('goals.destroy', $goal));

        $response->assertRedirect(route('goals.index'));
        $response->assertSessionHas('success');
        
        $this->assertDatabaseMissing('goals', [
            'id' => $goal->id,
        ]);
    }

    public function test_destroy_prevents_deleting_other_users_goals()
    {
        $goal = Goal::factory()->create([
            'user_id' => $this->otherUser->id,
        ]);

        $response = $this->actingAs($this->user)->delete(route('goals.destroy', $goal));

        $response->assertStatus(403);
        
        $this->assertDatabaseHas('goals', [
            'id' => $goal->id,
        ]);
    }

    // Add contribution tests
    public function test_add_contribution_increases_current_amount()
    {
        $goal = Goal::factory()->create([
            'user_id' => $this->user->id,
            'goal_type' => 'vacation',
            'target_amount' => 10000,
            'current_amount' => 3000,
        ]);

        $response = $this->actingAs($this->user)->post(route('goals.contribute', $goal), [
            'amount' => 2000,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        
        $goal->refresh();
        $this->assertEquals(5000, $goal->current_amount);
    }

    public function test_add_contribution_detects_50_percent_milestone()
    {
        $goal = Goal::factory()->create([
            'user_id' => $this->user->id,
            'goal_type' => 'emergency_fund',
            'target_amount' => 10000,
            'current_amount' => 4000,
            'milestone_50_reached' => false,
        ]);

        $response = $this->actingAs($this->user)->post(route('goals.contribute', $goal), [
            'amount' => 2000, // Brings to 60%, triggers 50% milestone
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        
        $this->assertTrue($data['success']);
        $this->assertArrayHasKey('celebration', $data);
        $this->assertContains(50, $data['celebration']['milestones']);
        
        $goal->refresh();
        $this->assertTrue($goal->milestone_50_reached);
    }

    public function test_add_contribution_detects_100_percent_milestone()
    {
        $goal = Goal::factory()->create([
            'user_id' => $this->user->id,
            'goal_type' => 'debt_payoff',
            'target_amount' => 5000,
            'current_amount' => 4500,
            'milestone_50_reached' => true,
            'milestone_100_reached' => false,
        ]);

        $response = $this->actingAs($this->user)->post(route('goals.contribute', $goal), [
            'amount' => 500, // Completes goal
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        
        $this->assertTrue($data['success']);
        $this->assertArrayHasKey('celebration', $data);
        $this->assertContains(100, $data['celebration']['milestones']);
        
        $goal->refresh();
        $this->assertTrue($goal->milestone_100_reached);
    }

    public function test_add_contribution_validates_positive_amount()
    {
        $goal = Goal::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->post(route('goals.contribute', $goal), [
            'amount' => -100,
        ]);

        $response->assertStatus(422);
    }

    public function test_add_contribution_prevents_contributing_to_other_users_goals()
    {
        $goal = Goal::factory()->create([
            'user_id' => $this->otherUser->id,
        ]);

        $response = $this->actingAs($this->user)->post(route('goals.contribute', $goal), [
            'amount' => 100,
        ]);

        $response->assertStatus(403);
    }

    // AJAX endpoint tests
    public function test_get_summary_returns_json()
    {
        Goal::factory()->count(3)->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('goals.summary'));

        $response->assertStatus(200);
        $response->assertJsonStructure(['total_goals', 'active_goals', 'completed_goals']);
    }

    public function test_get_active_goals_returns_json()
    {
        Goal::factory()->count(2)->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('goals.active'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'goals' => [
                '*' => ['id', 'type', 'target_amount', 'current_amount', 'progress', 'remaining', 'on_track']
            ]
        ]);
    }

    public function test_get_active_goals_respects_order_parameter()
    {
        $goal1 = Goal::factory()->create([
            'user_id' => $this->user->id,
            'target_amount' => 10000,
            'current_amount' => 8000, // 80%
        ]);

        $goal2 = Goal::factory()->create([
            'user_id' => $this->user->id,
            'target_amount' => 5000,
            'current_amount' => 1000, // 20%
        ]);

        // Descending order (default)
        $response = $this->actingAs($this->user)->get(route('goals.active', ['order' => 'desc']));
        $data = $response->json();
        
        $this->assertEquals($goal1->id, $data['goals'][0]['id']);

        // Ascending order
        $response = $this->actingAs($this->user)->get(route('goals.active', ['order' => 'asc']));
        $data = $response->json();
        
        $this->assertEquals($goal2->id, $data['goals'][0]['id']);
    }

    public function test_get_celebrations_returns_json()
    {
        $response = $this->actingAs($this->user)->get(route('goals.celebrations'));

        $response->assertStatus(200);
        $response->assertJsonStructure(['success', 'celebrations']);
    }

    public function test_get_celebrations_respects_limit_parameter()
    {
        $response = $this->actingAs($this->user)->get(route('goals.celebrations', ['limit' => 3]));

        $response->assertStatus(200);
        $data = $response->json();
        
        $this->assertTrue($data['success']);
        $this->assertLessThanOrEqual(3, count($data['celebrations']));
    }

    public function test_get_recommendations_returns_json()
    {
        $response = $this->actingAs($this->user)->get(route('goals.recommendations'));

        $response->assertStatus(200);
        $response->assertJsonStructure(['success', 'recommendations']);
    }

    // Security tests
    public function test_all_goal_routes_require_authentication()
    {
        $goal = Goal::factory()->create(['user_id' => $this->user->id]);

        $routes = [
            ['method' => 'get', 'uri' => route('goals.index')],
            ['method' => 'get', 'uri' => route('goals.create')],
            ['method' => 'get', 'uri' => route('goals.show', $goal)],
            ['method' => 'get', 'uri' => route('goals.edit', $goal)],
            ['method' => 'get', 'uri' => route('goals.summary')],
            ['method' => 'get', 'uri' => route('goals.active')],
            ['method' => 'get', 'uri' => route('goals.celebrations')],
            ['method' => 'get', 'uri' => route('goals.recommendations')],
        ];

        foreach ($routes as $route) {
            $response = $this->{$route['method']}($route['uri']);
            $response->assertRedirect(route('login'));
        }
    }

    // Edge case tests
    public function test_goals_handle_zero_current_amount_gracefully()
    {
        $goal = Goal::factory()->create([
            'user_id' => $this->user->id,
            'target_amount' => 10000,
            'current_amount' => 0,
        ]);

        $response = $this->actingAs($this->user)->get(route('goals.show', $goal));

        $response->assertStatus(200);
        $this->assertEquals(0, $response->viewData('progress'));
        $this->assertEquals(10000, $response->viewData('remaining'));
    }

    public function test_goals_update_when_contribution_added()
    {
        $goal = Goal::factory()->create([
            'user_id' => $this->user->id,
            'target_amount' => 10000,
            'current_amount' => 5000,
        ]);

        // Add contribution
        $this->actingAs($this->user)->post(route('goals.contribute', $goal), [
            'amount' => 1000,
        ]);

        // Verify goal updated
        $response = $this->actingAs($this->user)->get(route('goals.show', $goal));
        $response->assertStatus(200);
        
        $goal->refresh();
        $this->assertEquals(6000, $goal->current_amount);
    }
}



