<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Models\User;
use App\Services\EncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionModelTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private EncryptionService $encryptionService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->encryptionService = app(EncryptionService::class);
    }

    public function test_transaction_can_be_created_with_encrypted_data(): void
    {
        $transactionData = [
            'user_id' => $this->user->id,
            'amount' => 100.50,
            'category' => 'spending',
            'description' => 'Test transaction',
            'transaction_date' => now(),
            'currency' => 'USD',
        ];

        $transaction = Transaction::create($transactionData);

        $this->assertInstanceOf(Transaction::class, $transaction);
        $this->assertEquals($this->user->id, $transaction->user_id);
        $this->assertEquals(100.50, $transaction->amount);
        $this->assertEquals('spending', $transaction->category);
        $this->assertEquals('Test transaction', $transaction->description);
        $this->assertEquals('USD', $transaction->currency);
    }

    public function test_transaction_amount_is_encrypted_in_database(): void
    {
        $transaction = Transaction::create([
            'user_id' => $this->user->id,
            'amount' => 250.75,
            'category' => 'savings',
            'description' => 'Savings deposit',
            'transaction_date' => now(),
        ]);

        // Check that the raw database value is encrypted
        $rawAmount = $transaction->getAttributes()['amount_encrypted'];
        $this->assertNotEquals('250.75', $rawAmount);
        $this->assertTrue($this->encryptionService->isEncrypted($rawAmount));

        // Check that the accessor returns the decrypted value
        $this->assertEquals(250.75, $transaction->amount);
    }

    public function test_transaction_description_is_encrypted_in_database(): void
    {
        $description = 'Confidential transaction details';
        
        $transaction = Transaction::create([
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'category' => 'investment',
            'description' => $description,
            'transaction_date' => now(),
        ]);

        // Check that the raw database value is encrypted
        $rawDescription = $transaction->getAttributes()['description_encrypted'];
        $this->assertNotEquals($description, $rawDescription);
        $this->assertTrue($this->encryptionService->isEncrypted($rawDescription));

        // Check that the accessor returns the decrypted value
        $this->assertEquals($description, $transaction->description);
    }

    public function test_transaction_belongs_to_user(): void
    {
        $transaction = Transaction::factory()->forUser($this->user->id)->create();

        $this->assertInstanceOf(User::class, $transaction->user);
        $this->assertEquals($this->user->id, $transaction->user->id);
    }

    public function test_user_has_many_transactions(): void
    {
        $transactions = Transaction::factory()->count(3)->forUser($this->user->id)->create();

        $this->assertCount(3, $this->user->transactions);
        $this->assertInstanceOf(Transaction::class, $this->user->transactions->first());
    }

    public function test_transaction_categories_are_valid(): void
    {
        $validCategories = ['spending', 'savings', 'investment'];

        foreach ($validCategories as $category) {
            $this->assertTrue(Transaction::isValidCategory($category));
        }

        $this->assertFalse(Transaction::isValidCategory('invalid_category'));
    }

    public function test_transaction_scopes_work_correctly(): void
    {
        // Create transactions with different categories
        Transaction::factory()->spending()->forUser($this->user->id)->create();
        Transaction::factory()->savings()->forUser($this->user->id)->create();
        Transaction::factory()->investment()->forUser($this->user->id)->create();

        // Test category scope
        $spendingTransactions = Transaction::byCategory('spending')->get();
        $this->assertCount(1, $spendingTransactions);
        $this->assertEquals('spending', $spendingTransactions->first()->category);

        // Test user scope
        $userTransactions = Transaction::forUser($this->user->id)->get();
        $this->assertCount(3, $userTransactions);
    }

    public function test_transaction_handles_null_values(): void
    {
        $transaction = Transaction::create([
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'category' => 'spending',
            'description' => null, // Test null description
            'transaction_date' => now(),
        ]);

        $this->assertNull($transaction->description);
        $this->assertNull($transaction->getAttributes()['description_encrypted']);
    }

    public function test_transaction_amount_formatting(): void
    {
        $transaction = Transaction::create([
            'user_id' => $this->user->id,
            'amount' => 100, // Integer input
            'category' => 'spending',
            'transaction_date' => now(),
        ]);

        // Should be formatted as decimal
        $this->assertEquals(100.00, $transaction->amount);
    }
}
