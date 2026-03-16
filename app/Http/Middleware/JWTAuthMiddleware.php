<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;

/**
 * JWT Authentication Middleware
 * 
 * This middleware handles JWT token validation for API endpoints
 * with proper session expiration handling.
 * 
 * Requirements: 2.1, 2.3 - Authentication and Session Management
 */
class JWTAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            // Attempt to authenticate the user via JWT token
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorizedResponse('User not found', 'USER_NOT_FOUND', 404);
            }

            // Additional session validation
            $payload = JWTAuth::parseToken()->getPayload();
            
            // Check if token is expired
            $expiresAt = $payload->get('exp');
            if (time() >= $expiresAt) {
                return $this->unauthorizedResponse('Session expired', 'SESSION_EXPIRED');
            }

            // Check if token was issued too long ago (additional security check)
            $issuedAt = $payload->get('iat');
            $maxSessionDuration = config('jwt.refresh_ttl', 20160) * 60; // Convert minutes to seconds
            
            if (time() - $issuedAt > $maxSessionDuration) {
                return $this->unauthorizedResponse('Session expired - please login again', 'SESSION_EXPIRED');
            }

            // Set the authenticated user in the request
            $request->setUserResolver(function () use ($user) {
                return $user;
            });

        } catch (TokenExpiredException $e) {
            return $this->unauthorizedResponse('Token has expired', 'TOKEN_EXPIRED');
        } catch (TokenInvalidException $e) {
            return $this->unauthorizedResponse('Token is invalid', 'TOKEN_INVALID');
        } catch (JWTException $e) {
            return $this->unauthorizedResponse('Token not provided or malformed', 'TOKEN_MISSING');
        }

        return $next($request);
    }

    /**
     * Return a standardized unauthorized response.
     *
     * @param string $message
     * @param string $code
     * @param int $status
     * @return Response
     */
    private function unauthorizedResponse(string $message, string $code, int $status = 401): Response
    {
        return response()->json([
            'error' => $message,
            'code' => $code,
            'timestamp' => now()->toISOString(),
        ], $status);
    }
}
