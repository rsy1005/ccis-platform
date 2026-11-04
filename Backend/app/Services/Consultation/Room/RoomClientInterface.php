<?php

namespace App\Services\Consultation\Room;

/**
 * 会诊室内部接口客户端（接口文档 4.3.29）。
 *
 * 会诊室地址与 X-Service-Token 由部署配置约定；失败不抛异常，
 * 由调用方决定落 PLACEHOLDER 待重试。
 */
interface RoomClientInterface
{
    /**
     * 按 consultNo 创建/复用房间（POST /api/rooms）。
     *
     * @return array{ok: bool, data: array<string, mixed>, error: ?string}
     *                                                                     ok=true 时 data 为会诊室原始响应（裸 JSON），
     *                                                                     ownerJoinUrl 等一次性字段只随本次响应使用，不落库。
     */
    public function createRoom(string $consultNo, string $ownerUserId, string $ownerName, ?string $roomName): array;

    /**
     * 结束房间（DELETE /api/rooms/{sessionId}）。
     *
     * 房间不存在（404）视为已结束，按幂等成功处理；
     * 失败不抛异常，由调用方决定是否降级。
     *
     * @return array{ok: bool, data: array<string, mixed>, error: ?string}
     */
    public function deleteRoom(string $sessionId): array;

    /**
     * 房间探活与状态查询（GET /api/rooms/{sessionId}）。
     *
     * 房间不存在时 notFound=true（HTTP 404），调用方据此按同一 consultNo 重建；
     * 连接失败等其余异常 notFound=false，由调用方决定降级。
     *
     * @return array{ok: bool, notFound: bool, data: array<string, mixed>, error: ?string}
     */
    public function getRoom(string $sessionId): array;

    /**
     * 现签逐人入会链接（POST /api/rooms/{sessionId}/join-link）。
     *
     * 主系统不自行签 token、不持有 HMAC 密钥；链接只随本次响应返回，不落库。
     *
     * @param  string  $role  OWNER 房主 / GUEST 受邀人
     * @return array{ok: bool, data: array<string, mixed>, error: ?string}
     */
    public function createJoinLink(string $sessionId, string $userId, string $role, string $name): array;
}
