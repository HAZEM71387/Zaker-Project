<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\Message;
use App\Services\AIModelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    /**
     * Create a chat with title from text
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'text' => 'required|string|max:1000',
        ]);

        $title = Str::words($validated['text'], 5);

        $chat = Chat::create([
            'title' => $title,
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
     * Get all chats
     */
    public function index()
    {
        $chats = Chat::orderByDesc('created_at')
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
     * Get messages in chat
     */
    public function listMessages(Chat $chat)
    {
        $messages = $chat->messages()
            ->orderBy('created_at')
            ->get(['id', 'role', 'content', 'image_path', 'created_at'])
            ->map(function ($message) {
                return [
                    'id' => $message->id,
                    'role' => $message->role,
                    'content' => $message->content,
                    'image_url' => $message->image_path ? Storage::url($message->image_path) : null,
                    'date' => $message->created_at->toISOString(),
                ];
            });

        return response()->json([
            'chat' => [
                'id' => $chat->id,
                'title' => $chat->title,
            ],
            'data' => $messages,
        ]);
    }

    /**
     * Add message (with optional AI reply)
     */
    public function addMessage(Request $request, Chat $chat)
    {
        \Log::info("Incoming addMessage request", $request->all());

        $validated = $request->validate([
            'role' => ['required', 'in:user,assistant,system'],
            'content' => ['nullable', 'string'],
            'title' => ['nullable', 'string', 'max:255'],
            'model_number' => ['nullable', 'integer', 'in:1,2,3'],
            'image' => ['nullable'],
            'image.base64' => ['nullable', 'string'],
            'image.filename' => ['nullable', 'string', 'max:255'],
        ]);

        if (
            empty($validated['content']) &&
            !$request->hasFile('image') &&
            empty($validated['image']['base64'] ?? null)
        ) {
            return response()->json([
                'message' => 'Either content or image is required.',
            ], 422);
        }

        // ------------------------------
        // 🔥 HANDLE IMAGE UPLOAD
        // ------------------------------

        $imagePath = $this->processImage($request, $validated);

        // ------------------------------
        // 🔥 CREATE USER MESSAGE
        // ------------------------------

        $message = $chat->messages()->create([
            'role' => $validated['role'],
            'content' => $validated['content'] ?? '',
            'image_path' => $imagePath,
        ]);

        // First message → set chat title
        if (empty($chat->title)) {
            $chat->title = $validated['title']
                ?? Str::limit($validated['content'] ?? 'Image message', 80);
            $chat->save();
        }

        $response = [
            'message' => 'Message added',
            'data' => [
                'id' => $message->id,
                'role' => $message->role,
                'content' => $message->content,
                'image_url' => $imagePath ? Storage::url($imagePath) : null,
                'date' => $message->created_at->toISOString(),
            ],
        ];

        // -------------------------------------
        // 🔥 AUTO CALL AI IF USER SENT MESSAGE
        // -------------------------------------
        if ($validated['role'] === 'user') {try {
    $modelNumber = $validated['model_number'] ?? 1;
    $context = $validated['content'] ?? 'Image analysis request';

    $fullImagePath = ($modelNumber === 3 && $imagePath)
        ? Storage::disk('public')->path($imagePath)
        : null;

    $aiService = app(AIModelService::class);
    $aiResult = $aiService->generateQA($modelNumber, $context, $fullImagePath);

    // Extract question and answer
    $aiQuestion = $aiResult['raw_response']['question'] ?? null;
    $aiAnswer   = $aiResult['raw_response']['answer'] ?? null;

    // ====== RETURN ONLY WHAT YOU WANT ======
    return response()->json([
        "ai_question" => $aiQuestion,
        "ai_answer"   => $aiAnswer,
        "model_number"  => $modelNumber
    ], 200);

} catch (\Exception $e) {
    return response()->json([
        "error" => $e->getMessage()
    ], 500);
}


        }

        return response()->json($response, 201);
    }


    // ======================================================================
    // 🔧 IMAGE HANDLING HELPER
    // ======================================================================
    private function processImage(Request $request, array $validated)
    {
        // regular upload
        if ($request->hasFile('image')) {
            return $request->file('image')->store('messages', 'public');
        }

        // base64 upload
        if (isset($validated['image']['base64'])) {
            $base64 = $validated['image']['base64'];
            $extension = 'png';

            if (preg_match('/data:(.*?);base64,/', $base64, $m)) {
                $mime = $m[1];
                $base64 = explode(',', $base64)[1];

                $extension = match ($mime) {
                    'image/jpeg', 'image/jpg' => 'jpg',
                    'image/png' => 'png',
                    'image/gif' => 'gif',
                    'image/webp' => 'webp',
                    default => 'png',
                };
            }

            $decoded = base64_decode($base64, true);

            if (!$decoded) {
                throw new \Exception('Invalid base64 image');
            }

            $filename = ($validated['image']['filename'] ?? Str::uuid()) . "." . $extension;
            $path = "messages/" . $filename;
            Storage::disk('public')->put($path, $decoded);

            return $path;
        }

        return null;
    }
}
