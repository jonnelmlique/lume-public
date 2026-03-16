<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function it_requires_authentication_to_view_preferences()
    {
        $response = $this->get(route('notifications.preferences'));

        $response->assertRedirect(route('login'));
    }

    /** @test */
    public function it_displays_notification_preferences_page()
    {
        // Due to Vite manifest requirement in testing, we verify controller logic directly
        $controller = new \App\Http\Controllers\NotificationController(
            new \App\Services\NotificationService()
        );
        
        $this->actingAs($this->user);
        $view = $controller->showPreferences();
        
        $this->assertInstanceOf(\Illuminate\View\View::class, $view);
        $this->assertEquals('notifications.preferences', $view->name());
        $this->assertArrayHasKey('preferences', $view->getData());
    }

    /** @test */
    public function it_shows_current_user_preferences()
    {
        $this->user->notification_preferences = [
            'weekly_analysis' => false,
            'goal_milestones' => true,
            'spending_alerts' => true,
            'investment_updates' => false,
        ];
        $this->user->save();

        // Verify controller logic directly
        $controller = new \App\Http\Controllers\NotificationController(
            new \App\Services\NotificationService()
        );
        
        $this->actingAs($this->user);
        $view = $controller->showPreferences();
        
        $preferences = $view->getData()['preferences'];
        $this->assertFalse($preferences['weekly_analysis']);
        $this->assertTrue($preferences['goal_milestones']);
        $this->assertTrue($preferences['spending_alerts']);
        $this->assertFalse($preferences['investment_updates']);
    }

    /** @test */
    public function it_requires_authentication_to_update_preferences()
    {
        $response = $this->post(route('notifications.preferences.update'), [
            'weekly_analysis' => '1',
        ]);

        $response->assertRedirect(route('login'));
    }

    /** @test */
    public function it_updates_notification_preferences()
    {
        $response = $this->actingAs($this->user)
            ->post(route('notifications.preferences.update'), [
                'weekly_analysis' => '1',
                'goal_milestones' => '1',
                'spending_alerts' => '1',
                'investment_updates' => '1',
            ]);

        $response->assertRedirect(route('notifications.preferences'));
        $response->assertSessionHas('success');

        $this->user->refresh();
        $this->assertTrue($this->user->notification_preferences['weekly_analysis']);
        $this->assertTrue($this->user->notification_preferences['goal_milestones']);
        $this->assertTrue($this->user->notification_preferences['spending_alerts']);
        $this->assertTrue($this->user->notification_preferences['investment_updates']);
    }

    /** @test */
    public function it_treats_unchecked_boxes_as_false()
    {
        $this->user->notification_preferences = [
            'weekly_analysis' => true,
            'goal_milestones' => true,
            'spending_alerts' => true,
            'investment_updates' => true,
        ];
        $this->user->save();

        $response = $this->actingAs($this->user)
            ->post(route('notifications.preferences.update'), [
                'weekly_analysis' => '1',
                // Other checkboxes not sent (unchecked)
            ]);

        $response->assertRedirect(route('notifications.preferences'));

        $this->user->refresh();
        $this->assertTrue($this->user->notification_preferences['weekly_analysis']);
        $this->assertFalse($this->user->notification_preferences['goal_milestones']);
        $this->assertFalse($this->user->notification_preferences['spending_alerts']);
        $this->assertFalse($this->user->notification_preferences['investment_updates']);
    }

    /** @test */
    public function it_handles_all_preferences_disabled()
    {
        $response = $this->actingAs($this->user)
            ->post(route('notifications.preferences.update'), [
                // No checkboxes checked
            ]);

        $response->assertRedirect(route('notifications.preferences'));

        $this->user->refresh();
        $this->assertFalse($this->user->notification_preferences['weekly_analysis']);
        $this->assertFalse($this->user->notification_preferences['goal_milestones']);
        $this->assertFalse($this->user->notification_preferences['spending_alerts']);
        $this->assertFalse($this->user->notification_preferences['investment_updates']);
    }

    /** @test */
    public function it_requires_authentication_to_get_weekly_analysis()
    {
        $response = $this->getJson(route('notifications.weekly-analysis'));

        $response->assertStatus(401);
    }

    /** @test */
    public function it_returns_weekly_analysis_for_authenticated_user()
    {
        $response = $this->actingAs($this->user)
            ->getJson(route('notifications.weekly-analysis'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'week_ending',
                'current_week',
                'previous_week',
                'changes',
                'insights'
            ]
        ]);
        $this->assertTrue($response->json('success'));
    }

    /** @test */
    public function it_requires_authentication_to_send_test_notification()
    {
        $response = $this->postJson(route('notifications.test'), [
            'type' => 'weekly_analysis'
        ]);

        $response->assertStatus(401);
    }

    /** @test */
    public function it_validates_notification_type_for_test()
    {
        $response = $this->actingAs($this->user)
            ->postJson(route('notifications.test'), [
                'type' => 'invalid_type'
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['type']);
    }

    /** @test */
    public function it_sends_test_weekly_analysis_notification()
    {
        $this->user->notification_preferences = ['weekly_analysis' => true];
        $this->user->save();

        $response = $this->actingAs($this->user)
            ->postJson(route('notifications.test'), [
                'type' => 'weekly_analysis'
            ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'notification' => [
                'user_id',
                'type',
                'title',
                'message',
                'data',
                'sent_at'
            ]
        ]);
        $this->assertTrue($response->json('success'));
    }

    /** @test */
    public function it_sends_test_goal_milestone_notification()
    {
        $this->user->notification_preferences = ['goal_milestones' => true];
        $this->user->save();

        $response = $this->actingAs($this->user)
            ->postJson(route('notifications.test'), [
                'type' => 'goal_milestone'
            ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'notification'
        ]);
        $this->assertTrue($response->json('success'));
        $this->assertEquals('goal_milestone', $response->json('notification.type'));
    }

    /** @test */
    public function it_returns_error_when_test_notification_is_disabled()
    {
        $this->user->notification_preferences = ['weekly_analysis' => false];
        $this->user->save();

        $response = $this->actingAs($this->user)
            ->postJson(route('notifications.test'), [
                'type' => 'weekly_analysis'
            ]);

        $response->assertStatus(422);
        $this->assertFalse($response->json('success'));
        $this->assertStringContainsString('disabled', $response->json('message'));
    }

    /** @test */
    public function it_persists_preferences_across_page_reloads()
    {
        // Set preferences
        $this->actingAs($this->user)
            ->post(route('notifications.preferences.update'), [
                'weekly_analysis' => '1',
                'spending_alerts' => '1',
            ]);

        // Verify controller logic directly
        $controller = new \App\Http\Controllers\NotificationController(
            new \App\Services\NotificationService()
        );
        
        $this->actingAs($this->user);
        $view = $controller->showPreferences();
        
        $preferences = $view->getData()['preferences'];
        $this->assertTrue($preferences['weekly_analysis']);
        $this->assertFalse($preferences['goal_milestones']);
        $this->assertTrue($preferences['spending_alerts']);
        $this->assertFalse($preferences['investment_updates']);
    }

    /** @test */
    public function it_only_updates_preferences_for_authenticated_user()
    {
        $otherUser = User::factory()->create([
            'notification_preferences' => [
                'weekly_analysis' => false,
                'goal_milestones' => false,
                'spending_alerts' => false,
                'investment_updates' => false,
            ]
        ]);

        $this->actingAs($this->user)
            ->post(route('notifications.preferences.update'), [
                'weekly_analysis' => '1',
                'goal_milestones' => '1',
                'spending_alerts' => '1',
                'investment_updates' => '1',
            ]);

        // Other user's preferences should remain unchanged
        $otherUser->refresh();
        $this->assertFalse($otherUser->notification_preferences['weekly_analysis']);
        $this->assertFalse($otherUser->notification_preferences['goal_milestones']);
    }
}
