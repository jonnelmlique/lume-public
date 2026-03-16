<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Authentication Integration Tests
 * 
 * Tests complete authentication flows using JWT authentication.
 * 
 * Requirements: 2.1, 2.3 - Authentication and Session Management
 */
class AuthenticationIntegrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test complete user registration and authentication flow.
     */
    public function test_complete_user_registration_and_authentication_flow(): void
    {
        // Step 1: Register a new user
        $userData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'liquid_balance' => 5000.00,
            'currency' => 'USD',
        ];

        $registerResponse = $this->postJson('/api/auth/register', $userData);
        
        $registerResponse->assertStatus(201)
                        ->assertJsonStructure([
                            'access_token',
                            'user' => ['id', 'name', 'email']
                        ]);

        $token = $registerResponse->json('access_token');
        $userId = $registerResponse->json('user.id');

        // Step 2: Use the token to access protected endpoint
        $meResponse = $this->getJson('/api/auth/me', [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $meResponse->assertStatus(200)
                  ->assertJson([
                      'user' => [
                          'id' => $userId,
                          'name' => 'John Doe',
                          'email' => 'john@example.com',
                      ]
                  ]);

        // Step 3: Logout
        $logoutResponse = $this->postJson('/api/auth/logout', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $logoutResponse->assertStatus(200);

        // Step 4: Login again with password
        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'john@example.com',
            'password' => 'password123',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonStructure([
                'access_token',
                'user',
            ]);

        // Step 5: Verify new token works
        $newToken = $loginResponse->json('access_token');
        $verifyResponse = $this->getJson('/api/auth/me', [
            'Authorization' => 'Bearer ' . $newToken,
        ]);

        $verifyResponse->assertStatus(200)
                      ->assertJson([
                          'user' => [
                              'id' => $userId,
                          ]
                      ]);
    }

    /**
     * Test session management and token refresh flow.
     */
    public function test_session_management_and_token_refresh_flow(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        // Step 1: Login
        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $loginResponse->assertStatus(200);
        $token = $loginResponse->json('access_token');

        // Step 2: Check session validity
        $sessionResponse = $this->getJson('/api/auth/check-session', [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $sessionResponse->assertStatus(200)
                       ->assertJsonStructure([
                           'valid',
                           'expires_at',
                           'time_remaining',
                       ])
                       ->assertJson(['valid' => true]);

        // Step 3: Refresh token
        $refreshResponse = $this->postJson('/api/auth/refresh', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $refreshResponse->assertStatus(200)
                       ->assertJsonStructure([
                           'access_token',
                           'token_type',
                           'expires_in',
                       ]);

        $newToken = $refreshResponse->json('access_token');

        // Step 4: Verify new token works
        $verifyResponse = $this->getJson('/api/auth/me', [
            'Authorization' => 'Bearer ' . $newToken,
        ]);

        $verifyResponse->assertStatus(200);

        // Step 5: Logout with new token
        $logoutResponse = $this->postJson('/api/auth/logout', [], [
            'Authorization' => 'Bearer ' . $newToken,
        ]);

        $logoutResponse->assertStatus(200);
    }

}