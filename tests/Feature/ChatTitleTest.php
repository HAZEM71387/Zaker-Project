<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Chat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatTitleTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_creation_with_optional_title(): void
    {
        $user = User::factory()->create();

        // Test creation without title
        $response = $this->actingAs($user)->postJson('/api/chats', []);
        $response->assertStatus(201);
        $this->assertNull($response->json('chat.title'));

        // Test creation with title
        $response = $this->actingAs($user)->postJson('/api/chats', ['title' => 'Custom Title']);
        $response->assertStatus(201);
        $this->assertEquals('Custom Title', $response->json('chat.title'));
    }

    public function test_chat_title_generated_from_first_message(): void
    {
        $user = User::factory()->create();
        $chat = Chat::create(['user_id' => $user->id]);

        $this->assertNull($chat->title);

        $response = $this->actingAs($user)->postJson("/api/chats/{$chat->id}/messages", [
            'type' => 1,
            'text' => 'This is a long message with many words'
        ]);

        $response->assertStatus(201);
        
        $chat->refresh();
        // First 3 words of "This is a long message with many words" is "This is a"
        $this->assertEquals('This is a', $chat->title);
    }

    public function test_chat_title_not_overwritten_if_already_exists(): void
    {
        $user = User::factory()->create();
        $chat = Chat::create(['user_id' => $user->id, 'title' => 'Existing Title']);

        $response = $this->actingAs($user)->postJson("/api/chats/{$chat->id}/messages", [
            'type' => 1,
            'text' => 'New message content here'
        ]);

        $response->assertStatus(201);
        
        $chat->refresh();
        $this->assertEquals('Existing Title', $chat->title);
    }
}
