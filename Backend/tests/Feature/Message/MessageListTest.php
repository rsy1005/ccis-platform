<?php

namespace Tests\Feature\Message;

use App\Enums\MessageCategory;
use App\Models\MsgMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * GET /api/v1/messages（接口文档 02 §4.1.6）。
 */
class MessageListTest extends TestCase
{
    use DatabaseTransactions;

    private const URI = '/api/v1/messages';

    public function test_unauthenticated_request_is_rejected(): void
    {
        $this->getJson(self::URI)
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_list_returns_only_own_messages_with_unread_summary(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $unreadWarning = MsgMessage::factory()->receiver($user->id)->create([
            'category' => MessageCategory::WARNING->value,
            'title' => '血钾危急值预警',
            'created_at' => now()->subMinutes(2),
        ]);
        $readWarning = MsgMessage::factory()->receiver($user->id)->read()->create([
            'category' => MessageCategory::WARNING->value,
            'title' => '复查提醒',
            'created_at' => now()->subMinute(),
        ]);
        $systemUnread = MsgMessage::factory()->receiver($user->id)->create([
            'category' => MessageCategory::SYSTEM->value,
            'title' => '系统维护通知',
            'biz_type' => 'WARNING',
            'biz_id' => 1,
            'target_path' => '/warning/detail/1',
            'target_query' => ['id' => '1'],
            'created_at' => now(),
        ]);
        MsgMessage::factory()->receiver($other->id)->create([
            'category' => MessageCategory::WARNING->value,
        ]);

        $response = $this->getJson(self::URI, $this->authHeadersFor($user));

        $response->assertStatus(200);
        $response->assertJsonPath('data.total', 3);
        $response->assertJsonPath('data.unreadCount', 2);
        $response->assertJsonPath('data.categoryUnread.WARNING', 1);
        $response->assertJsonPath('data.categoryUnread.CONSULTATION', 0);
        $response->assertJsonPath('data.categoryUnread.SYSTEM', 1);
        $response->assertJsonPath('data.categoryUnread.TASK', 0);

        $row = $response->json('data.list.0');
        $this->assertSame((string) $systemUnread->id, $row['id']);
        $this->assertSame('SYSTEM', $row['category']);
        $this->assertSame('II', $row['level']);
        $this->assertSame('系统维护通知', $row['title']);
        $this->assertFalse($row['read']);
        $this->assertNull($row['readAt']);
        $this->assertSame('WARNING', $row['bizType']);
        $this->assertSame('1', $row['bizId']);
        $this->assertSame('/warning/detail/1', $row['targetPath']);
        $this->assertSame(['id' => '1'], $row['targetQuery']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $row['createdAt']);

        $this->assertNotNull($unreadWarning->id);
        $this->assertNotNull($readWarning->id);
    }

    public function test_category_read_and_keyword_filters(): void
    {
        $user = User::factory()->create();
        $headers = $this->authHeadersFor($user);

        MsgMessage::factory()->receiver($user->id)->create([
            'category' => MessageCategory::WARNING->value,
            'title' => '血钾危急值预警',
            'description' => '血钾超出阈值',
        ]);
        MsgMessage::factory()->receiver($user->id)->read()->create([
            'category' => MessageCategory::WARNING->value,
            'title' => '复查提醒',
            'description' => '请按时复查',
        ]);
        MsgMessage::factory()->receiver($user->id)->create([
            'category' => MessageCategory::SYSTEM->value,
            'title' => '系统维护通知',
            'description' => '今晚停机维护',
        ]);

        $category = $this->getJson(self::URI.'?category=WARNING', $headers);
        $category->assertStatus(200);
        $this->assertSame(2, $category->json('data.total'));

        $unread = $this->getJson(self::URI.'?read=false', $headers);
        $unread->assertStatus(200);
        $this->assertSame(2, $unread->json('data.total'));

        $keyword = $this->getJson(self::URI.'?keyword='.urlencode('血钾'), $headers);
        $keyword->assertStatus(200);
        $this->assertSame(1, $keyword->json('data.total'));
    }

    public function test_invalid_filters_and_pagination_fail_validation(): void
    {
        $headers = $this->authHeaders();

        $this->getJson(self::URI.'?category=UNKNOWN', $headers)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);

        $this->getJson(self::URI.'?pageSize=101', $headers)
            ->assertStatus(422)
            ->assertJsonPath('code', 10001);
    }
}
