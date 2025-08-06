# Laravel API Authentication Setup with Sanctum

This guide covers the complete setup process for implementing API authentication using Laravel Sanctum in your Laravel application.

## Overview

Laravel Sanctum provides a simple way to authenticate SPAs (Single Page Applications), mobile applications, and simple, token-based APIs. This setup enables your application to issue API tokens for user authentication.

## Prerequisites

- Laravel application (Laravel 11.x)
- Composer installed
- Database configured and running

## Step-by-Step Setup

### 1. Install Laravel Sanctum

First, install Sanctum via Composer:

```bash
composer require laravel/sanctum
```

### 2. Publish Sanctum Assets

Publish Sanctum's configuration file and migrations:

```bash
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
```

This will create:
- `config/sanctum.php` - Configuration file
- Database migration for `personal_access_tokens` table

### 3. Run Migrations

Execute the migrations to create the necessary database tables:

```bash
php artisan migrate
```

This creates the `personal_access_tokens` table that stores API tokens.

### 4. Update User Model

Add the `HasApiTokens` trait to your User model:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
```

### 5. Create AuthController

Create an API authentication controller:

```bash
php artisan make:controller Api/v1/AuthController
```

Implement the AuthController with proper imports and methods:

```php
<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        // Validate the request
        $validateUser = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8'
        ]);

        // Hash the password
        $validateUser['password'] = Hash::make($validateUser['password']);

        // Create the user
        $user = User::create($validateUser);

        // Generate API token
        $token = $user->createToken('auth_token')->plainTextToken;

        // Return JSON response
        return response()->json([
            'message' => 'User registered successfully!',
            'data' => $user,
            'token' => $token
        ], 201);
    }

    public function login(Request $request)
    {
        // Validate the request
        $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        // Find user by email
        $user = User::where('email', $request->email)->first();

        // Check if user exists and password is correct
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials'
            ], 401);
        }

        // Generate API token
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'data' => $user,
            'token' => $token
        ], 200);
    }

    public function logout(Request $request)
    {
        // Revoke the current access token
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully'
        ], 200);
    }
}
```

### 6. Setup API Routes

Update your `routes/api.php` file to include authentication routes:

```php
<?php

use App\Http\Controllers\Api\v1\AuthController;
use App\Http\Controllers\Api\v1\PostController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Protected route to get authenticated user
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// API v1 routes
Route::group(['prefix' => 'v1'], function(){
    // Authentication routes (public)
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    
    // Protected routes (require authentication)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::apiResource('posts', PostController::class);
    });
});
```

### 7. Configure Sanctum (Optional)

You can customize Sanctum's behavior in `config/sanctum.php`:

```php
<?php

return [
    // Token expiration time (null = never expires)
    'expiration' => null,

    // Sanctum middleware
    'middleware' => [
        'verify_csrf_token' => App\Http\Middleware\VerifyCsrfToken::class,
        'encrypt_cookies' => App\Http\Middleware\EncryptCookies::class,
    ],
];
```

## Testing the Authentication

### 1. Start the Development Server

```bash
php artisan serve
```

### 2. Test User Registration

```bash
curl -X POST http://127.0.0.1:8000/api/v1/register \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123"
  }'
```

Expected Response:
```json
{
  "message": "User registered successfully!",
  "data": {
    "name": "John Doe",
    "email": "john@example.com",
    "updated_at": "2025-08-06T09:17:09.000000Z",
    "created_at": "2025-08-06T09:17:09.000000Z",
    "id": 1
  },
  "token": "1|aOUds4rwbJjFg7UgxEfLrwBqUwyIS7smhSczmuZfbd3cf25c"
}
```

### 3. Test User Login

```bash
curl -X POST http://127.0.0.1:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'
```

### 4. Test Protected Route

```bash
curl -X GET http://127.0.0.1:8000/api/v1/posts \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Accept: application/json"
```

### 5. Test Logout

```bash
curl -X POST http://127.0.0.1:8000/api/v1/logout \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Accept: application/json"
```

## Important Notes

### Security Best Practices

1. **Always validate input data** before processing
2. **Hash passwords** using Laravel's built-in `Hash::make()` method
3. **Use HTTPS in production** to protect tokens in transit
4. **Set token expiration** in production environments
5. **Implement rate limiting** for authentication endpoints

### Token Management

- Tokens are stored in the `personal_access_tokens` table
- Use `createToken()` to generate new tokens
- Use `currentAccessToken()->delete()` to revoke current token
- Use `tokens()->delete()` to revoke all user tokens

### Error Handling

Always return appropriate HTTP status codes:
- `201` for successful registration
- `200` for successful login/logout
- `401` for invalid credentials
- `422` for validation errors

## Troubleshooting

### Common Issues

1. **"Call to undefined method createToken()"**
   - Ensure `HasApiTokens` trait is added to User model
   - Verify Sanctum is installed: `composer show laravel/sanctum`

2. **"Table 'personal_access_tokens' doesn't exist"**
   - Run migrations: `php artisan migrate`

3. **"Unauthenticated" errors**
   - Check token format: `Bearer TOKEN`
   - Verify token is valid and not expired
   - Ensure `auth:sanctum` middleware is applied

### Database Tables

After setup, you should have these additional tables:
- `personal_access_tokens` - Stores API tokens
- `users` - Your existing users table (should have proper fillable fields)

## Next Steps

1. Implement additional authentication features (password reset, email verification)
2. Add role-based permissions
3. Implement token refresh mechanism
4. Add comprehensive error handling and logging
5. Set up proper production configuration

This completes the Laravel Sanctum authentication setup for your API.
