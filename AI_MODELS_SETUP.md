# AI Models Setup Guide

This document explains how to configure and use the AI models integration in your Laravel project.

## Overview

The system connects to three separate AI models (Model 1, Model 2, Model 3), each running on a dedicated computer via FastAPI and exposed through ngrok.

## Configuration

### 1. Environment Variables

Add the following variables to your `.env` file:

```env
# AI Models Configuration
# These are the ngrok URLs for the three separate AI models running on different machines.
# Each model is served via FastAPI on port 8000 and exposed through ngrok.
MODEL_1_URL=https://model1-fastapi.ngrok.io
MODEL_2_URL=https://model2-fastapi.ngrok.io
MODEL_3_URL=https://model3-fastapi.ngrok.io
```

**Important:**

-   Do not include the `/generate_qa` path in the URL - it will be appended automatically
-   Do not include a trailing slash
-   Make sure each ngrok URL is accessible and points to the correct FastAPI server

### 2. FastAPI Endpoint Requirements

Each FastAPI server must have the following endpoint:

-   **Method:** `POST`
-   **Path:** `/generate_qa`
-   **Request Body:**
    ```json
    {
        "context": "The text to be processed"
    }
    ```
-   **Response:**
    ```json
    {
        "generated_output": "The result from the model"
    }
    ```

## Usage

### Using the AIModelService

The `AIModelService` class handles all communication with the AI models. Here's how to use it:

#### Basic Usage in a Controller

```php
use App\Services\AIModelService;

public function myMethod(Request $request, AIModelService $aiModelService)
{
    try {
        $result = $aiModelService->generateQA(
            modelNumber: 1,  // 1, 2, or 3
            context: $request->input('text')
        );

        // Access the generated output
        $output = $result['generated_output'];

        return response()->json([
            'success' => true,
            'output' => $output,
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage(),
        ], 500);
    }
}
```

#### Example API Endpoint

An example endpoint is already set up at:

**POST** `/api/ai/generate-qa`

**Request Body:**

```json
{
    "context": "Your text here",
    "model_number": 1
}
```

**Response:**

```json
{
    "message": "QA generated successfully",
    "data": {
        "model_number": 1,
        "generated_output": "The generated result..."
    }
}
```

### Service Methods

#### `generateQA(int $modelNumber, string $context): array`

Sends a request to the specified AI model and returns the result.

**Parameters:**

-   `$modelNumber`: The model number (1, 2, or 3)
-   `$context`: The text context to send to the model

**Returns:**

```php
[
    'success' => true,
    'model_number' => 1,
    'generated_output' => '...',
    'raw_response' => [...]
]
```

**Throws:** `Exception` if the request fails or model number is invalid

#### `getModelUrl(int $modelNumber): ?string`

Gets the configured URL for a specific model.

#### `isModelConfigured(int $modelNumber): bool`

Checks if a model URL is configured.

## Error Handling

The service includes comprehensive error handling:

-   **Invalid Model Number:** Throws exception if model number is not 1, 2, or 3
-   **Missing Configuration:** Throws exception if model URL is not set in `.env`
-   **HTTP Errors:** Logs and throws exception with status code and error details
-   **Network Errors:** Handles timeouts and connection failures

All errors are logged to Laravel's log system for debugging.

## Testing

To test the connection:

1. Ensure your `.env` file has the correct ngrok URLs
2. Make sure each FastAPI server is running and accessible
3. Use the example endpoint or integrate the service into your controllers

Example test request:

```bash
curl -X POST http://localhost:8000/api/ai/generate-qa \
  -H "Content-Type: application/json" \
  -d '{
    "context": "Test context",
    "model_number": 1
  }'
```

## Troubleshooting

1. **Connection Timeout:** The service has a 120-second timeout. If your models take longer, you can adjust this in `AIModelService.php`

2. **Invalid Response Format:** Ensure your FastAPI endpoints return `{"generated_output": "..."}`

3. **ngrok URL Changes:** Remember to update your `.env` file if ngrok URLs change

4. **Check Logs:** All errors are logged to `storage/logs/laravel.log`
