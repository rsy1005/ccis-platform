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

    /** @var array<int, string> 每次探活房间的 sessionId */
    public array $probed = [];

    /** @var array<int, array<string, mixed>> 每次现签入会链接的入参 */
    public array $links = [];

    public bool $ok = true;

    /** 单独控制现签入会链接的成败（探活/建房仍可成功） */
    public bool $joinLinkOk = true;

    /** 探活返回 404（房间已被外部重启清空） */
    public bool $probeNotFound = false;

    public ?string $ownerJoinUrl = 'http://localhost:5173/#/join/sess-test?ownerTicket=ticket';

    public ?string $joinUrl = 'http://localhost:5173/#/join/sess-test?userId=101&token=guest';

    public string $expireAt = '2026-10-27T10:15:00+08:00';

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

    /**
     * @return array{ok: bool, notFound: bool, data: array<string, mixed>, error: ?string}
     */
    public function getRoom(string $sessionId): array
    {
        $this->probed[] = $sessionId;

        if ($this->probeNotFound) {
            return ['ok' => false, 'notFound' => true, 'data' => [], 'error' => '房间不存在'];
        }

        if (! $this->ok) {
            return ['ok' => false, 'notFound' => false, 'data' => [], 'error' => $this->error];
        }

        return [
            'ok' => true,
            'notFound' => false,
            'data' => [
                'sessionId' => $sessionId,
                'state' => 'WAITING',
                'rtcStatus' => 'WAITING',
                'roomStatus' => 'ACTIVE',
            ],
            'error' => null,
        ];
    }

    /**
     * @return array{ok: bool, data: array<string, mixed>, error: ?string}
     */
    public function createJoinLink(string $sessionId, string $userId, string $role, string $name): array
    {
        $this->links[] = [
            'sessionId' => $sessionId,
            'userId' => $userId,
            'role' => $role,
            'name' => $name,
        ];

        if (! $this->ok || ! $this->joinLinkOk) {
            return ['ok' => false, 'data' => [], 'error' => $this->error];
        }

        return [
            'ok' => true,
            'data' => [
                'sessionId' => $sessionId,
                'role' => $role,
                'joinUrl' => $this->joinUrl,
                'expireAt' => $this->expireAt,
            ],
            'error' => null,
        ];
    }
}
