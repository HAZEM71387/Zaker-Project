# Environment Configuration for AI Models

## Required Environment Variables

Add the following to your `.env` file:

```env
# AI Models Configuration
# You can use either the full URL with /generate_qa or just the base URL
# Both formats are supported:
#   - Full URL: https://denisha-unsnouted-pseudoangelically.ngrok-free.dev/generate_qa
#   - Base URL: https://denisha-unsnouted-pseudoangelically.ngrok-free.dev

MODEL_1_URL=https://denisha-unsnouted-pseudoangelically.ngrok-free.dev/generate_qa
MODEL_2_URL=
MODEL_3_URL=
```

## Current Configuration

**Model 1:** `https://denisha-unsnouted-pseudoangelically.ngrok-free.dev/generate_qa`

**Model 2:** (Not configured yet)

**Model 3:** (Not configured yet)

## Notes

- The service automatically handles URLs with or without the `/generate_qa` path
- Make sure to update these URLs if your ngrok tunnels change
- After updating `.env`, you may need to clear the config cache: `php artisan config:clear`

