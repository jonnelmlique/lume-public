<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Services\EncryptionService;

class UserModelIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected EncryptionService $encryptionService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->encryptionService = app(EncryptionService::class);
    }

    /** @test */
    public function it_can_create_user_with_encrypted_liquid_balance()
    {
        $userData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'liquid_balance' => 5000.75,
            'currency' => 'USD',
            'notification_preferences' => ['email' => true, 'push' => false]
        ];

        $user = User::create($userData);

        $this->assertDatabaseHas('users', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'currency' => 'USD',
        ]);

        // Verify the liquid_balance is encrypted in the database
        $rawUser = \DB::table('users')->where('id', $user->id)->first();
        $this->assertNotEquals('5000.75', $rawUser->liquid_balance);
        $this->assertTrue($this->encryptionService->isEncrypted($rawUser->liquid_balance));

        // Verify the liquid_balance is decrypted when accessed through the model
        $this->assertEquals(5000.75, $user->liquid_balance);
    }

    /** @test */
    public function it_can_update_encrypted_liquid_balance()
    {
        $user = User::factory()->create(['liquid_balance' => 1000.00]);

        $user->update(['liquid_balance' => 2500.50]);

        // Verify the new value is encrypted in the database
        $rawUser = \DB::table('users')->where('id', $user->id)->first();
        $this->assertNotEquals('2500.50', $rawUser->liquid_balance);
        $this->assertTrue($this->encryptionService->isEncrypted($rawUser->liquid_balance));

        // Verify the new value is correctly decrypted
        $user->refresh();
        $this->assertEquals(2500.50, $user->liquid_balance);
    }

    /** @test */
    public function it_handles_mass_assignment_with_encrypted_fields()
    {
        $userData = [
            'name' => 'Jane Smith',
            'email' => 'jane@example.com',
            'password' => 'password123',
            'liquid_balance' => 7500.25,
            'currency' => 'EUR',
        ];

        $user = User::create($userData);

        $this->assertEquals('Jane Smith', $user->name);
        $this->assertEquals('jane@example.com', $user->email);
        $this->assertEquals(7500.25, $user->liquid_balance);
        $this->assertEquals('EUR', $user->currency);
    }

    /** @test */
    public function it_maintains_encryption_across_multiple_operations()
    {
        $user = User::factory()->create(['liquid_balance' => 1000.00]);
        
        // Update multiple times
        $user->liquid_balance = 2000.00;
        $user->save();
        
        $user->liquid_balance = 3000.00;
        $user->save();
        
        $user->liquid_balance = 4000.50;
        $user->save();

        // Verify final value is correct
        $user->refresh();
        $this->assertEquals(4000.50, $user->liquid_balance);

        // Verify it's still encrypted in the database
        $rawUser = \DB::table('users')->where('id', $user->id)->first();
        $this->assertTrue($this->encryptionService->isEncrypted($rawUser->liquid_balance));
    }

    /** @test */
    public function it_works_with_user_factory()
    {
        $user = User::factory()->create();

        $this->assertNotNull($user->name);
        $this->assertNotNull($user->email);
        $this->assertNotNull($user->liquid_balance);
        $this->assertNotNull($user->currency);
        $this->assertIsArray($user->notification_preferences);

        // Verify liquid_balance is encrypted in database
        $rawUser = \DB::table('users')->where('id', $user->id)->first();
        if ($rawUser->liquid_balance) {
            $this->assertTrue($this->encryptionService->isEncrypted($rawUser->liquid_balance));
        }
    }
}
