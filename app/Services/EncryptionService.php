<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;

/**
 * Service for handling encryption and decryption of sensitive financial data
 * 
 * This service provides AES-256 encryption for all sensitive financial information
 * including transaction amounts, descriptions, and user financial data.
 * 
 * Requirements: 2.2 - Financial Data Encryption
 */
class EncryptionService
{
    private Encrypter $encrypter;

    public function __construct()
    {
        $this->encrypter = Crypt::getFacadeRoot();
    }

    /**
     * Encrypt sensitive financial data
     * 
     * @param mixed $data The data to encrypt
     * @return string The encrypted data
     */
    public function encrypt($data): string
    {
        if (is_null($data) || $data === '') {
            return '';
        }

        return $this->encrypter->encrypt($data);
    }

    /**
     * Decrypt sensitive financial data
     * 
     * @param string $encryptedData The encrypted data
     * @return mixed The decrypted data
     */
    public function decrypt(string $encryptedData)
    {
        if (empty($encryptedData)) {
            return null;
        }

        try {
            return $this->encrypter->decrypt($encryptedData);
        } catch (\Exception $e) {
            // Log the error but don't expose sensitive information
            \Log::error('Failed to decrypt financial data', [
                'error' => $e->getMessage(),
                'data_length' => strlen($encryptedData)
            ]);
            
            return null;
        }
    }

    /**
     * Check if data is encrypted
     * 
     * @param string $data The data to check
     * @return bool True if data appears to be encrypted
     */
    public function isEncrypted(string $data): bool
    {
        if (empty($data)) {
            return false;
        }

        try {
            $this->encrypter->decrypt($data);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}