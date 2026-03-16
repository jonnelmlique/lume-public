<?php

namespace Tests\Property;

use App\Services\EncryptionService;
use Eris\Generator;

/**
 * Property-based tests for the EncryptionService
 * 
 * These tests verify that encryption/decryption operations maintain
 * correctness properties across all possible inputs.
 */
class EncryptionServiceTest extends PropertyTestCase
{
    private EncryptionService $encryptionService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->encryptionService = new EncryptionService();
    }

    /**
     * Property: Encryption/Decryption Round Trip
     * 
     * For any string input, encrypting and then decrypting should return the original value.
     * This verifies the fundamental correctness of the encryption service.
     * 
     * **Feature: lume-financial-tracker, Property Test: Encryption Round Trip**
     * **Validates: Requirements 2.2**
     */
    public function testEncryptionDecryptionRoundTrip(): void
    {
        $this->forAllWithIterations(
            Generator\string(),
            function (string $originalData) {
                // Encrypt the data
                $encrypted = $this->encryptionService->encrypt($originalData);
                
                // Verify it's actually encrypted (different from original)
                if (!empty($originalData)) {
                    $this->assertNotEquals($originalData, $encrypted);
                }
                
                // Decrypt and verify we get back the original
                $decrypted = $this->encryptionService->decrypt($encrypted);
                $this->assertEquals($originalData, $decrypted);
            }
        );
    }

    /**
     * Property: Empty String Handling
     * 
     * For empty strings, the encryption service should handle them gracefully
     * without throwing exceptions.
     * 
     * **Feature: lume-financial-tracker, Property Test: Empty String Encryption**
     * **Validates: Requirements 2.2**
     */
    public function testEmptyStringEncryption(): void
    {
        $encrypted = $this->encryptionService->encrypt('');
        $this->assertEquals('', $encrypted);
        
        $decrypted = $this->encryptionService->decrypt('');
        $this->assertNull($decrypted);
    }

    /**
     * Property: Null Value Handling
     * 
     * For null values, the encryption service should handle them gracefully
     * without throwing exceptions.
     * 
     * **Feature: lume-financial-tracker, Property Test: Null Value Encryption**
     * **Validates: Requirements 2.2**
     */
    public function testNullValueEncryption(): void
    {
        $encrypted = $this->encryptionService->encrypt(null);
        $this->assertEquals('', $encrypted);
    }
}