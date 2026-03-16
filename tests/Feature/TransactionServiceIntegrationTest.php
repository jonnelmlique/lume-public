<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Services\TransactionService;
use App\Services\EncryptionService;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TransactionServiceIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_transaction_service_integration()
    {
        // Create a user
        $user = User::factory()->create([
            'liquid_balance' => 1000.00
        ]);

        // Create service instance
        $service = new TransactionService(new EncryptionService());

        // Test transaction creation
        $transactionData = [
            'user_id' => $user->id,
            'amount' => 150.75,
            'category' => 'spending',
            'description' => 'Integration test transaction',
            'currency' => 'USD'
        ];

        $transaction = $service->createTransaction($transactionData);

        $this->assertInstanceOf(Transaction::class, $transaction);
        $this->assertEquals(150.75, $transaction->amount);
        $this->assertEquals('spending', $transaction->category);

        // Test net flow calculation
        $netFlow = $service->calculateNetFlow($user->id);
        
        $this->assertEquals(150.75, $netFlow['total_spent']);
        $this->assertEquals(0.00, $netFlow['total_saved']);
        $this->assertEquals(0.00, $netFlow['total_invested']);
        $this->assertEquals(-150.75, $netFlow['net_flow']);

        // Test liquid balance update
        $service->updateLiquidBalance($transaction);
        $user->refresh();
        
        $this->assertEquals(849.25, $user->liquid_balance); // 1000 - 150.75

        $this->assertTrue(true); // Integration test passed
    }
}