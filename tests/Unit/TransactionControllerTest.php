<?php

namespace Tests\Unit;

use App\Http\Controllers\TransactionController;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_index_displays_transactions_list()
    {
        Transaction::factory()->count(3)->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('transactions.index'));

        $response->assertStatus(200);
        $response->assertViewIs('transactions.ledger');
        $response->assertViewHas('transactions');
        $response->assertViewHas('stats');
    }

    public function test_index_filters_by_category()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
            'amount' => 100,
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
            'amount' => 200,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('transactions.index', ['category' => 'spending']));

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        
        $this->assertCount(1, $transactions);
        $this->assertEquals('spending', $transactions->first()->category);
    }

    public function test_index_searches_transactions()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'description' => 'Grocery shopping',
            'amount' => 50,
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'description' => 'Gas station',
            'amount' => 30,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('transactions.index', ['search' => 'grocery']));

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        
        $this->assertCount(1, $transactions);
        $this->assertStringContainsString('Grocery', $transactions->first()->description);
    }

    public function test_index_sorts_transactions_by_date()
    {
        $old = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'transaction_date' => Carbon::now()->subDays(5),
            'amount' => 100,
        ]);

        $new = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'transaction_date' => Carbon::now(),
            'amount' => 200,
        ]);

        // Test newest first (default)
        $response = $this->actingAs($this->user)
            ->get(route('transactions.index', ['sort' => 'desc']));

        $transactions = $response->viewData('transactions');
        $this->assertEquals($new->id, $transactions->first()->id);

        // Test oldest first
        $response = $this->actingAs($this->user)
            ->get(route('transactions.index', ['sort' => 'asc']));

        $transactions = $response->viewData('transactions');
        $this->assertEquals($old->id, $transactions->first()->id);
    }

    public function test_index_shows_transaction_statistics()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
        ]);

        Transaction::factory()->count(2)->create([
            'user_id' => $this->user->id,
            'category' => 'savings',
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'investment',
        ]);

        $response = $this->actingAs($this->user)->get(route('transactions.index'));

        $stats = $response->viewData('stats');
        $this->assertEquals(4, $stats['total']);
        $this->assertEquals(1, $stats['spending']);
        $this->assertEquals(2, $stats['savings']);
        $this->assertEquals(1, $stats['investment']);
    }

    public function test_index_only_shows_users_own_transactions()
    {
        $otherUser = User::factory()->create();

        Transaction::factory()->create([
            'user_id' => $otherUser->id,
            'description' => 'Other user transaction',
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'description' => 'My transaction',
        ]);

        $response = $this->actingAs($this->user)->get(route('transactions.index'));

        $transactions = $response->viewData('transactions');
        $this->assertCount(1, $transactions);
        $this->assertEquals('My transaction', $transactions->first()->description);
    }

    public function test_index_requires_authentication()
    {
        $response = $this->get(route('transactions.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_create_displays_transaction_form()
    {
        $response = $this->actingAs($this->user)->get(route('transactions.create'));

        $response->assertStatus(200);
        $response->assertViewIs('transactions.create');
    }

    public function test_store_creates_transaction_successfully()
    {
        $transactionData = [
            'amount' => 150.50,
            'category' => 'spending',
            'description' => 'Test transaction',
            'transaction_date' => Carbon::now()->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->user)
            ->post(route('transactions.store'), $transactionData);

        $response->assertRedirect(route('transactions.index'));
        $response->assertSessionHas('success', 'Transaction added successfully!');

        // Verify transaction was created (amount is encrypted, so we check by user and category)
        $transaction = Transaction::where('user_id', $this->user->id)
            ->where('category', 'spending')
            ->first();
        
        $this->assertNotNull($transaction);
        $this->assertEquals(150.50, $transaction->amount);
    }

    public function test_store_validates_required_fields()
    {
        $response = $this->actingAs($this->user)
            ->post(route('transactions.store'), []);

        $response->assertSessionHasErrors(['amount', 'category']);
    }

    public function test_store_validates_positive_amount()
    {
        $response = $this->actingAs($this->user)
            ->post(route('transactions.store'), [
                'amount' => -50,
                'category' => 'spending',
            ]);

        $response->assertSessionHasErrors('amount');
    }

    public function test_store_validates_zero_amount()
    {
        $response = $this->actingAs($this->user)
            ->post(route('transactions.store'), [
                'amount' => 0,
                'category' => 'spending',
            ]);

        $response->assertSessionHasErrors('amount');
    }

    public function test_store_validates_category_values()
    {
        $response = $this->actingAs($this->user)
            ->post(route('transactions.store'), [
                'amount' => 100,
                'category' => 'invalid_category',
            ]);

        $response->assertSessionHasErrors('category');
    }

    public function test_store_validates_future_date()
    {
        $response = $this->actingAs($this->user)
            ->post(route('transactions.store'), [
                'amount' => 100,
                'category' => 'spending',
                'transaction_date' => Carbon::now()->addDays(1)->format('Y-m-d'),
            ]);

        $response->assertSessionHasErrors('transaction_date');
    }

    public function test_store_uses_current_date_when_not_provided()
    {
        $response = $this->actingAs($this->user)
            ->post(route('transactions.store'), [
                'amount' => 100,
                'category' => 'spending',
                'description' => 'Test',
            ]);

        $transaction = Transaction::where('user_id', $this->user->id)->first();
        $this->assertNotNull($transaction);
        $this->assertTrue($transaction->transaction_date->isToday());
    }

    public function test_edit_displays_transaction_edit_form()
    {
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('transactions.edit', $transaction->id));

        $response->assertStatus(200);
        $response->assertViewIs('transactions.edit');
        $response->assertViewHas('transaction');
    }

    public function test_edit_prevents_editing_other_users_transactions()
    {
        $otherUser = User::factory()->create();
        $transaction = Transaction::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('transactions.edit', $transaction->id));

        $response->assertStatus(404);
    }

    public function test_update_modifies_transaction_successfully()
    {
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 100,
            'category' => 'spending',
        ]);

        $updateData = [
            'amount' => 200,
            'category' => 'savings',
            'description' => 'Updated description',
            'transaction_date' => Carbon::now()->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->user)
            ->put(route('transactions.update', $transaction->id), $updateData);

        $response->assertRedirect(route('transactions.index'));
        $response->assertSessionHas('success', 'Transaction updated successfully!');

        $transaction->refresh();
        $this->assertEquals(200, $transaction->amount);
        $this->assertEquals('savings', $transaction->category);
        $this->assertEquals('Updated description', $transaction->description);
    }

    public function test_update_validates_input()
    {
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('transactions.update', $transaction->id), [
                'amount' => -50,
                'category' => 'invalid',
            ]);

        $response->assertSessionHasErrors(['amount', 'category']);
    }

    public function test_update_prevents_modifying_other_users_transactions()
    {
        $otherUser = User::factory()->create();
        $transaction = Transaction::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('transactions.update', $transaction->id), [
                'amount' => 200,
                'category' => 'savings',
            ]);

        $response->assertStatus(404);
    }

    public function test_destroy_deletes_transaction_successfully()
    {
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('transactions.destroy', $transaction->id));

        $response->assertRedirect(route('transactions.index'));
        $response->assertSessionHas('success', 'Transaction deleted successfully!');

        $this->assertDatabaseMissing('transactions', [
            'id' => $transaction->id,
        ]);
    }

    public function test_destroy_prevents_deleting_other_users_transactions()
    {
        $otherUser = User::factory()->create();
        $transaction = Transaction::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('transactions.destroy', $transaction->id));

        $response->assertStatus(404);

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
        ]);
    }

    public function test_get_statistics_returns_json()
    {
        Transaction::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'category' => 'spending',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('transactions.statistics'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'total_transactions',
            'total_spent',
            'total_saved',
            'total_invested',
        ]);
    }

    public function test_quick_add_creates_transaction_via_ajax()
    {
        $transactionData = [
            'amount' => 75.25,
            'category' => 'investment',
            'description' => 'Quick add test',
        ];

        $response = $this->actingAs($this->user)
            ->postJson(route('transactions.quick-add'), $transactionData);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => 'Transaction added successfully!',
        ]);

        // Verify transaction was created (check via model due to encryption)
        $transaction = Transaction::where('user_id', $this->user->id)
            ->where('category', 'investment')
            ->first();
        
        $this->assertNotNull($transaction);
        $this->assertEquals(75.25, $transaction->amount);
    }

    public function test_quick_add_validates_input()
    {
        $response = $this->actingAs($this->user)
            ->postJson(route('transactions.quick-add'), [
                'amount' => -50,
            ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
    }

    public function test_quick_add_returns_transaction_data()
    {
        $response = $this->actingAs($this->user)
            ->postJson(route('transactions.quick-add'), [
                'amount' => 100,
                'category' => 'savings',
                'description' => 'Test transaction',
            ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'message',
            'transaction' => [
                'id',
                'amount',
                'category',
                'description',
                'date',
            ],
        ]);
    }

    public function test_transactions_display_with_pagination()
    {
        Transaction::factory()->count(25)->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('transactions.index'));

        $response->assertStatus(200);
        $transactions = $response->viewData('transactions');
        
        $this->assertEquals(20, $transactions->count());
        $this->assertEquals(25, $transactions->total());
    }

    public function test_all_transaction_routes_require_authentication()
    {
        $transaction = Transaction::factory()->create();

        $routes = [
            ['get', route('transactions.index')],
            ['get', route('transactions.create')],
            ['post', route('transactions.store')],
            ['get', route('transactions.edit', $transaction->id)],
            ['put', route('transactions.update', $transaction->id)],
            ['delete', route('transactions.destroy', $transaction->id)],
            ['get', route('transactions.statistics')],
        ];

        foreach ($routes as [$method, $route]) {
            $response = $this->$method($route);
            $response->assertRedirect(route('login'));
        }
    }
}
