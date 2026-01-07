<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\Message;
use App\Services\AIModelService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    /**
     * Create a chat with title from text
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
        ]);

        $chat = Chat::create([
            'title' => $validated['title'] ?? null,
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Chat created',
            'chat' => [
                'id' => $chat->id,
                'title' => $chat->title,
                'date' => $chat->created_at->toISOString(),
            ],
        ], 201);
    }

    /**
     * Get all chats for authenticated user
     */
    public function index(Request $request)
    {
        $chats = Chat::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get(['id', 'title', 'created_at'])
            ->map(function ($chat) {
                return [
                    'id' => $chat->id,
                    'title' => $chat->title,
                    'date' => $chat->created_at->toISOString(),
                ];
            });

        return response()->json(['data' => $chats]);
    }

    /**
     * Get messages in chat with pagination
     */
    public function listMessages(Chat $chat, Request $request)
    {
         if ($chat->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $page = $request->input('page', 1);
        $limit = $request->input('limit', 12);

        $messages = $chat->messages()
            ->orderByDesc('created_at')
            ->paginate($limit, ['*'], 'page', $page);

        $formattedMessages = $messages->map(function ($message) {
                return [
                    'id' => $message->id,
                    'content' => $message->content,
                   'from_user' => $message->from_user,
                   'created_at' => $message->created_at->toISOString(),
                ];
            });

        return response()->json([
            'chat' => [
                'id' => $chat->id,
                'title' => $chat->title,
            ],
            'data' => $formattedMessages,
            'page' => $messages->currentPage(),
            'limit' => $limit,
            'total' => $messages->total(),
            'last_page' => $messages->lastPage(),
        ]);
    }

    /**
     * Add message and optionally process with AI model
     */
    public function addMessage(Request $request, Chat $chat)
    {
         set_time_limit(100);
         if ($chat->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $validated = $request->validate([
            'type' => ['required', 'integer', 'in:1,2'],
            'text' => ['required', 'string'],
        ]);
         $message = $chat->messages()->create([
            'role' => 'user',
            'content' => $validated['text'],
            'from_user' => true,
        ]);

         if (empty($chat->title)) {
            $chat->title = Str::words($validated['text'], 3, '');
            $chat->save();
        }

        $response = []; // Initialize an empty response array

        // Process with AI model
        try {
            $aiService = app(AIModelService::class);
            $aiResult = $aiService->processTextByType($validated['type'], $validated['text']);
            $responseData = $aiResult['raw_response'];

            $serverContent = null; // This will hold the content for the AI message
            $responsePayload = null; // This will hold the structure for the 'server_response' key in the final API response

            if ($validated['type'] === 1) {
                $qaPairs = [];
                if (isset($responseData['qa_pairs']) && is_array($responseData['qa_pairs']) && count($responseData['qa_pairs']) > 0) {
                    foreach ($responseData['qa_pairs'] as $qaPair) {
                        $qaPairs[] = [
                            'question' => $qaPair['question'] ?? '',
                            'answer' => $qaPair['answer'] ?? '',
                        ];
                    }
                } else {
                    // Fallback for single question/answer if qa_pairs is not present or empty
                    $qaPairs[] = [
                        'question' => $responseData['question'] ?? '',
                        'answer' => $responseData['answer'] ?? '',
                    ];
                }
                $serverContent = json_encode($qaPairs, JSON_UNESCAPED_UNICODE);
                $responsePayload = $qaPairs; // The server_response key will directly contain the array of QA pairs

            } elseif ($validated['type'] === 2) {
                $summary = [
                    'summary' => $responseData['summary'] ?? '',
                ];
                $serverContent = json_encode($summary, JSON_UNESCAPED_UNICODE);
                $responsePayload = $summary;
            }

            if ($serverContent !== null) {
                $aiMessage = $chat->messages()->create([
                    'role' => 'assistant',
                    'content' => $serverContent,
                    'from_user' => false,
                ]);

                $response['server_response'] = [
                    'id' => $aiMessage->id,
                    'type' => $validated['type'],
                    'server_response' => $responsePayload,
                    'created_at' => $aiMessage->created_at->toISOString(),
                    'from_user' => $aiMessage->from_user,
                ];
            }

        } catch (\Exception $e) {
            $fallbackText = $validated['text'];
            
            $fallbackResponsePayload = null;
            if ($validated['type'] === 1) {
                $fallbackResponsePayload = [['question' => $validated['text'], 'answer' => $fallbackText]];
            } else {
                $fallbackResponsePayload = ['summary' => $fallbackText];
            }

            $fallbackServerContent = json_encode($fallbackResponsePayload, JSON_UNESCAPED_UNICODE);
            $aiMessage = $chat->messages()->create([
                'role' => 'assistant', 
                'content' => $fallbackServerContent,
                'from_user' => false,
            ]);

            $response['server_response'] = [
                'id' => $aiMessage->id,
                'type' => $validated['type'],
                'server_response' => $fallbackResponsePayload,
                'created_at' => $aiMessage->created_at->toISOString(),
                'from_user' => $aiMessage->from_user,
            ];
        }

        return response()->json($response, 201);
    }
}
