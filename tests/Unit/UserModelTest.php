<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Models\User;
use App\Services\EncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase as BaseTestCase;

class UserModelTest extends BaseTestCase
{
    use RefreshDatabase;

    protected EncryptionService $encryptionService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->encryptionService = app(EncryptionService::class);
    }

    /** @test */
    public function it_encrypts_liquid_balance_when_stored()
    {
        $user = User::factory()->create([
            'liquid_balance' => 1000.50
        ]);

        // The raw database value should be encrypted
        $rawValue = $user->getAttributes()['liquid_balance'];
        $this->assertNotEquals('1000.50', $rawValue);
        $this->assertTrue($this->encryptionService->isEncrypted($rawValue));
    }

    /** @test */
    public function it_decrypts_liquid_balance_when_accessed()
    {
        $user = User::factory()->create([
            'liquid_balance' => 1000.50
        ]);

        // The accessed value should be decrypted
        $this->assertEquals(1000.50, $user->liquid_balance);
    }

    /** @test */
    public function it_handles_null_liquid_balance()
    {
        $user = User::factory()->create([
            'liquid_balance' => null
        ]);

        $this->assertNull($user->liquid_balance);
        $this->assertNull($user->getAttributes()['liquid_balance']);
    }

    /** @test */
    public function it_handles_empty_string_liquid_balance()
    {
        $user = User::factory()->create();
        $user->liquid_balance = '';

        $this->assertNull($user->liquid_balance);
        $this->assertNull($user->getAttributes()['liquid_balance']);
    }

    /** @test */
    public function it_converts_string_numbers_to_float()
    {
        $user = User::factory()->create([
            'liquid_balance' => '2500.75'
        ]);

        $this->assertEquals(2500.75, $user->liquid_balance);
        $this->assertIsFloat($user->liquid_balance);
    }

    /** @test */
    public function it_maintains_decimal_precision()
    {
        $user = User::factory()->create([
            'liquid_balance' => 999.99
        ]);

        $this->assertEquals(999.99, $user->liquid_balance);
        
        // Test with more decimal places - should round to 2 places
        $user->liquid_balance = 123.456789;
        $user->save();
        $user->refresh();
        
        $this->assertEquals(123.46, $user->liquid_balance);
    }

    /** @test */
    public function it_has_correct_fillable_attributes()
    {
        $expectedFillable = [
            'name',
            'email',
            'password',
            'liquid_balance',
            'currency',
            'preferred_currency',
            'notification_preferences',
        ];

        $user = new User();
        $this->assertEquals($expectedFillable, $user->getFillable());
    }

    /** @test */
    public function it_has_correct_encrypted_attributes()
    {
        $user = new User();
        $reflection = new \ReflectionClass($user);
        $property = $reflection->getProperty('encrypted');
        $property->setAccessible(true);
        $encrypted = $property->getValue($user);
        
        $this->assertEquals(['liquid_balance'], $encrypted);
    }

    /** @test */
    public function it_casts_attributes_correctly()
    {
        $user = User::factory()->create([
            'notification_preferences' => ['email' => true, 'push' => false]
        ]);

        $this->assertIsArray($user->notification_preferences);
        $this->assertEquals(['email' => true, 'push' => false], $user->notification_preferences);
    }

    /** @test */
    public function it_implements_jwt_subject_correctly()
    {
        $user = User::factory()->create([
            'currency' => 'EUR',
        ]);

        $this->assertEquals($user->id, $user->getJWTIdentifier());
        
        $customClaims = $user->getJWTCustomClaims();
        $this->assertEquals('EUR', $customClaims['currency']);
    }
}
