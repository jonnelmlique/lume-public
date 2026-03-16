<?php

namespace Tests\Unit;

use App\Http\Controllers\DashboardController;
use App\Models\Transaction;
use App\Models\User;
use App\Services\DashboardService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_index_displays_dashboard_view()
    {
        $response = $this->actingAs($this->user)->get(route('dashboard.pulse'));

        $response->assertStatus(200);
        $response->assertViewIs('dashboard.pulse');
    }

    public function test_index_passes_glow_metric_to_view()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 1000,
            'transaction_date' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard.pulse'));

        $response->assertViewHas('glowMetric');
        $glowMetric = $response->viewData('glowMetric');
        
        $this->assertArrayHasKey('net_flow', $glowMetric);
        $this->assertArrayHasKey('status', $glowMetric);
        $this->assertArrayHasKey('spending', $glowMetric);
        $this->assertArrayHasKey('savings', $glowMetric);
        $this->assertArrayHasKey('investment', $glowMetric);
    }

    public function test_index_passes_summary_to_view()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 500,
            'transaction_date' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard.pulse'));

        $response->assertViewHas('summary');
        $summary = $response->viewData('summary');
        
        $this->assertArrayHasKey('saved', $summary);
        $this->assertArrayHasKey('spent', $summary);
        $this->assertArrayHasKey('invested', $summary);
    }

    public function test_index_passes_recent_activity_to_view()
    {
        Transaction::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 100,
            'transaction_date' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard.pulse'));

        $response->assertViewHas('recentActivity');
        $recentActivity = $response->viewData('recentActivity');
        
        $this->assertCount(3, $recentActivity);
    }

    public function test_index_requires_authentication()
    {
        $response = $this->get(route('dashboard.pulse'));

        $response->assertRedirect(route('login'));
    }

    public function test_get_glow_metric_returns_json()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 1000,
            'transaction_date' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard.glow-metric'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'net_flow',
            'status',
            'spending',
            'savings',
            'investment',
            'month',
        ]);
    }

    public function test_get_glow_metric_calculates_correctly()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 800,
            'transaction_date' => Carbon::now(),
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 300,
            'transaction_date' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard.glow-metric'));

        $response->assertJson([
            'net_flow' => 500,
            'status' => 'positive',
            'spending' => 300,
            'savings' => 800,
            'investment' => 0,
        ]);
    }

    public function test_get_quick_summary_returns_json()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 600,
            'transaction_date' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard.quick-summary'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'saved',
            'spent',
            'invested',
        ]);
    }

    public function test_get_quick_summary_calculates_correctly()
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
            'amount' => 400,
            'transaction_date' => Carbon::now(),
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 300,
            'transaction_date' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard.quick-summary'));

        $response->assertJson([
            'saved' => 1200,
            'spent' => 400,
            'invested' => 300,
        ]);
    }

    public function test_get_recent_activity_returns_json()
    {
        Transaction::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 100,
            'transaction_date' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard.recent-activity'));

        $response->assertStatus(200);
        $response->assertJsonCount(3);
    }

    public function test_get_recent_activity_respects_limit_parameter()
    {
        Transaction::factory()->count(10)->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 100,
            'transaction_date' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard.recent-activity', ['limit' => 3]));

        $response->assertStatus(200);
        $response->assertJsonCount(3);
    }

    public function test_get_recent_activity_includes_formatted_data()
    {
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 1234.56,
            'description' => 'Test Transaction',
            'transaction_date' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard.recent-activity'));

        $response->assertJsonFragment([
            'id' => $transaction->id,
            'category' => 'savings',
            'amount' => 1234.56,
            'description' => 'Test Transaction',
            'formatted_amount' => '$1,234.56',
        ]);
    }

    public function test_get_historical_net_flow_returns_json()
    {
        for ($i = 0; $i < 6; $i++) {
            Transaction::factory()->create([
                'user_id' => $this->user->id,
                'category' => 'savings',
                'amount' => 500,
                'transaction_date' => Carbon::now()->subMonths($i),
            ]);
        }

        $response = $this->actingAs($this->user)->get(route('dashboard.historical-net-flow'));

        $response->assertStatus(200);
        $response->assertJsonCount(6);
    }

    public function test_get_historical_net_flow_respects_months_parameter()
    {
        for ($i = 0; $i < 12; $i++) {
            Transaction::factory()->create([
                'user_id' => $this->user->id,
                'category' => 'savings',
                'amount' => 500,
                'transaction_date' => Carbon::now()->subMonths($i),
            ]);
        }

        $response = $this->actingAs($this->user)->get(route('dashboard.historical-net-flow', ['months' => 3]));

        $response->assertStatus(200);
        $response->assertJsonCount(3);
    }

    public function test_get_historical_net_flow_includes_required_fields()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 500,
            'transaction_date' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard.historical-net-flow', ['months' => 1]));

        $response->assertJsonStructure([
            '*' => [
                'month',
                'net_flow',
                'status',
            ]
        ]);
    }

    public function test_dashboard_only_shows_users_own_data()
    {
        $otherUser = User::factory()->create();

        // Create transaction for other user
        Transaction::factory()->create([
            'user_id' => $otherUser->id,
            'category' => 'savings',
            'amount' => 5000,
            'transaction_date' => Carbon::now(),
        ]);

        // Create transaction for current user
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 100,
            'transaction_date' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard.glow-metric'));

        $response->assertJson([
            'savings' => 100,
        ]);

        $response->assertJsonMissing([
            'savings' => 5000,
        ]);
    }

    public function test_all_dashboard_endpoints_require_authentication()
    {
        $routes = [
            'dashboard.pulse',
            'dashboard.glow-metric',
            'dashboard.quick-summary',
            'dashboard.recent-activity',
            'dashboard.historical-net-flow',
        ];

        foreach ($routes as $route) {
            $response = $this->get(route($route));
            $response->assertRedirect(route('login'));
        }
    }

    public function test_dashboard_handles_empty_data_gracefully()
    {
        // No transactions created
        $response = $this->actingAs($this->user)->get(route('dashboard.pulse'));

        $response->assertStatus(200);
        $response->assertViewHas('glowMetric');
        $response->assertViewHas('summary');
        $response->assertViewHas('recentActivity');

        $summary = $response->viewData('summary');
        $this->assertEquals(0, $summary['saved']);
        $this->assertEquals(0, $summary['spent']);
        $this->assertEquals(0, $summary['invested']);
    }
}
