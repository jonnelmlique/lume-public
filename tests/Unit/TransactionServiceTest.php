<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\TransactionService;
use App\Services\EncryptionService;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

class TransactionServiceTest extends TestCase
{
    use RefreshDatabase;

    private TransactionService $transactionService;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->transactionService = new TransactionService(new EncryptionService());
        $this->user = User::factory()->create([
            'liquid_balance' => 1000.00,
            'currency' => 'USD'
        ]);
    }

    /** @test */
    public function it_validates_transaction_data_correctly()
    {
        // Valid transaction data
        $validData = [
            'user_id' => $this->user->id,
            'amount' => 100.50,
            'category' => 'spending',
            'description' => 'Test transaction',
            'transaction_date' => now()->toDateString(),
            'currency' => 'USD'
        ];

        $result = $this->transactionService->validateTransaction($validData);
        
        $this->assertTrue($result['valid']);
        $this->assertEmpty($result['errors']);
    }

    /** @test */
    public function it_rejects_invalid_transaction_data()
    {
        // Invalid transaction data - negative amount
        $invalidData = [
            'user_id' => $this->user->id,
            'amount' => -50.00,
            'category' => 'invalid_category',
            'description' => str_repeat('a', 600), // Too long
        ];

        $result = $this->transactionService->validateTransaction($invalidData);
        
        $this->assertFalse($result['valid']);
        $this->assertNotEmpty($result['errors']);
        $this->assertArrayHasKey('amount', $result['errors']);
        $this->assertArrayHasKey('category', $result['errors']);
        $this->assertArrayHasKey('description', $result['errors']);
    }

    /** @test */
    public function it_creates_transaction_successfully()
    {
        $data = [
            'user_id' => $this->user->id,
            'amount' => 75.25,
            'category' => 'savings',
            'description' => 'Monthly savings',
            'currency' => 'USD'
        ];

        $transaction = $this->transactionService->createTransaction($data);

        $this->assertInstanceOf(Transaction::class, $transaction);
        $this->assertEquals($this->user->id, $transaction->user_id);
        $this->assertEquals(75.25, $transaction->amount);
        $this->assertEquals('savings', $transaction->category);
        $this->assertEquals('Monthly savings', $transaction->description);
    }

    /** @test */
    public function it_throws_exception_for_invalid_transaction_creation()
    {
        $this->expectException(\InvalidArgumentException::class);

        $invalidData = [
            'user_id' => $this->user->id,
            'amount' => -100,
            'category' => 'invalid'
        ];

        $this->transactionService->createTransaction($invalidData);
    }

    /** @test */
    public function it_calculates_monthly_net_flow_correctly()
    {
        // Create test transactions for current month
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 500.00,
            'category' => 'spending',
            'transaction_date' => now()
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 300.00,
            'category' => 'savings',
            'transaction_date' => now()
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 200.00,
            'category' => 'investment',
            'transaction_date' => now()
        ]);

        $netFlow = $this->transactionService->calculateNetFlow($this->user->id, 'month');

        $this->assertEquals(500.00, $netFlow['total_spent']);
        $this->assertEquals(300.00, $netFlow['total_saved']);
        $this->assertEquals(200.00, $netFlow['total_invested']);
        $this->assertEquals(0.00, $netFlow['net_flow']); // 300 + 200 - 500 = 0
    }

    /** @test */
    public function it_gets_recent_transactions()
    {
        // Create 7 transactions
        for ($i = 0; $i < 7; $i++) {
            Transaction::factory()->create([
                'user_id' => $this->user->id,
                'transaction_date' => now()->subDays($i)
            ]);
        }

        $recentTransactions = $this->transactionService->getRecentTransactions($this->user->id, 5);

        $this->assertCount(5, $recentTransactions);
        
        // Should be ordered by date descending (newest first)
        $dates = $recentTransactions->pluck('transaction_date')->toArray();
        $sortedDates = collect($dates)->sort()->reverse()->values()->toArray();
        $this->assertEquals($sortedDates, $dates);
    }

    /** @test */
    public function it_filters_transactions_by_category()
    {
        // Create transactions with different categories
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending'
        ]);
        
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'savings'
        ]);
        
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category' => 'spending'
        ]);

        $spendingTransactions = $this->transactionService->filterTransactionsByCategory(
            $this->user->id, 
            'spending'
        );

        $this->assertCount(2, $spendingTransactions);
        $spendingTransactions->each(function ($transaction) {
            $this->assertEquals('spending', $transaction->category);
        });
    }

    /** @test */
    public function it_throws_exception_for_invalid_category_filter()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        $this->transactionService->filterTransactionsByCategory(
            $this->user->id, 
            'invalid_category'
        );
    }

    /** @test */
    public function it_searches_transactions_by_description()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'description' => 'Grocery shopping'
        ]);
        
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'description' => 'Gas station'
        ]);
        
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'description' => 'Monthly rent'
        ]);

        $results = $this->transactionService->searchTransactions($this->user->id, 'grocery');

        $this->assertCount(1, $results);
        $this->assertStringContainsStringIgnoringCase('grocery', $results->first()->description);
    }

    /** @test */
    public function it_searches_transactions_by_amount()
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 123.45
        ]);
        
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 67.89
        ]);

        $results = $this->transactionService->searchTransactions($this->user->id, '123');

        $this->assertCount(1, $results);
        $this->assertEquals(123.45, $results->first()->amount);
    }

    /** @test */
    public function it_gets_monthly_summary()
    {
        $month = now()->month;
        $year = now()->year;

        // Create transactions for current month
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'category' => 'spending',
            'transaction_date' => Carbon::create($year, $month, 15)
        ]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 200.00,
            'category' => 'savings',
            'transaction_date' => Carbon::create($year, $month, 20)
        ]);

        $summary = $this->transactionService->getMonthlySummary($this->user->id, $month, $year);

        $this->assertEquals(100.00, $summary['total_spent']);
        $this->assertEquals(200.00, $summary['total_saved']);
        $this->assertEquals(0.00, $summary['total_invested']);
        $this->assertEquals(100.00, $summary['net_flow']); // 200 - 100 = 100
    }

    /** @test */
    public function it_updates_liquid_balance_for_spending()
    {
        $initialBalance = $this->user->liquid_balance;
        
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 50.00,
            'category' => 'spending'
        ]);

        $this->transactionService->updateLiquidBalance($transaction);

        $this->user->refresh();
        $this->assertEquals($initialBalance - 50.00, $this->user->liquid_balance);
    }

    /** @test */
    public function it_updates_liquid_balance_for_investment()
    {
        $initialBalance = $this->user->liquid_balance;
        
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'category' => 'investment'
        ]);

        $this->transactionService->updateLiquidBalance($transaction);

        $this->user->refresh();
        $this->assertEquals($initialBalance - 100.00, $this->user->liquid_balance);
    }

    /** @test */
    public function it_does_not_change_liquid_balance_for_savings()
    {
        $initialBalance = $this->user->liquid_balance;
        
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 75.00,
            'category' => 'savings'
        ]);

        $this->transactionService->updateLiquidBalance($transaction);

        $this->user->refresh();
        $this->assertEquals($initialBalance, $this->user->liquid_balance);
    }

    /** @test */
    public function it_prevents_negative_liquid_balance()
    {
        // Set user balance to a small amount
        $this->user->liquid_balance = 10.00;
        $this->user->save();
        
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'amount' => 50.00,
            'category' => 'spending'
        ]);

        $this->transactionService->updateLiquidBalance($transaction);

        $this->user->refresh();
        $this->assertEquals(0.00, $this->user->liquid_balance);
    }

    /** @test */
    public function it_gets_transaction_statistics()
    {
        // Create various transactions
        Transaction::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'category' => 'spending'
        ]);
        
        Transaction::factory()->count(2)->create([
            'user_id' => $this->user->id,
            'category' => 'savings'
        ]);

        $stats = $this->transactionService->getTransactionStatistics($this->user->id);

        $this->assertArrayHasKey('net_flow', $stats);
        $this->assertArrayHasKey('recent_transactions', $stats);
        $this->assertArrayHasKey('transaction_count', $stats);
        $this->assertArrayHasKey('categories_used', $stats);
        
        $this->assertEquals(5, $stats['transaction_count']);
        $this->assertContains('spending', $stats['categories_used']);
        $this->assertContains('savings', $stats['categories_used']);
    }
}