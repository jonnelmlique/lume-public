<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_transaction_creation_with_all_categories(): void
    {
        $categories = ['spending', 'savings', 'investment'];
        
        foreach ($categories as $category) {
            $transaction = Transaction::create([
                'user_id' => $this->user->id,
                'amount' => 100.00,
                'category' => $category,
                'description' => "Test {$category} transaction",
                'transaction_date' => now(),
                'currency' => 'USD',
            ]);

            $this->assertDatabaseHas('transactions', [
                'id' => $transaction->id,
                'user_id' => $this->user->id,
                'category' => $category,
                'currency' => 'USD',
            ]);

            // Verify encrypted fields are not stored as plain text
            $this->assertDatabaseMissing('transactions', [
                'amount_encrypted' => '100.00',
                'description_encrypted' => "Test {$category} transaction",
            ]);
        }
    }

    public function test_transaction_relationships_work_correctly(): void
    {
        $transaction = Transaction::factory()->forUser($this->user->id)->create();

        // Test that transaction belongs to user
        $this->assertEquals($this->user->id, $transaction->user->id);
        $this->assertEquals($this->user->name, $transaction->user->name);

        // Test that user has transactions
        $this->assertTrue($this->user->transactions->contains($transaction));
    }

    public function test_transaction_encryption_roundtrip(): void
    {
        $originalAmount = 1234.56;
        $originalDescription = 'Sensitive financial information';

        $transaction = Transaction::create([
            'user_id' => $this->user->id,
            'amount' => $originalAmount,
            'category' => 'spending',
            'description' => $originalDescription,
            'transaction_date' => now(),
        ]);

        // Refresh from database to ensure we're getting stored values
        $transaction->refresh();

        $this->assertEquals($originalAmount, $transaction->amount);
        $this->assertEquals($originalDescription, $transaction->description);
    }

    public function test_transaction_query_scopes(): void
    {
        // Create test data
        $spendingTransaction = Transaction::factory()
            ->spending()
            ->forUser($this->user->id)
            ->create(['transaction_date' => now()->subDays(1)]);

        $savingsTransaction = Transaction::factory()
            ->savings()
            ->forUser($this->user->id)
            ->create(['transaction_date' => now()]);

        $investmentTransaction = Transaction::factory()
            ->investment()
            ->forUser($this->user->id)
            ->create(['transaction_date' => now()->addDays(1)]);

        // Test category filtering
        $spendingTransactions = Transaction::byCategory('spending')->get();
        $this->assertCount(1, $spendingTransactions);
        $this->assertEquals($spendingTransaction->id, $spendingTransactions->first()->id);

        // Test user filtering
        $userTransactions = Transaction::forUser($this->user->id)->get();
        $this->assertCount(3, $userTransactions);

        // Test date ordering (newest first)
        $orderedTransactions = Transaction::forUser($this->user->id)->orderByDate()->get();
        $this->assertEquals($investmentTransaction->id, $orderedTransactions->first()->id);
        $this->assertEquals($spendingTransaction->id, $orderedTransactions->last()->id);

        // Test date ordering (oldest first)
        $orderedTransactions = Transaction::forUser($this->user->id)->orderByDate('asc')->get();
        $this->assertEquals($spendingTransaction->id, $orderedTransactions->first()->id);
        $this->assertEquals($investmentTransaction->id, $orderedTransactions->last()->id);
    }

    public function test_transaction_date_range_scope(): void
    {
        $startDate = now()->subDays(10);
        $endDate = now()->subDays(5);

        // Create transactions inside and outside the date range
        $insideRange = Transaction::factory()
            ->forUser($this->user->id)
            ->create(['transaction_date' => now()->subDays(7)]);

        $outsideRange = Transaction::factory()
            ->forUser($this->user->id)
            ->create(['transaction_date' => now()->subDays(2)]);

        $transactionsInRange = Transaction::dateRange($startDate, $endDate)->get();

        $this->assertCount(1, $transactionsInRange);
        $this->assertEquals($insideRange->id, $transactionsInRange->first()->id);
    }

    public function test_transaction_factory_states(): void
    {
        $spendingTransaction = Transaction::factory()->spending()->create();
        $savingsTransaction = Transaction::factory()->savings()->create();
        $investmentTransaction = Transaction::factory()->investment()->create();

        $this->assertEquals('spending', $spendingTransaction->category);
        $this->assertEquals('savings', $savingsTransaction->category);
        $this->assertEquals('investment', $investmentTransaction->category);
    }

    public function test_transaction_with_custom_amount(): void
    {
        $customAmount = 999.99;
        $transaction = Transaction::factory()->withAmount($customAmount)->create();

        $this->assertEquals($customAmount, $transaction->amount);
    }
}
