<?php

namespace Tests\Unit;

use App\Http\Controllers\ProjectionController;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ProjectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ProjectionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected ProjectionController $controller;
    protected ProjectionService $projectionService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create([
            'liquid_balance' => 5000.00
        ]);
        
        $this->projectionService = app(ProjectionService::class);
        $this->controller = new ProjectionController($this->projectionService);
        
        Auth::login($this->user);
    }

    public function test_index_displays_projection_view()
    {
        // Create some investment transactions
        Transaction::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 1000.00
        ]);

        $response = $this->actingAs($this->user)->get(route('projections.index'));

        $response->assertStatus(200);
        $response->assertViewIs('projections.growth');
        $response->assertViewHas(['projections', 'portfolioBreakdown', 'yearlyGrowth', 'years', 'interestRate', 'currentInvestments']);
    }

    public function test_index_uses_default_parameters()
    {
        $response = $this->actingAs($this->user)->get(route('projections.index'));

        $response->assertStatus(200);
        $response->assertViewHas('years', [5, 10, 20]);
        $response->assertViewHas('interestRate', 7.0);
    }

    public function test_index_accepts_custom_parameters()
    {
        $response = $this->actingAs($this->user)->get(route('projections.index', [
            'interest_rate' => 10.0,
            'monthly_contribution' => 500
        ]));

        $response->assertStatus(200);
        $response->assertViewHas('interestRate', 10.0);
    }

    public function test_index_calculates_projections_for_user()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 5000.00
        ]);

        $response = $this->actingAs($this->user)->get(route('projections.index'));

        $response->assertStatus(200);
        $projections = $response->viewData('projections');
        
        $this->assertIsArray($projections);
        $this->assertArrayHasKey('principal', $projections);
        $this->assertArrayHasKey('projections', $projections);
    }

    public function test_index_includes_portfolio_breakdown()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 2000.00,
            'description' => 'Stock purchase'
        ]);

        $response = $this->actingAs($this->user)->get(route('projections.index'));

        $response->assertStatus(200);
        $response->assertViewHas('portfolioBreakdown');
        
        $breakdown = $response->viewData('portfolioBreakdown');
        $this->assertArrayHasKey('investments', $breakdown);
        $this->assertArrayHasKey('total_investments', $breakdown);
    }

    public function test_index_only_shows_users_own_projections()
    {
        $otherUser = User::factory()->create();
        
        Transaction::factory()->create([
            'user_id' => $otherUser->id,
            'category' => 'investment',
            'amount' => 10000.00
        ]);

        $response = $this->actingAs($this->user)->get(route('projections.index'));

        $response->assertStatus(200);
        $projections = $response->viewData('projections');
        
        // User's principal should be 0 (no investments)
        $this->assertEquals(0, $projections['principal']);
    }

    public function test_index_requires_authentication()
    {
        Auth::logout();
        
        $response = $this->get(route('projections.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_get_projections_returns_json()
    {
        $response = $this->actingAs($this->user)->get(route('projections.get-projections'));

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $response->assertJsonStructure([
            'success',
            'projections' => [
                'principal',
                'monthly_contribution',
                'projections'
            ]
        ]);
    }

    public function test_get_projections_accepts_custom_parameters()
    {
        $response = $this->actingAs($this->user)->get(route('projections.get-projections', [
            'years' => [10, 20],
            'interest_rate' => 8.5,
            'monthly_contribution' => 1000
        ]));

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
    }

    public function test_get_projections_validates_input()
    {
        $response = $this->actingAs($this->user)->get(route('projections.get-projections', [
            'interest_rate' => 150, // Invalid: > 100
        ]));

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
        $response->assertJsonValidationErrors('interest_rate');
    }

    public function test_get_projections_validates_negative_values()
    {
        $response = $this->actingAs($this->user)->get(route('projections.get-projections', [
            'monthly_contribution' => -500
        ]));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('monthly_contribution');
    }

    public function test_get_portfolio_breakdown_returns_json()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 3000.00
        ]);

        $response = $this->actingAs($this->user)->get(route('projections.portfolio-breakdown'));

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $response->assertJsonStructure([
            'success',
            'portfolio' => [
                'investments',
                'total_investments'
            ]
        ]);
    }

    public function test_get_portfolio_breakdown_calculates_correctly()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 5000.00,
            'description' => 'Stock purchase'
        ]);

        $response = $this->actingAs($this->user)->get(route('projections.portfolio-breakdown'));

        $response->assertStatus(200);
        $data = $response->json();
        
        $this->assertTrue($data['success']);
        $this->assertEquals(5000.00, $data['portfolio']['total_investments']);
    }

    public function test_get_yearly_growth_returns_json()
    {
        $response = $this->actingAs($this->user)->get(route('projections.yearly-growth', [
            'principal' => 10000,
            'monthly_contribution' => 500,
            'interest_rate' => 7,
            'years' => 10
        ]));

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $response->assertJsonStructure([
            'success',
            'growth'
        ]);
    }

    public function test_get_yearly_growth_validates_required_fields()
    {
        $response = $this->actingAs($this->user)->get(route('projections.yearly-growth'));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['principal', 'interest_rate', 'years']);
    }

    public function test_get_yearly_growth_validates_positive_values()
    {
        $response = $this->actingAs($this->user)->get(route('projections.yearly-growth', [
            'principal' => -1000,
            'interest_rate' => 7,
            'years' => 10
        ]));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('principal');
    }

    public function test_get_yearly_growth_calculates_correctly()
    {
        $response = $this->actingAs($this->user)->get(route('projections.yearly-growth', [
            'principal' => 1000,
            'monthly_contribution' => 100,
            'interest_rate' => 7,
            'years' => 5
        ]));

        $response->assertStatus(200);
        $data = $response->json();
        
        $this->assertTrue($data['success']);
        $this->assertCount(6, $data['growth']); // 0-5 years = 6 items
        
        // Verify structure of growth data
        $firstYear = $data['growth'][1]; // Skip year 0, check year 1
        $this->assertArrayHasKey('year', $firstYear);
        $this->assertArrayHasKey('total_value', $firstYear);
        $this->assertArrayHasKey('principal', $firstYear);
        $this->assertArrayHasKey('contributions', $firstYear);
        $this->assertArrayHasKey('interest_earned', $firstYear);
    }

    public function test_get_chart_data_returns_formatted_data()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 2000.00
        ]);

        $response = $this->actingAs($this->user)->get(route('projections.chart-data'));

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $response->assertJsonStructure([
            'success',
            'chartData' => [
                'labels',
                'datasets'
            ],
            'milestones' => [
                '5_year',
                '10_year',
                '20_year'
            ]
        ]);
    }

    public function test_get_chart_data_includes_milestone_projections()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 5000.00
        ]);

        $response = $this->actingAs($this->user)->get(route('projections.chart-data'));

        $response->assertStatus(200);
        $data = $response->json();
        
        $this->assertTrue($data['success']);
        $this->assertArrayHasKey('5_year', $data['milestones']);
        $this->assertArrayHasKey('10_year', $data['milestones']);
        $this->assertArrayHasKey('20_year', $data['milestones']);
    }

    public function test_calculate_roi_returns_json()
    {
        $response = $this->actingAs($this->user)->post(route('projections.calculate-roi'), [
            'initial_investment' => 1000,
            'final_value' => 1500
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $response->assertJsonStructure([
            'success',
            'roi',
            'formatted'
        ]);
    }

    public function test_calculate_roi_validates_required_fields()
    {
        $response = $this->actingAs($this->user)->post(route('projections.calculate-roi'));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['initial_investment', 'final_value']);
    }

    public function test_calculate_roi_validates_positive_values()
    {
        $response = $this->actingAs($this->user)->post(route('projections.calculate-roi'), [
            'initial_investment' => -1000,
            'final_value' => 1500
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('initial_investment');
    }

    public function test_calculate_roi_computes_correctly()
    {
        $response = $this->actingAs($this->user)->post(route('projections.calculate-roi'), [
            'initial_investment' => 1000,
            'final_value' => 1500
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        
        $this->assertTrue($data['success']);
        $this->assertEquals(50.0, $data['roi']); // (1500 - 1000) / 1000 * 100 = 50%
        $this->assertEquals('50.00%', $data['formatted']);
    }

    public function test_all_projection_routes_require_authentication()
    {
        Auth::logout();

        $routes = [
            ['get', route('projections.index')],
            ['get', route('projections.get-projections')],
            ['get', route('projections.portfolio-breakdown')],
            ['get', route('projections.yearly-growth', ['principal' => 1000, 'interest_rate' => 7, 'years' => 10])],
            ['get', route('projections.chart-data')],
            ['post', route('projections.calculate-roi'), ['initial_investment' => 1000, 'final_value' => 1500]],
        ];

        foreach ($routes as $route) {
            $method = $route[0];
            $url = $route[1];
            $data = $route[2] ?? [];

            $response = $this->$method($url, $data);
            $response->assertRedirect(route('login'));
        }
    }

    public function test_projections_handle_zero_investments_gracefully()
    {
        // User has no investments
        $response = $this->actingAs($this->user)->get(route('projections.index'));

        $response->assertStatus(200);
        $projections = $response->viewData('projections');
        
        $this->assertEquals(0, $projections['principal']);
        $this->assertIsArray($projections['projections']);
    }

    public function test_projections_update_with_new_transactions()
    {
        // Initial state - no investments
        $response1 = $this->actingAs($this->user)->get(route('projections.portfolio-breakdown'));
        $data1 = $response1->json();
        
        $this->assertEquals(0, $data1['portfolio']['total_investments']);

        // Add an investment
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
            'amount' => 5000.00
        ]);

        // Check projections updated
        $response2 = $this->actingAs($this->user)->get(route('projections.portfolio-breakdown'));
        $data2 = $response2->json();
        
        $this->assertEquals(5000.00, $data2['portfolio']['total_investments']);
    }

    public function test_yearly_growth_handles_zero_interest_rate()
    {
        $response = $this->actingAs($this->user)->get(route('projections.yearly-growth', [
            'principal' => 1000,
            'monthly_contribution' => 0,
            'interest_rate' => 0,
            'years' => 5
        ]));

        $response->assertStatus(200);
        $data = $response->json();
        
        // With 0% interest and no contributions, value should remain at principal
        $firstYear = $data['growth'][0];
        $this->assertEquals(1000.00, $firstYear['total_value']);
    }
}
