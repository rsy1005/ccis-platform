<?php

namespace Tests\Feature\Message;

use App\Enums\MessageCategory;
use App\Models\MsgMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/messages/unread-count（接口文档 02 §4.1.9）。
 */
class MessageUnreadCountTest extends TestCase
{
    use DatabaseTransactions;

    private const URI = '/api/v1/messages/unread-count';

    public function test_unauthenticated_request_is_rejected(): void
    {
        $this->getJson(self::URI)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_counts_unread_messages_by_category(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        MsgMessage::factory()->receiver($user->id)->count(2)->create([
            'category' => MessageCategory::WARNING->value,
        ]);
        MsgMessage::factory()->receiver($user->id)->create([
            'category' => MessageCategory::CONSULTATION->value,
        ]);
        MsgMessage::factory()->receiver($user->id)->read()->create();
        MsgMessage::factory()->receiver($other->id)->create([
            'category' => MessageCategory::SYSTEM->value,
        ]);

        $response = $this->getJson(self::URI, $this->authHeadersFor($user));

        $response->assertStatus(200);
        $response->assertJsonPath('data.unreadCount', 3);
        $response->assertJsonPath('data.categoryUnread.WARNING', 2);
        $response->assertJsonPath('data.categoryUnread.CONSULTATION', 1);
        $response->assertJsonPath('data.categoryUnread.SYSTEM', 0);
        $response->assertJsonPath('data.categoryUnread.TASK', 0);
    }

    public function test_empty_inbox_returns_zero_for_all_categories(): void
    {
        $response = $this->getJson(self::URI, $this->authHeaders());

        $response->assertStatus(200);
        $response->assertJsonPath('data.unreadCount', 0);
        $response->assertJsonPath('data.categoryUnread.WARNING', 0);
        $response->assertJsonPath('data.categoryUnread.CONSULTATION', 0);
        $response->assertJsonPath('data.categoryUnread.SYSTEM', 0);
        $response->assertJsonPath('data.categoryUnread.TASK', 0);
    }
}
