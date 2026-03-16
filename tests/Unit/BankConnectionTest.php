<?php

namespace Tests\Unit;

use App\Models\BankConnection;
use App\Models\User;
use App\Services\EncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BankConnectionTest extends TestCase
{
    use RefreshDatabase;

    private EncryptionService $encryptionService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->encryptionService = app(EncryptionService::class);
    }

    public function test_bank_connection_can_be_created_with_encrypted_account_id(): void
    {
        $user = User::factory()->create();
        $accountId = '1234-5678-9012-3456';

        $bankConnection = BankConnection::create([
            'user_id' => $user->id,
            'bank_name' => 'Test Bank',
            'account_id' => $accountId,
            'connection_status' => 'active',
        ]);

        $this->assertInstanceOf(BankConnection::class, $bankConnection);
        $this->assertEquals($user->id, $bankConnection->user_id);
        $this->assertEquals('Test Bank', $bankConnection->bank_name);
        $this->assertEquals($accountId, $bankConnection->account_id);
        $this->assertEquals('active', $bankConnection->connection_status);

        // Verify account_id is encrypted in database
        $this->assertNotEquals($accountId, $bankConnection->getAttributes()['account_id_encrypted']);
        $this->assertTrue($this->encryptionService->isEncrypted($bankConnection->getAttributes()['account_id_encrypted']));
    }

    public function test_bank_connection_belongs_to_user(): void
    {
        $user = User::factory()->create();
        $bankConnection = BankConnection::factory()->create(['user_id' => $user->id]);

        $this->assertInstanceOf(User::class, $bankConnection->user);
        $this->assertEquals($user->id, $bankConnection->user->id);
    }

    public function test_user_has_many_bank_connections(): void
    {
        $user = User::factory()->create();
        $bankConnections = BankConnection::factory()->count(3)->create(['user_id' => $user->id]);

        $this->assertCount(3, $user->bankConnections);
        $this->assertInstanceOf(BankConnection::class, $user->bankConnections->first());
    }

    public function test_valid_connection_statuses(): void
    {
        $validStatuses = ['active', 'inactive', 'error'];

        foreach ($validStatuses as $status) {
            $this->assertTrue(BankConnection::isValidStatus($status));
        }

        $this->assertFalse(BankConnection::isValidStatus('invalid'));
    }

    public function test_scope_active_returns_only_active_connections(): void
    {
        $user = User::factory()->create();
        BankConnection::factory()->active()->create(['user_id' => $user->id]);
        BankConnection::factory()->inactive()->create(['user_id' => $user->id]);
        BankConnection::factory()->error()->create(['user_id' => $user->id]);

        $activeConnections = BankConnection::active()->get();

        $this->assertCount(1, $activeConnections);
        $this->assertEquals('active', $activeConnections->first()->connection_status);
    }

    public function test_scope_for_user_returns_user_connections(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        
        BankConnection::factory()->count(2)->create(['user_id' => $user1->id]);
        BankConnection::factory()->create(['user_id' => $user2->id]);

        $user1Connections = BankConnection::forUser($user1->id)->get();
        $user2Connections = BankConnection::forUser($user2->id)->get();

        $this->assertCount(2, $user1Connections);
        $this->assertCount(1, $user2Connections);
    }

    public function test_scope_by_status_returns_connections_with_status(): void
    {
        $user = User::factory()->create();
        BankConnection::factory()->active()->count(2)->create(['user_id' => $user->id]);
        BankConnection::factory()->error()->create(['user_id' => $user->id]);

        $activeConnections = BankConnection::byStatus('active')->get();
        $errorConnections = BankConnection::byStatus('error')->get();

        $this->assertCount(2, $activeConnections);
        $this->assertCount(1, $errorConnections);
    }

    public function test_connection_status_helper_methods(): void
    {
        $activeConnection = BankConnection::factory()->active()->create();
        $inactiveConnection = BankConnection::factory()->inactive()->create();
        $errorConnection = BankConnection::factory()->error()->create();

        $this->assertTrue($activeConnection->isActive());
        $this->assertFalse($activeConnection->hasError());

        $this->assertFalse($inactiveConnection->isActive());
        $this->assertFalse($inactiveConnection->hasError());

        $this->assertFalse($errorConnection->isActive());
        $this->assertTrue($errorConnection->hasError());
    }

    public function test_connection_status_update_methods(): void
    {
        $connection = BankConnection::factory()->inactive()->create();

        $this->assertTrue($connection->markAsActive());
        $this->assertEquals('active', $connection->fresh()->connection_status);

        $this->assertTrue($connection->markAsInactive());
        $this->assertEquals('inactive', $connection->fresh()->connection_status);

        $this->assertTrue($connection->markAsError());
        $this->assertEquals('error', $connection->fresh()->connection_status);
    }

    public function test_update_last_sync_updates_timestamp(): void
    {
        $connection = BankConnection::factory()->create(['last_sync' => null]);

        $this->assertNull($connection->last_sync);

        $this->assertTrue($connection->updateLastSync());
        $this->assertNotNull($connection->fresh()->last_sync);
    }

    public function test_account_id_encryption_handles_null_values(): void
    {
        $user = User::factory()->create();

        $bankConnection = BankConnection::create([
            'user_id' => $user->id,
            'bank_name' => 'Test Bank',
            'account_id' => null,
            'connection_status' => 'active',
        ]);

        $this->assertNull($bankConnection->account_id);
        $this->assertNull($bankConnection->getAttributes()['account_id_encrypted']);
    }

    public function test_account_id_encryption_handles_empty_strings(): void
    {
        $user = User::factory()->create();

        $bankConnection = BankConnection::create([
            'user_id' => $user->id,
            'bank_name' => 'Test Bank',
            'account_id' => '',
            'connection_status' => 'active',
        ]);

        $this->assertNull($bankConnection->account_id);
        $this->assertNull($bankConnection->getAttributes()['account_id_encrypted']);
    }
}
