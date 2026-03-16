<?php

namespace Tests\Unit;

use App\Http\Controllers\ExportController;
use App\Models\Transaction;
use App\Models\Goal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests for ExportController
 * 
 * Requirements: 8.1, 8.2
 */
class ExportControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function it_requires_authentication_to_export_transactions()
    {
        $response = $this->getJson('/api/export/transactions');

        $response->assertStatus(401);
    }

    /** @test */
    public function it_exports_transactions_as_authenticated_user()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 100,
            'category' => 'spending',
            'description' => 'Test transaction',
        ]);

        $response = $this->actingAs($this->user, 'api')
            ->getJson('/api/export/transactions');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $response->assertHeader('Content-Disposition');
        
        $content = $response->getContent();
        $this->assertStringContainsString('Date,Amount,Category,Description,Currency', $content);
        $this->assertStringContainsString('Test transaction', $content);
    }

    /** @test */
    public function it_exports_transactions_with_date_filters()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 100,
            'transaction_date' => '2024-01-01',
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 200,
            'transaction_date' => '2024-02-01',
        ]);

        $response = $this->actingAs($this->user, 'api')
            ->getJson('/api/export/transactions?date_from=2024-01-15&date_to=2024-02-15');

        $response->assertStatus(200);
        
        $content = $response->getContent();
        $this->assertStringNotContainsString('100.00', $content);
        $this->assertStringContainsString('200.00', $content);
    }

    /** @test */
    public function it_exports_transactions_with_category_filter()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 100,
            'category' => 'spending',
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 200,
            'category' => 'savings',
        ]);

        $response = $this->actingAs($this->user, 'api')
            ->getJson('/api/export/transactions?category=savings');

        $response->assertStatus(200);
        
        $content = $response->getContent();
        $this->assertStringNotContainsString('100.00', $content);
        $this->assertStringContainsString('200.00', $content);
    }

    /** @test */
    public function it_validates_date_filters()
    {
        $response = $this->actingAs($this->user, 'api')
            ->getJson('/api/export/transactions?date_from=invalid-date');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['date_from']);
    }

    /** @test */
    public function it_validates_date_to_is_after_date_from()
    {
        $response = $this->actingAs($this->user, 'api')
            ->getJson('/api/export/transactions?date_from=2024-02-01&date_to=2024-01-01');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['date_to']);
    }

    /** @test */
    public function it_validates_category_filter()
    {
        $response = $this->actingAs($this->user, 'api')
            ->getJson('/api/export/transactions?category=invalid');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['category']);
    }

    /** @test */
    public function it_requires_authentication_to_export_goals()
    {
        $response = $this->getJson('/api/export/goals');

        $response->assertStatus(401);
    }

    /** @test */
    public function it_exports_goals_as_authenticated_user()
    {
        Goal::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Emergency Fund',
            'target_amount' => 10000,
        ]);

        $response = $this->actingAs($this->user, 'api')
            ->getJson('/api/export/goals');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        
        $content = $response->getContent();
        $this->assertStringContainsString('Goal Name', $content);
        $this->assertStringContainsString('Emergency Fund', $content);
    }

    /** @test */
    public function it_requires_authentication_to_export_summary()
    {
        $response = $this->getJson('/api/export/summary');

        $response->assertStatus(401);
    }

    /** @test */
    public function it_exports_financial_summary_as_authenticated_user()
    {
        $response = $this->actingAs($this->user, 'api')
            ->getJson('/api/export/summary');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        
        $content = $response->getContent();
        $this->assertStringContainsString('Lume Financial Tracker - Summary Report', $content);
        $this->assertStringContainsString('Transaction Summary', $content);
        $this->assertStringContainsString('Goals Summary', $content);
    }

    /** @test */
    public function it_generates_correct_filename_for_transactions()
    {
        $response = $this->actingAs($this->user, 'api')
            ->getJson('/api/export/transactions');

        $response->assertStatus(200);
        
        $disposition = $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringContainsString('lume-transactions-', $disposition);
        $this->assertStringContainsString('.csv', $disposition);
    }

    /** @test */
    public function it_generates_correct_filename_for_goals()
    {
        $response = $this->actingAs($this->user, 'api')
            ->getJson('/api/export/goals');

        $response->assertStatus(200);
        
        $disposition = $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringContainsString('lume-goals-', $disposition);
        $this->assertStringContainsString('.csv', $disposition);
    }

    /** @test */
    public function it_generates_correct_filename_for_summary()
    {
        $response = $this->actingAs($this->user, 'api')
            ->getJson('/api/export/summary');

        $response->assertStatus(200);
        
        $disposition = $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringContainsString('lume-summary-', $disposition);
        $this->assertStringContainsString('.csv', $disposition);
    }

    /** @test */
    public function it_only_exports_current_users_data()
    {
        $otherUser = User::factory()->create();

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'description' => 'My transaction',
        ]);

        Transaction::factory()->create([
            'user_id' => $otherUser->id,
            'description' => 'Other transaction',
        ]);

        $response = $this->actingAs($this->user, 'api')
            ->getJson('/api/export/transactions');

        $content = $response->getContent();
        $this->assertStringContainsString('My transaction', $content);
        $this->assertStringNotContainsString('Other transaction', $content);
    }

    /** @test */
    public function it_handles_empty_transaction_export()
    {
        $response = $this->actingAs($this->user, 'api')
            ->getJson('/api/export/transactions');

        $response->assertStatus(200);
        
        $content = $response->getContent();
        // Should have header only
        $this->assertStringContainsString('Date,Amount,Category,Description,Currency', $content);
    }

    /** @test */
    public function it_handles_empty_goals_export()
    {
        $response = $this->actingAs($this->user, 'api')
            ->getJson('/api/export/goals');

        $response->assertStatus(200);
        
        $content = $response->getContent();
        // Should have header only
        $this->assertStringContainsString('Goal Name', $content);
        $this->assertStringContainsString('Target Amount', $content);
    }
}
