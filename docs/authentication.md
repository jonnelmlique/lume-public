# JWT Authentication with Biometric Support

This document describes the JWT authentication system implemented for the Lume Financial Tracker, including biometric authentication support.

## Overview

The authentication system provides secure access to the application using JWT (JSON Web Tokens) with optional biometric authentication support. The system implements session management with proper expiration handling and supports multiple authentication methods.

## Features

- **JWT Token Authentication**: Secure token-based authentication
- **Biometric Authentication**: Support for fingerprint, Face ID, and voice authentication
- **Session Management**: Proper token expiration and refresh handling
- **Security Middleware**: Comprehensive request validation and error handling
- **Multi-factor Support**: Combination of password and biometric authentication

## API Endpoints

### Public Endpoints (No Authentication Required)

#### POST /api/auth/register
Register a new user account.

**Request Body:**
```json
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "liquid_balance": 5000.00,
    "currency": "USD"
}
```

**Response:**
```json
{
    "message": "User successfully registered",
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "bearer",
    "expires_in": 3600,
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "currency": "USD",
        "biometric_enabled": false
    }
}
```

#### POST /api/auth/login
Authenticate user with email and password.

**Request Body:**
```json
{
    "email": "john@example.com",
    "password": "password123"
}
```

**Response:**
```json
{
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "bearer",
    "expires_in": 3600,
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "currency": "USD",
        "biometric_enabled": false
    }
}
```

#### POST /api/auth/biometric-login
Authenticate user with biometric data.

**Request Body:**
```json
{
    "user_id": 1,
    "biometric_data": "base64_encoded_biometric_data",
    "biometric_type": "fingerprint"
}
```

**Response:**
```json
{
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "bearer",
    "expires_in": 3600,
    "biometric_type": "fingerprint",
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "currency": "USD",
        "biometric_enabled": true
    }
}
```

### Protected Endpoints (Authentication Required)

All protected endpoints require the `Authorization: Bearer <token>` header.

#### GET /api/auth/me
Get current authenticated user information.

**Response:**
```json
{
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "currency": "USD",
        "biometric_enabled": true,
        "liquid_balance": 5000.00,
        "notification_preferences": {}
    }
}
```

#### POST /api/auth/logout
Invalidate the current JWT token.

**Response:**
```json
{
    "message": "Successfully logged out"
}
```

#### POST /api/auth/refresh
Refresh the current JWT token.

**Response:**
```json
{
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "bearer",
    "expires_in": 3600
}
```

#### GET /api/auth/check-session
Check if the current session is valid.

**Response:**
```json
{
    "valid": true,
    "expires_at": 1640995200,
    "time_remaining": 3600
}
```

#### POST /api/auth/biometric/enable
Enable biometric authentication for the current user.

**Request Body:**
```json
{
    "biometric_data": "base64_encoded_biometric_template",
    "biometric_type": "fingerprint"
}
```

**Response:**
```json
{
    "message": "Biometric authentication enabled successfully",
    "biometric_type": "fingerprint",
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "currency": "USD",
        "biometric_enabled": true
    }
}
```

#### POST /api/auth/biometric/disable
Disable biometric authentication for the current user.

**Response:**
```json
{
    "message": "Biometric authentication disabled successfully",
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "currency": "USD",
        "biometric_enabled": false
    }
}
```

## Biometric Authentication Types

The system supports the following biometric authentication types:

- `fingerprint`: Fingerprint recognition
- `face_id`: Face ID recognition
- `voice`: Voice recognition

## Error Handling

The authentication system provides comprehensive error handling with standardized error responses:

### Common Error Codes

- `INVALID_CREDENTIALS`: Invalid email/password combination
- `TOKEN_CREATION_FAILED`: Failed to generate JWT token
- `USER_NOT_FOUND`: User not found in database
- `SESSION_EXPIRED`: JWT token has expired
- `TOKEN_EXPIRED`: JWT token has expired
- `TOKEN_INVALID`: JWT token is malformed or invalid
- `TOKEN_MISSING`: No JWT token provided
- `BIOMETRIC_NOT_ENABLED`: Biometric authentication not enabled for user
- `BIOMETRIC_VERIFICATION_FAILED`: Biometric data verification failed
- `LOGOUT_FAILED`: Failed to invalidate token
- `TOKEN_REFRESH_FAILED`: Failed to refresh token

### Error Response Format

```json
{
    "error": "Error message",
    "code": "ERROR_CODE",
    "timestamp": "2024-01-01T12:00:00.000000Z"
}
```

## Security Features

### JWT Token Security

- **Expiration**: Tokens expire after 60 minutes by default
- **Refresh**: Tokens can be refreshed within 2 weeks of issuance
- **Blacklisting**: Invalidated tokens are blacklisted
- **Algorithm**: Uses HS256 (HMAC SHA-256) algorithm

### Session Management

- **Automatic Expiration**: Sessions automatically expire based on token TTL
- **Refresh Window**: Tokens can be refreshed within the refresh TTL window
- **Session Validation**: Real-time session validity checking
- **Secure Logout**: Proper token invalidation on logout

### Biometric Security

- **Template Storage**: Biometric templates are stored securely (simulated in current implementation)
- **Verification**: Biometric data is verified against stored templates
- **Fallback**: Password authentication remains available as fallback
- **User Control**: Users can enable/disable biometric authentication

## Configuration

### Environment Variables

```env
# JWT Configuration
JWT_SECRET=your_jwt_secret_key
JWT_TTL=60                    # Token TTL in minutes
JWT_REFRESH_TTL=20160         # Refresh TTL in minutes (2 weeks)
JWT_ALGO=HS256               # JWT algorithm

# Biometric Configuration
BIOMETRIC_ENABLED=true
BIOMETRIC_FALLBACK_ENABLED=true
```

### JWT Configuration File

The JWT configuration is located in `config/jwt.php` and includes:

- Token TTL and refresh TTL settings
- Algorithm configuration
- Blacklist settings
- Key management options

## Implementation Details

### Middleware

The `JWTAuthMiddleware` handles:
- Token validation and parsing
- User authentication
- Session expiration checking
- Error response formatting

### Controller

The `AuthController` provides:
- User registration and login
- Biometric authentication management
- Token refresh and logout
- Session validation

### User Model

The `User` model implements:
- `JWTSubject` interface for JWT integration
- Custom JWT claims for user data
- Biometric authentication flags

## Testing

The authentication system includes comprehensive tests:

- **Unit Tests**: Individual component testing
- **Feature Tests**: API endpoint testing
- **Integration Tests**: Complete authentication flows
- **Security Tests**: Error handling and edge cases

Run tests with:
```bash
php artisan test tests/Feature/AuthenticationTest.php
php artisan test tests/Feature/AuthenticationIntegrationTest.php
```

## Usage Examples

### Frontend Integration

```javascript
// Login with credentials
const loginResponse = await fetch('/api/auth/login', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
    },
    body: JSON.stringify({
        email: 'user@example.com',
        password: 'password123'
    })
});

const { access_token } = await loginResponse.json();

// Use token for authenticated requests
const userResponse = await fetch('/api/auth/me', {
    headers: {
        'Authorization': `Bearer ${access_token}`
    }
});

// Enable biometric authentication
const biometricResponse = await fetch('/api/auth/biometric/enable', {
    method: 'POST',
    headers: {
        'Authorization': `Bearer ${access_token}`,
        'Content-Type': 'application/json',
    },
    body: JSON.stringify({
        biometric_data: 'base64_biometric_data',
        biometric_type: 'fingerprint'
    })
});
```

### Mobile Integration

For mobile applications, integrate with platform-specific biometric APIs:

- **iOS**: Use Touch ID/Face ID APIs to capture biometric data
- **Android**: Use BiometricPrompt API for fingerprint/face recognition
- **Web**: Use WebAuthn API for biometric authentication

## Requirements Compliance

This implementation satisfies the following requirements:

- **Requirement 2.1**: Biometric authentication (FaceID/Fingerprint) or JWT token validation
- **Requirement 2.3**: Session expiration and re-authentication requirements

The system provides secure, user-friendly authentication with modern biometric support while maintaining backward compatibility with traditional password-based authentication.