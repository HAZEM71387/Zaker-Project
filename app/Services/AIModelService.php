<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class AIModelService
{
    public function generateQA(int $modelNumber, string $context, ?string $imagePath = null): array
    {
        if (!in_array($modelNumber, [1, 2, 3])) {
            throw new Exception("Invalid model number. Must be 1, 2, or 3.");
        }

        $baseUrl = config("services.ai_models.model_{$modelNumber}_url");

        if (empty($baseUrl)) {
            Log::error("Model {$modelNumber} URL not configured", [
                'model_number' => $modelNumber,
                'env_key' => "MODEL_{$modelNumber}_URL",
            ]);
            throw new Exception("Model {$modelNumber} URL is not configured. Please add MODEL_{$modelNumber}_URL to your .env file.");
        }

        $baseUrl = rtrim($baseUrl, '/');

        $endpoint = str_ends_with($baseUrl, '/generate_qa')
            ? $baseUrl
            : "{$baseUrl}/generate_qa";

        try {
            $requestData = ['context' => $context];

            Log::info("AI Model Request - Starting", [
                'model' => $modelNumber,
                'endpoint' => $endpoint,
                'context_preview' => substr($context, 0, 100),
                'has_image' => $imagePath !== null,
            ]);

            if ($modelNumber === 3 && $imagePath !== null && file_exists($imagePath)) {
                $mimeType = mime_content_type($imagePath) ?: 'image/jpeg';
                $filename = basename($imagePath);

                $response = Http::timeout(120)
                    ->withHeaders([
                        'ngrok-skip-browser-warning' => 'true',
                        'Accept' => 'application/json',
                        'Content-Type' => 'application/json',
                    ])
                    ->attach('image', file_get_contents($imagePath), $filename, [
                        'Content-Type' => $mimeType
                    ])
                    ->post($endpoint, $requestData);
            } else {
                try {
                    $response = Http::timeout(30)
                        ->retry(2, 100)
                        ->withHeaders([
                            'ngrok-skip-browser-warning' => 'true',
                            'Content-Type' => 'application/json',
                            'Accept' => 'application/json',
                        ])
                        ->acceptJson()
                        ->asJson()
                        ->post($endpoint, $requestData);
                } catch (\Exception $httpException) {
                    Log::error("HTTP Request Exception", [
                        'endpoint' => $endpoint,
                        'error' => $httpException->getMessage(),
                    ]);
                    throw new Exception("Failed to send request to Model {$modelNumber}: {$httpException->getMessage()}", 0, $httpException);
                }
            }

            if ($response->successful()) {
                $responseData = $response->json();

                Log::info("AI Model Response Success", [
                    'model' => $modelNumber,
                    'status' => 200,
                    'response' => $responseData,
                ]);

                $output = null;

                if (isset($responseData['generated_output'])) {
                    $output = $responseData['generated_output'];
                } elseif (isset($responseData['answer'])) {
                    // Return only the answer text. Do not prepend the question or Q/A labels
                    // so the API response contains only the assistant's reply.
                    $output = $responseData['answer'];
                } elseif (isset($responseData['response'])) {
                    $output = $responseData['response'];
                } else {
                    Log::warning("Model {$modelNumber} response format not recognized", [
                        'response' => $responseData,
                    ]);
                    $output = json_encode($responseData, JSON_UNESCAPED_UNICODE);
                }

                return [
                    'success' => true,
                    'model_number' => $modelNumber,
                    'generated_output' => $output,
                    'raw_response' => $responseData,
                ];
            } else {
                $statusCode = $response->status();
                $errorBody = $response->body();

                Log::error("Model {$modelNumber} request failed", [
                    'status_code' => $statusCode,
                    'endpoint' => $endpoint,
                    'error_body' => $errorBody,
                ]);

                throw new Exception("Model {$modelNumber} request failed with status {$statusCode}: {$errorBody}");
            }

        } catch (Exception $e) {

            $errorMessage = $e->getMessage();
            $isConnectionError = str_contains($errorMessage, 'Connection') ||
                                 str_contains($errorMessage, 'ECONNRESET') ||
                                 str_contains($errorMessage, 'timeout') ||
                                 str_contains($errorMessage, 'refused');

            Log::error("Network error when calling Model {$modelNumber}", [
                'endpoint' => $endpoint,
                'error' => $errorMessage,
                'is_connection_error' => $isConnectionError,
            ]);

            if ($isConnectionError) {
                throw new Exception(
                    "Failed to connect to Model {$modelNumber} at {$endpoint}. Please check your FastAPI server or ngrok. Error: {$errorMessage}",
                    0,
                    $e
                );
            }

            throw new Exception("Failed to connect to Model {$modelNumber}: {$errorMessage}", 0, $e);
        }
    }

    public function getModelUrl(int $modelNumber): ?string
    {
        return in_array($modelNumber, [1, 2, 3])
            ? config("services.ai_models.model_{$modelNumber}_url")
            : null;
    }

    public function isModelConfigured(int $modelNumber): bool
    {
        return !empty($this->getModelUrl($modelNumber));
    }

    /**
     * Send text to AI model based on type (1 or 2)
     * Type 1: Returns {question, answer}
     * Type 2: Returns {summary}
     */
    public function processTextByType(int $type, string $text): array
    {
        if (!in_array($type, [1, 2])) {
            throw new Exception("Invalid type. Must be 1 or 2.");
        }

        // Type 1 uses the specific endpoint
        if ($type === 1) {
            $endpoint = 'http://127.0.0.1:8000/generate_qa';
        } else {
            // Type 2 uses config URL
            $baseUrl = config("services.ai_models.model_{$type}_url");

            if (empty($baseUrl)) {
                Log::error("Model {$type} URL not configured", [
                    'type' => $type,
                    'env_key' => "MODEL_{$type}_URL",
                ]);
                throw new Exception("Model {$type} URL is not configured. Please add MODEL_{$type}_URL to your .env file.");
            }

            $endpoint = rtrim($baseUrl, '/');
        }

        try {
            $requestData = [
                'type' => $type,
                'text' => $text,
            ];

            Log::info("AI Model Request - Type Based", [
                'type' => $type,
                'endpoint' => $endpoint,
                'text_preview' => substr($text, 0, 100),
            ]);

            $response = Http::timeout(30)
                ->retry(2, 100)
                ->withHeaders([
                    'ngrok-skip-browser-warning' => 'true',
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->acceptJson()
                ->asJson()
                ->post($endpoint, $requestData);

            if ($response->successful()) {
                $responseData = $response->json();

                Log::info("AI Model Response Success", [
                    'type' => $type,
                    'status' => 200,
                    'response' => $responseData,
                ]);

                return [
                    'success' => true,
                    'type' => $type,
                    'raw_response' => $responseData,
                ];
            } else {
                $statusCode = $response->status();
                $errorBody = $response->body();

                Log::error("Model {$type} request failed", [
                    'status_code' => $statusCode,
                    'endpoint' => $endpoint,
                    'error_body' => $errorBody,
                ]);

                throw new Exception("Model {$type} request failed with status {$statusCode}: {$errorBody}");
            }

        } catch (Exception $e) {
            $errorMessage = $e->getMessage();
            $isConnectionError = str_contains($errorMessage, 'Connection') ||
                                 str_contains($errorMessage, 'ECONNRESET') ||
                                 str_contains($errorMessage, 'timeout') ||
                                 str_contains($errorMessage, 'refused');

            Log::error("Network error when calling Model {$type}", [
                'endpoint' => $endpoint,
                'error' => $errorMessage,
                'is_connection_error' => $isConnectionError,
            ]);

            if ($isConnectionError) {
                throw new Exception(
                    "Failed to connect to Model {$type} at {$endpoint}. Please check your server. Error: {$errorMessage}",
                    0,
                    $e
                );
            }

            throw new Exception("Failed to connect to Model {$type}: {$errorMessage}", 0, $e);
        }
    }
}
