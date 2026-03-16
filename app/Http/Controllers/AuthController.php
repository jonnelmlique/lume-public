<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use App\Models\User;

/**
 * Authentication Controller
 * 
 * Handles JWT authentication for the Lume Financial Tracker.
 * Provides secure login, logout, and token refresh endpoints.
 * 
 * Requirements: 2.1, 2.3 - Authentication and Session Management
 */
class AuthController extends Controller
{
    /**
     * Create a new AuthController instance.
     */
    public function __construct()
    {
        // In Laravel 11, middleware is applied via routes, not in controller constructor
    }

    /**
     * Get a JWT via given credentials.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $validator->errors()
            ], 422);
        }

        $credentials = $request->only('email', 'password');

        try {
            if (!$token = JWTAuth::attempt($credentials)) {
                return response()->json([
                    'error' => 'Invalid credentials',
                    'code' => 'INVALID_CREDENTIALS'
                ], 401);
            }
        } catch (JWTException $e) {
            return response()->json([
                'error' => 'Could not create token',
                'code' => 'TOKEN_CREATION_FAILED'
            ], 500);
        }

        $user = Auth::user();
        
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'currency' => $user->currency,
            ]
        ]);
    }

    /**
     * Register a new user.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6|confirmed',
            'liquid_balance' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|size:3',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $validator->errors()
            ], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'liquid_balance' => $request->liquid_balance ?? 0.00,
            'currency' => $request->currency ?? 'USD',
            'notification_preferences' => [],
        ]);

        try {
            $token = JWTAuth::fromUser($user);
        } catch (JWTException $e) {
            return response()->json([
                'error' => 'Could not create token',
                'code' => 'TOKEN_CREATION_FAILED'
            ], 500);
        }

        return response()->json([
            'message' => 'User successfully registered',
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'currency' => $user->currency,
            ]
        ], 201);
    }

    /**
     * Get the authenticated User.
     *
     * @return JsonResponse
     */
    public function me(): JsonResponse
    {
        $user = Auth::user();
        
        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'currency' => $user->currency,
                'liquid_balance' => $user->liquid_balance,
                'notification_preferences' => $user->notification_preferences,
            ]
        ]);
    }

    /**
     * Log the user out (Invalidate the token).
     *
     * @return JsonResponse
     */
    public function logout(): JsonResponse
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
            
            return response()->json([
                'message' => 'Successfully logged out'
            ]);
        } catch (JWTException $e) {
            return response()->json([
                'error' => 'Failed to logout, please try again',
                'code' => 'LOGOUT_FAILED'
            ], 500);
        }
    }

    /**
     * Refresh a token.
     *
     * @return JsonResponse
     */
    public function refresh(): JsonResponse
    {
        try {
            $token = JWTAuth::refresh(JWTAuth::getToken());
            
            return response()->json([
                'access_token' => $token,
                'token_type' => 'bearer',
                'expires_in' => config('jwt.ttl') * 60,
            ]);
        } catch (JWTException $e) {
            return response()->json([
                'error' => 'Could not refresh token',
                'code' => 'TOKEN_REFRESH_FAILED'
            ], 401);
        }
    }

    /**
     * Check if the current session is valid.
     *
     * @return JsonResponse
     */
    public function checkSession(): JsonResponse
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return response()->json([
                    'valid' => false,
                    'error' => 'User not found',
                    'code' => 'USER_NOT_FOUND'
                ], 404);
            }

            // Check token expiration
            $payload = JWTAuth::parseToken()->getPayload();
            $expiresAt = $payload->get('exp');
            $currentTime = time();
            
            if ($currentTime >= $expiresAt) {
                return response()->json([
                    'valid' => false,
                    'error' => 'Session expired',
                    'code' => 'SESSION_EXPIRED'
                ], 401);
            }

            return response()->json([
                'valid' => true,
                'expires_at' => $expiresAt,
                'time_remaining' => $expiresAt - $currentTime,
            ]);
            
        } catch (JWTException $e) {
            return response()->json([
                'valid' => false,
                'error' => 'Invalid token',
                'code' => 'INVALID_TOKEN'
            ], 401);
        }
    }

}