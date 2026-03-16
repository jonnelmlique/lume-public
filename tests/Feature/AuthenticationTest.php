<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * Authentication Feature Tests
 * 
 * Tests JWT authentication functionality.
 * 
 * Requirements: 2.1, 2.3 - Authentication and Session Management
 */
class AuthenticationTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    /**
     * Test user registration with JWT token generation.
     */
    public function test_user_can_register_and_receive_jwt_token(): void
    {
        $userData = [
            'name' => $this->faker->name,
            'email' => $this->faker->unique()->safeEmail,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'liquid_balance' => 1000.00,
            'currency' => 'USD',
        ];

        $response = $this->postJson('/api/auth/register', $userData);

        $response->assertStatus(201)
                ->assertJsonStructure([
                    'message',
                    'access_token',
                    'token_type',
                    'expires_in',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'currency',
                    ]
                ]);

        $this->assertDatabaseHas('users', [
            'email' => $userData['email'],
            'name' => $userData['name'],
        ]);
    }

    /**
     * Test user login with valid credentials.
     */
    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'access_token',
                    'token_type',
                    'expires_in',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'currency',
                    ]
                ]);
    }

    /**
     * Test user login fails with invalid credentials.
     */
    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
                ->assertJson([
                    'error' => 'Invalid credentials',
                    'code' => 'INVALID_CREDENTIALS'
                ]);
    }

    /**
     * Test JWT token refresh functionality.
     */
    public function test_user_can_refresh_jwt_token(): void
    {
        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);

        $response = $this->postJson('/api/auth/refresh', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'access_token',
                    'token_type',
                    'expires_in',
                ]);
    }

    /**
     * Test session validation endpoint.
     */
    public function test_session_validation_works_correctly(): void
    {
        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);

        $response = $this->getJson('/api/auth/check-session', [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'valid',
                    'expires_at',
                    'time_remaining',
                ]);
    }

    /**
     * Test user logout functionality.
     */
    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);

        $response = $this->postJson('/api/auth/logout', [], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response->assertStatus(200)
                ->assertJson([
                    'message' => 'Successfully logged out'
                ]);
    }

    /**
     * Test protected endpoint requires authentication.
     */
    public function test_protected_endpoint_requires_authentication(): void
    {
        $response = $this->getJson('/api/auth/me');

        $response->assertStatus(401);
    }

    /**
     * Test protected endpoint works with valid token.
     */
    public function test_protected_endpoint_works_with_valid_token(): void
    {
        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);

        $response = $this->getJson('/api/auth/me', [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'currency',
                        'liquid_balance',
                        'notification_preferences',
                    ]
                ]);
    }

    /**
     * Test session expiration handling.
     */
    public function test_expired_token_returns_proper_error(): void
    {
        // Test with an invalid/malformed token to simulate expiration
        $response = $this->getJson('/api/auth/me', [
            'Authorization' => 'Bearer invalid.token.here',
        ]);

        $response->assertStatus(401);
        
        // Laravel's default auth response structure
        $response->assertJson([
            'message' => 'Unauthenticated.'
        ]);
    }
}