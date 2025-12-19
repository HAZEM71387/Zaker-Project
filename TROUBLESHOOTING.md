# Troubleshooting Guide

## Common Issues and Solutions

### 1. ECONNRESET Error

**Problem:** `Error: read ECONNRESET` when making requests

**Solutions:**

#### a) Check Your Laravel Server URL
- ❌ Wrong: `http://172.0.0.1:8000`
- ✅ Correct: `http://127.0.0.1:8000` or `http://localhost:8000`

#### b) Verify Laravel Server is Running
```bash
php artisan serve
```
Should show: `Laravel development server started: http://127.0.0.1:8000`

#### c) Check Firewall/Antivirus
- Windows Firewall might be blocking the connection
- Antivirus software might interfere
- Try disabling temporarily to test

### 2. Cannot Access ngrok PC (Model Not Responding)

**Problem:** Request reaches Laravel but fails to connect to the AI model

**Solutions:**

#### Step 1: Verify .env Configuration

Check your `.env` file has:
```env
MODEL_1_URL=https://denisha-unsnouted-pseudoangelically.ngrok-free.dev/generate_qa
```

**Important:** After changing `.env`, always run:
```bash
php artisan config:clear
```

#### Step 2: Test ngrok URL Directly

Test the ngrok URL in your browser or Postman:
```bash
POST https://denisha-unsnouted-pseudoangelically.ngrok-free.dev/generate_qa
Content-Type: application/json

{
  "context": "test"
}
```

**Expected Response:**
```json
{
  "generated_output": "..."
}
```

**If you get an error:**
- ngrok tunnel might be down
- FastAPI server might not be running
- ngrok URL might have changed (free ngrok URLs change on restart)

#### Step 3: Verify ngrok is Running on Remote PC

On the remote PC (where FastAPI is running):
1. Check ngrok is running: `ngrok http 8000`
2. Verify the URL matches your `.env` file
3. Check FastAPI is running: `uvicorn main:app --reload`

#### Step 4: Check Network Connectivity

From your Laravel server, test if you can reach ngrok:
```bash
# Windows PowerShell
Test-NetConnection denisha-unsnouted-pseudoangelically.ngrok-free.dev -Port 443

# Or use curl
curl -I https://denisha-unsnouted-pseudoangelically.ngrok-free.dev
```

### 3. Model URL Not Configured Error

**Error:** `Model 1 URL is not configured. Please add MODEL_1_URL to your .env file.`

**Solution:**
1. Open `.env` file
2. Add: `MODEL_1_URL=https://your-ngrok-url.ngrok-free.dev/generate_qa`
3. Run: `php artisan config:clear`
4. Try again

### 4. ngrok Free Plan Browser Warning

**Problem:** ngrok free plan shows a browser warning page

**Solution:**
- Add `ngrok-skip-browser-warning: true` header to requests
- Or upgrade to ngrok paid plan for direct access

Update `AIModelService.php` to include the header:
```php
$response = Http::timeout(120)
    ->withHeaders([
        'ngrok-skip-browser-warning' => 'true'
    ])
    ->post($endpoint, $requestData);
```

### 5. Timeout Errors

**Problem:** Request times out after 120 seconds

**Solutions:**
- Increase timeout in `AIModelService.php` (line 62)
- Check if the AI model is processing (might be slow)
- Verify network connection is stable

### 6. Database Connection Issues

**Problem:** `SQLSTATE[HY000] [2002] No connection could be made`

**Solution:**
- Verify MySQL is running on port 3307
- Check `.env` has correct database credentials
- Run: `php artisan config:clear`

## Testing Checklist

Before reporting issues, verify:

- [ ] Laravel server is running (`php artisan serve`)
- [ ] Using correct URL: `http://127.0.0.1:8000` or `http://localhost:8000`
- [ ] `.env` file has `MODEL_1_URL` configured
- [ ] Ran `php artisan config:clear` after changing `.env`
- [ ] ngrok tunnel is running on remote PC
- [ ] FastAPI server is running on remote PC
- [ ] Can access ngrok URL directly (test in browser/Postman)
- [ ] Database connection is working (`php artisan migrate:status`)

## Debug Steps

### 1. Check Laravel Logs
```bash
# View recent logs
tail -f storage/logs/laravel.log

# Or on Windows PowerShell
Get-Content storage\logs\laravel.log -Tail 50 -Wait
```

### 2. Test Database Connection
```bash
php artisan migrate:status
```

### 3. Test Model URL Configuration
```bash
php artisan tinker
```
Then:
```php
config('services.ai_models.model_1_url');
```

### 4. Test HTTP Request to ngrok
```bash
# Using curl
curl -X POST https://denisha-unsnouted-pseudoangelically.ngrok-free.dev/generate_qa \
  -H "Content-Type: application/json" \
  -d '{"context": "test"}'
```

## Quick Fix Commands

```bash
# Clear all caches
php artisan config:clear
php artisan cache:clear
php artisan route:clear

# Check configuration
php artisan config:show services.ai_models

# Test database
php artisan migrate:status
```

## Still Having Issues?

1. Check `storage/logs/laravel.log` for detailed error messages
2. Verify all URLs are correct (no typos)
3. Ensure all services are running (Laravel, MySQL, ngrok, FastAPI)
4. Test each component individually (ngrok URL, database, Laravel endpoint)

