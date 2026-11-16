<?php

namespace Tests\Feature\Message;

use App\Enums\MessageCategory;
use App\Models\MsgMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * PUT /api/v1/messages/{id}/read（接口文档 02 §4.1.7）。
 */
class MessageReadTest extends TestCase
{
    use DatabaseTransactions;

    private const URI = '/api/v1/messages';

    public function test_marks_message_as_read_and_returns_unread_count(): void
    {
        $user = User::factory()->create();
        $message = MsgMessage::factory()->receiver($user->id)->create();
        MsgMessage::factory()->receiver($user->id)->create();

        $response = $this->putJson(
            self::URI.'/'.$message->id.'/read',
            [],
            $this->authHeadersFor($user)
        );

        $response->assertStatus(200);
        $response->assertJsonPath('data.id', (string) $message->id);
        $response->assertJsonPath('data.read', true);
        $response->assertJsonPath('data.unreadCount', 1);
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/',
            $response->json('data.readAt')
        );

        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_marking_read_twice_is_idempotent(): void
    {
        $user = User::factory()->create();
        $readAt = now()->subHours(2)->startOfSecond();
        $message = MsgMessage::factory()->receiver($user->id)->create(['read_at' => $readAt]);
        $headers = $this->authHeadersFor($user);

        $first = $this->putJson(self::URI.'/'.$message->id.'/read', [], $headers);
        $first->assertStatus(200);
        $first->assertJsonPath('data.readAt', $readAt->format('Y-m-d H:i:s'));

        $second = $this->putJson(self::URI.'/'.$message->id.'/read', [], $headers);
        $second->assertStatus(200);
        $second->assertJsonPath('data.readAt', $readAt->format('Y-m-d H:i:s'));
        $second->assertJsonPath('data.unreadCount', 0);
    }

    public function test_cannot_mark_other_users_message(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $message = MsgMessage::factory()->receiver($other->id)->create();

        $response = $this->putJson(
            self::URI.'/'.$message->id.'/read',
            [],
            $this->authHeadersFor($user)
        );

        $response->assertStatus(404);
        $response->assertJsonPath('code', 30001);
        $this->assertNull($message->fresh()->read_at);
    }

    public function test_non_numeric_id_is_not_routed(): void
    {
        $response = $this->putJson(self::URI.'/abc/read', [], $this->authHeaders());

        $response->assertStatus(404);
        $response->assertJsonPath('code', 30001);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $message = MsgMessage::factory()->create([
            'category' => MessageCategory::SYSTEM->value,
        ]);

        $this->putJson(self::URI.'/'.$message->id.'/read')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }
}
