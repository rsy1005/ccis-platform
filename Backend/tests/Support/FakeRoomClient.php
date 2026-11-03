<?php

namespace Tests\Support;

use App\Services\Consultation\Room\RoomClientInterface;

/**
 * 会诊室客户端的测试替身。
 *
 * 测试规范禁止真实网络调用；这里只记录入参并返回约定形状，
 * 成功/失败由用例通过 $ok 显式切换。
 */
class FakeRoomClient implements RoomClientInterface
{
    /** @var array<int, array<string, mixed>> 每次建房的入参 */
    public array $calls = [];

    /** @var array<int, string> 每次结束房间的 sessionId */
    public array $deleted = [];

    public bool $ok = true;

    public ?string $ownerJoinUrl = 'http://localhost:5173/#/join/sess-test?ownerTicket=ticket';

    public string $error = '会诊室连接失败：timeout';

    /**
     * @return array{ok: bool, data: array<string, mixed>, error: ?string}
     */
    public function createRoom(string $consultNo, string $ownerUserId, string $ownerName, ?string $roomName): array
    {
        $this->calls[] = [
            'consultNo' => $consultNo,
            'ownerUserId' => $ownerUserId,
            'ownerName' => $ownerName,
            'roomName' => $roomName,
        ];

        if (! $this->ok) {
            return ['ok' => false, 'data' => [], 'error' => $this->error];
        }

        return [
            'ok' => true,
            'data' => [
                'sessionId' => 'sess-'.$consultNo,
                'roomId' => 'room-'.$consultNo,
                'ownerJoinUrl' => $this->ownerJoinUrl,
            ],
            'error' => null,
        ];
    }

    /**
     * @return array{ok: bool, data: array<string, mixed>, error: ?string}
     */
    public function deleteRoom(string $sessionId): array
    {
        $this->deleted[] = $sessionId;

        if (! $this->ok) {
            return ['ok' => false, 'data' => [], 'error' => $this->error];
        }

        return ['ok' => true, 'data' => ['sessionId' => $sessionId, 'status' => 'ended'], 'error' => null];
    }
}
