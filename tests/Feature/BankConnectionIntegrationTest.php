<?php

namespace Tests\Feature;

use App\Models\BankConnection;
use App\Models\User;
use App\Services\EncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BankConnectionIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private EncryptionService $encryptionService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->encryptionService = app(EncryptionService::class);
    }

    public function test_bank_connection_creation_with_user_relationship(): void
    {
        $user = User::factory()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ]);

        $bankConnection = BankConnection::create([
            'user_id' => $user->id,
            'bank_name' => 'Chase Bank',
            'account_id' => '1234-5678-9012-3456',
            'connection_status' => 'active',
        ]);

        // Test the relationship works both ways
        $this->assertEquals($user->id, $bankConnection->user->id);
        $this->assertTrue($user->bankConnections->contains($bankConnection));
        
        // Test encryption is working
        $this->assertEquals('1234-5678-9012-3456', $bankConnection->account_id);
        $this->assertNotEquals('1234-5678-9012-3456', $bankConnection->getAttributes()['account_id_encrypted']);
    }

    public function test_multiple_bank_connections_per_user(): void
    {
        $user = User::factory()->create();

        $connection1 = BankConnection::create([
            'user_id' => $user->id,
            'bank_name' => 'Chase Bank',
            'account_id' => '1111-2222-3333-4444',
            'connection_status' => 'active',
        ]);

        $connection2 = BankConnection::create([
            'user_id' => $user->id,
            'bank_name' => 'Bank of America',
            'account_id' => '5555-6666-7777-8888',
            'connection_status' => 'inactive',
        ]);

        $this->assertCount(2, $user->fresh()->bankConnections);
        
        $activeConnections = $user->bankConnections()->active()->get();
        $this->assertCount(1, $activeConnections);
        $this->assertEquals('Chase Bank', $activeConnections->first()->bank_name);
    }

    public function test_bank_connection_status_workflow(): void
    {
        $user = User::factory()->create();
        
        $connection = BankConnection::create([
            'user_id' => $user->id,
            'bank_name' => 'Test Bank',
            'account_id' => '9999-8888-7777-6666',
            'connection_status' => 'active',
            'last_sync' => null,
        ]);

        // Test initial state
        $this->assertTrue($connection->isActive());
        $this->assertFalse($connection->hasError());
        $this->assertNull($connection->last_sync);

        // Test sync update
        $connection->updateLastSync();
        $this->assertNotNull($connection->fresh()->last_sync);

        // Test status changes
        $connection->markAsError();
        $this->assertTrue($connection->fresh()->hasError());
        $this->assertFalse($connection->fresh()->isActive());

        $connection->markAsActive();
        $this->assertTrue($connection->fresh()->isActive());
        $this->assertFalse($connection->fresh()->hasError());
    }

    public function test_bank_connection_scopes_work_correctly(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // Create connections for user1
        BankConnection::factory()->active()->create(['user_id' => $user1->id, 'bank_name' => 'Bank A']);
        BankConnection::factory()->inactive()->create(['user_id' => $user1->id, 'bank_name' => 'Bank B']);
        BankConnection::factory()->error()->create(['user_id' => $user1->id, 'bank_name' => 'Bank C']);

        // Create connections for user2
        BankConnection::factory()->active()->create(['user_id' => $user2->id, 'bank_name' => 'Bank D']);

        // Test forUser scope
        $user1Connections = BankConnection::forUser($user1->id)->get();
        $user2Connections = BankConnection::forUser($user2->id)->get();
        
        $this->assertCount(3, $user1Connections);
        $this->assertCount(1, $user2Connections);

        // Test byStatus scope
        $activeConnections = BankConnection::byStatus('active')->get();
        $inactiveConnections = BankConnection::byStatus('inactive')->get();
        $errorConnections = BankConnection::byStatus('error')->get();

        $this->assertCount(2, $activeConnections); // 1 from user1, 1 from user2
        $this->assertCount(1, $inactiveConnections);
        $this->assertCount(1, $errorConnections);

        // Test active scope
        $activeOnly = BankConnection::active()->get();
        $this->assertCount(2, $activeOnly);
    }

    public function test_bank_connection_factory_states(): void
    {
        $user = User::factory()->create();

        $activeConnection = BankConnection::factory()->active()->create(['user_id' => $user->id]);
        $inactiveConnection = BankConnection::factory()->inactive()->create(['user_id' => $user->id]);
        $errorConnection = BankConnection::factory()->error()->create(['user_id' => $user->id]);

        $this->assertEquals('active', $activeConnection->connection_status);
        $this->assertEquals('inactive', $inactiveConnection->connection_status);
        $this->assertEquals('error', $errorConnection->connection_status);

        // Active connections should have recent sync
        $this->assertNotNull($activeConnection->last_sync);
        
        // Error connections may or may not have sync data
        // Inactive connections are less likely to have recent sync
    }

    public function test_bank_connection_encryption_consistency(): void
    {
        $user = User::factory()->create();
        $originalAccountId = '1234-ABCD-5678-EFGH';

        $connection = BankConnection::create([
            'user_id' => $user->id,
            'bank_name' => 'Encryption Test Bank',
            'account_id' => $originalAccountId,
            'connection_status' => 'active',
        ]);

        // Save and reload to test persistence
        $connection->save();
        $reloadedConnection = BankConnection::find($connection->id);

        $this->assertEquals($originalAccountId, $reloadedConnection->account_id);
        $this->assertTrue($this->encryptionService->isEncrypted($reloadedConnection->getAttributes()['account_id_encrypted']));
        
        // Test that different instances decrypt to the same value
        $anotherInstance = BankConnection::where('id', $connection->id)->first();
        $this->assertEquals($originalAccountId, $anotherInstance->account_id);
    }
}
