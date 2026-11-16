<?php

namespace Tests\Feature\Message;

use App\Enums\MessageCategory;
use App\Models\MsgMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * PUT /api/v1/messages/read-all（接口文档 02 §4.1.8）。
 */
class MessageReadAllTest extends TestCase
{
    use DatabaseTransactions;

    private const URI = '/api/v1/messages/read-all';

    public function test_marks_all_unread_messages_as_read(): void
    {
        $user = User::factory()->create();
        $headers = $this->authHeadersFor($user);

        MsgMessage::factory()->receiver($user->id)->create([
            'category' => MessageCategory::WARNING->value,
        ]);
        MsgMessage::factory()->receiver($user->id)->create([
            'category' => MessageCategory::WARNING->value,
        ]);
        MsgMessage::factory()->receiver($user->id)->create([
            'category' => MessageCategory::SYSTEM->value,
        ]);
        MsgMessage::factory()->receiver($user->id)->read()->create();

        $response = $this->putJson(self::URI, [], $headers);

        $response->assertStatus(200);
        $response->assertJsonPath('data.unreadCount', 0);
        $response->assertJsonPath('data.categoryUnread.WARNING', 0);
        $response->assertJsonPath('data.categoryUnread.CONSULTATION', 0);
        $response->assertJsonPath('data.categoryUnread.SYSTEM', 0);
        $response->assertJsonPath('data.categoryUnread.TASK', 0);
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/',
            $response->json('data.updatedAt')
        );

        $this->assertSame(0, MsgMessage::query()
            ->where('receiver_id', $user->id)
            ->whereNull('read_at')
            ->count());
    }

    public function test_category_filter_only_marks_that_category(): void
    {
        $user = User::factory()->create();
        $headers = $this->authHeadersFor($user);

        MsgMessage::factory()->receiver($user->id)->create([
            'category' => MessageCategory::WARNING->value,
        ]);
        $system = MsgMessage::factory()->receiver($user->id)->create([
            'category' => MessageCategory::SYSTEM->value,
        ]);

        $response = $this->putJson(self::URI.'?category=WARNING', [], $headers);

        $response->assertStatus(200);
        $response->assertJsonPath('data.unreadCount', 1);
        $response->assertJsonPath('data.categoryUnread.WARNING', 0);
        $response->assertJsonPath('data.categoryUnread.SYSTEM', 1);

        $this->assertNull($system->fresh()->read_at);
    }

    public function test_invalid_category_fails_validation(): void
    {
        $response = $this->putJson(self::URI.'?category=UNKNOWN', [], $this->authHeaders());

        $response->assertStatus(422);
        $response->assertJsonPath('code', 10001);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $this->putJson(self::URI)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }
}
