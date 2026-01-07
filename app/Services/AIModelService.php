<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class AIModelService
{
    public function processTextByType(int $type, string $text): array
    {
         $baseUrl = config("services.ai_models.model_{$type}_url");

         
            $endpoint = rtrim($baseUrl, '/');
        

        try {
            $requestData = [
                'type' => $type,
                'text' => $text,
            ];

             $headers = [
                'ngrok-skip-browser-warning' => 'true',
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ];

            $hfToken = config('services.ai_models.huggingface_token');
            //hazem remove this if
            if ($type === 2 && !empty($hfToken)) {
                $headers['Authorization'] = 'Bearer ' . $hfToken;
                 $requestData = ['inputs' => $text];
            }
 

            $response = Http::timeout(90)
                ->withHeaders($headers)
                ->acceptJson()
                ->asJson()
                ->post($endpoint, $requestData);

            if ($response->successful()) {
                $responseData = $response->json();

                 if ($type === 2 && is_array($responseData) && isset($responseData[0]['summary_text'])) {
                    $responseData = ['summary' => $responseData[0]['summary_text']];
                }
 

                return [
                    'success' => true,
                    'type' => $type,
                    'raw_response' => $responseData,
                ];
            } else {
                $statusCode = $response->status();
                $errorBody = $response->body();
 

                throw new Exception("Model {$type} request failed with status {$statusCode}: {$errorBody}");
            }

        } catch (Exception $e) {
            $errorMessage = $e->getMessage();
            $isConnectionError = str_contains($errorMessage, 'Connection') ||
                                 str_contains($errorMessage, 'ECONNRESET') ||
                                 str_contains($errorMessage, 'timeout') ||
                                 str_contains($errorMessage, 'refused');

       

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
