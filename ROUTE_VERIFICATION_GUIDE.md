# Laravel Route Registration Verification Guide

This guide provides step-by-step instructions for verifying that your API endpoints are properly registered in Laravel and troubleshooting common routing issues.

## Quick Reference Commands

```bash
# Clear route cache
php artisan route:clear

# List all routes
php artisan route:list

# List specific API routes
php artisan route:list --path=api

# List routes for specific method
php artisan route:list --method=POST

# Search for specific route pattern
php artisan route:list | grep login
```

## Step-by-Step Verification Process

### 1. Clear Route Cache

Always start by clearing the route cache to ensure you're seeing the latest route definitions:

```bash
cd /path/to/your/laravel/project
php artisan route:clear
```

**Expected Output:**
```
INFO  Route cache cleared successfully.
```

### 2. List All API Routes

Check if your API routes are registered:

```bash
php artisan route:list --path=api
```

**Expected Output Example:**
```
  GET|HEAD        api/user ................................. 
  POST            api/v1/login ............ Api\v1\AuthController@login
  POST            api/v1/register ...... Api\v1\AuthController@register
  GET|HEAD        api/v1/posts ............ Api\v1\PostController@index
  POST            api/v1/posts ............ Api\v1\PostController@store
  GET|HEAD        api/v1/posts/{post} ..... Api\v1\PostController@show
  PUT|PATCH       api/v1/posts/{post} ..... Api\v1\PostController@update
  DELETE          api/v1/posts/{post} ..... Api\v1\PostController@destroy
```

### 3. Verify Specific Route

Search for your specific route:

```bash
php artisan route:list | grep "login"
```

**Expected Output:**
```
POST  api/v1/login ................ Api\v1\AuthController@login
```

### 4. Check Route Details

For more detailed information about a specific route:

```bash
php artisan route:list --name=login
# or
php artisan route:list --path=v1/login
```

## Common Issues and Solutions

### Issue 1: Route Not Found in List

**Problem:** Your route doesn't appear in `php artisan route:list`

**Possible Causes & Solutions:**

1. **Route file not loaded:**
   - Check if your route is in the correct file (`routes/api.php` for API routes)
   - Verify the route file is being loaded in `bootstrap/app.php`

2. **Syntax error in route definition:**
   ```php
   // ❌ Wrong - missing comma or syntax error
   Route::post('/login'[AuthController::class, 'login']);
   
   // ✅ Correct
   Route::post('/login', [AuthController::class, 'login']);
   ```

3. **Controller class not imported:**
   ```php
   // ❌ Wrong - controller not imported
   Route::post('/login', [AuthController::class, 'login']);
   
   // ✅ Correct - with proper import
   use App\Http\Controllers\Api\v1\AuthController;
   Route::post('/login', [AuthController::class, 'login']);
   ```

### Issue 2: Route Exists But Returns 404

**Problem:** Route appears in list but returns "Route not found" error

**Verification Steps:**

1. **Check the exact URL pattern:**
   ```bash
   # If route shows: api/v1/login
   # Full URL should be: http://your-domain.com/api/v1/login
   ```

2. **Verify HTTP method:**
   ```bash
   # Check if route is POST, GET, etc.
   php artisan route:list --path=login
   ```

3. **Test with curl:**
   ```bash
   curl -X POST http://127.0.0.1:8000/api/v1/login \
     -H "Content-Type: application/json" \
     -H "Accept: application/json" \
     -d '{"email":"test@example.com","password":"password123"}'
   ```

### Issue 3: Controller Method Not Found

**Problem:** Route exists but controller method doesn't exist

**Verification Steps:**

1. **Check controller exists:**
   ```bash
   ls -la app/Http/Controllers/Api/v1/AuthController.php
   ```

2. **Verify method exists in controller:**
   ```bash
   grep -n "function login" app/Http/Controllers/Api/v1/AuthController.php
   ```

3. **Check namespace and imports:**
   ```php
   // Verify controller has correct namespace
   namespace App\Http\Controllers\Api\v1;
   
   // Verify proper imports
   use App\Http\Controllers\Controller;
   use Illuminate\Http\Request;
   ```

## Testing Route Registration

### 1. Basic Route Test

```bash
# Test if route responds
curl -I http://127.0.0.1:8000/api/v1/login
```

**Expected Response Headers:**
```
HTTP/1.1 405 Method Not Allowed  # If using wrong method
HTTP/1.1 422 Unprocessable Entity  # If missing required data
HTTP/1.1 200 OK  # If successful
```

### 2. Complete Endpoint Test

```bash
# Test complete login flow
curl -X POST http://127.0.0.1:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "email": "test@example.com",
    "password": "password123"
  }'
```

### 3. Debug Route Information

Add temporary debug route to check routing:

```php
// In routes/api.php - temporary debug route
Route::get('/debug-routes', function() {
    return response()->json([
        'message' => 'Routes are working',
        'timestamp' => now(),
        'available_routes' => [
            'POST /api/v1/register',
            'POST /api/v1/login',
            'GET /api/v1/posts'
        ]
    ]);
});
```

## Advanced Debugging

### 1. Enable Route Debugging

Add to your `.env` file for development:

```env
APP_DEBUG=true
LOG_LEVEL=debug
```

### 2. Check Laravel Logs

Monitor logs while testing:

```bash
tail -f storage/logs/laravel.log
```

### 3. Route Model Binding Issues

If using route model binding, verify:

```bash
# Check if model exists
php artisan tinker --execute="App\Models\Post::count()"
```

### 4. Middleware Issues

Check if middleware is blocking routes:

```bash
# List middleware
php artisan route:list --columns=method,uri,name,middleware
```

## Troubleshooting Checklist

When encountering route issues, go through this checklist:

- [ ] **Clear caches:** `php artisan route:clear`
- [ ] **Verify route exists:** `php artisan route:list --path=api`
- [ ] **Check correct HTTP method:** POST vs GET vs PUT
- [ ] **Verify URL format:** Include `/api/` prefix
- [ ] **Test with curl:** Use proper headers and data
- [ ] **Check controller exists:** File and method present
- [ ] **Verify imports:** Controller and dependencies imported
- [ ] **Check server status:** `php artisan serve` running
- [ ] **Review logs:** Check `storage/logs/laravel.log`
- [ ] **Test different endpoint:** Verify server is responding

## Common Route Patterns

### API Authentication Routes
```php
Route::group(['prefix' => 'v1'], function(){
    // Public routes
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    
    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::apiResource('posts', PostController::class);
    });
});
```

### Resource Routes
```php
// Creates multiple routes automatically
Route::apiResource('posts', PostController::class);

// Equivalent to:
// GET    /posts           (index)
// POST   /posts           (store)
// GET    /posts/{post}    (show)
// PUT    /posts/{post}    (update)
// DELETE /posts/{post}    (destroy)
```

## Best Practices

1. **Always clear cache** when making route changes
2. **Use descriptive route names** for easier debugging
3. **Group related routes** with prefixes and middleware
4. **Test routes immediately** after creation
5. **Use proper HTTP methods** (POST for creation, GET for retrieval, etc.)
6. **Include proper headers** in API requests
7. **Monitor logs** during development

## Quick Fix Commands

```bash
# Nuclear option - clear all caches
php artisan optimize:clear

# Restart development server
php artisan serve --port=8000

# Check if specific port is in use
lsof -i :8000

# Force restart on different port
php artisan serve --port=8001
```

## Authentication Flow and Token Usage

### Understanding Token Authentication

**Important:** You do NOT need to use the token from registration when logging in.

#### Registration Flow
```bash
# 1. Register a new user
curl -X POST http://127.0.0.1:8000/api/v1/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123"
  }'

# Response includes a token for immediate use
{
  "message": "User registered successfully!",
  "data": {...},
  "token": "1|abc123..."  # ← Use this token for authenticated requests
}
```

#### Login Flow (No Token Required)
```bash
# 2. Login with email/password (NOT the registration token)
curl -X POST http://127.0.0.1:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'

# Response includes a NEW token
{
  "message": "Login Successful!",
  "user": {...},
  "access_token": "2|xyz789...",  # ← NEW token, different from registration
  "token_type": "Bearer"
}
```

#### Using Tokens for Protected Routes
```bash
# 3. Use the token for authenticated requests
curl -X GET http://127.0.0.1:8000/api/v1/posts \
  -H "Authorization: Bearer 2|xyz789..." \
  -H "Accept: application/json"
```

### Token Management

- **Registration:** Creates user + returns token
- **Login:** Validates credentials + returns NEW token
- **Multiple tokens:** Users can have multiple active tokens
- **Token usage:** Include in `Authorization: Bearer {token}` header
- **Logout:** Revokes current token only

### When to Use Which Endpoint

| Scenario | Endpoint | Required Data | Returns |
|----------|----------|---------------|---------|
| New user signup | `/register` | name, email, password | User data + token |
| Existing user login | `/login` | email, password | User data + token |
| Access protected routes | Any protected route | Valid token in header | Protected data |
| User logout | `/logout` | Valid token in header | Success message |

This guide should help you quickly identify and resolve route registration issues in your Laravel API.
