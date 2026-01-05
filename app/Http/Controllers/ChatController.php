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
        // Ensure the chat belongs to the authenticated user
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
                    'role' => $message->role,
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
        // Ensure the chat belongs to the authenticated user
        if ($chat->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'type' => ['required', 'integer', 'in:1,2'],
            'text' => ['required', 'string'],
        ]);

        // Store user message
        $message = $chat->messages()->create([
            'role' => 'user',
            'content' => $validated['text'],
            'from_user' => true,
        ]);

        // Set chat title if empty (using first 3 words of the message)
        if (empty($chat->title)) {
            $chat->title = Str::words($validated['text'], 3, '');
            $chat->save();
        }

        $response = [
            'data' => [
                'id' => $message->id,
                'content' => $message->content,
                'from_user' => $message->from_user,
                'created_at' => $message->created_at->toISOString(),
            ],
        ];

        // Process with AI model
        try {
    $aiService = app(AIModelService::class);
            $aiResult = $aiService->processTextByType($validated['type'], $validated['text']);
            $responseData = $aiResult['raw_response'];

            // Format response content based on type
            $serverResponse = null;
            if ($validated['type'] === 1) {
                // Type 1: {question, answer}
                $serverResponse = [
                    'question' => $responseData['question'] ?? '',
                    'answer' => $responseData['answer'] ?? '',
                ];
            } elseif ($validated['type'] === 2) {
                // Type 2: {summary}
                $serverResponse = [
                    'summary' => $responseData['summary'] ?? '',
                ];
            }

            // Store AI response as a new message (store original text and server response)
            $responseContent = json_encode($serverResponse, JSON_UNESCAPED_UNICODE);
            $aiMessage = $chat->messages()->create([
                'role' => 'assistant',
                'content' => $responseContent,
                'from_user' => false,
            ]);

            // Return server response in the requested format
            $response['server_response'] = [
                'id' => $aiMessage->id,
                'type' => $validated['type'],
                'server_response' => $serverResponse,
                'created_at' => $aiMessage->created_at->toISOString(),
                'from_user' => $aiMessage->from_user,
            ];

} catch (\Exception $e) {
            // Return error response with server_response field (empty/null)
    return response()->json([
                'data' => $response['data'],
                'server_response' => null,
                'error' => $e->getMessage(),
            ], 201);
        }

        return response()->json($response, 201);
    }
}
