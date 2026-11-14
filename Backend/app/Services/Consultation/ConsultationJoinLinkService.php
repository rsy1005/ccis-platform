<?php

namespace App\Services\Consultation;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\SysDutyQueue;
use App\Models\User;
use App\Services\Consultation\Room\RoomClientInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 获取入会链接（接口文档 4.3.9）。
 *
 * 编排顺序：校验访问权限 → 判定目标人员与入会角色 → 探活房间（404 按同一 consultNo 重建）
 * → 转调会诊室现签逐人链接。主系统不自行签 token，链接不落库。
 *
 * 权限：与 4.3.3 / 4.3.28 共用 ConsultationAccessPolicy。此前这里只校验
 * 「替他人签发」，任何人给自己签都能拿到入会链接 —— 工作区的参与人 403 形同虚设，
 * 绕开工作区直接调本接口即可进会诊室。
 *
 * 房间字段由会诊室直写 cst_consultation，本类只读；重建房间后
 * 本次响应直接使用会诊室返回的 sessionId，不依赖本地回读时机。
 */
class ConsultationJoinLinkService
{
    private const ROLE_OWNER = 'OWNER';

    private const ROLE_GUEST = 'GUEST';

    private const RTC_DEFAULT = 'NOT_CONNECTED';

    public function __construct(
        private readonly RoomClientInterface $roomClient,
        private readonly ConsultationAccessPolicy $accessPolicy,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function link(int $id, ?int $targetUserId, User $operator): array
    {
        $consultation = CstConsultation::query()->find($id);

        if ($consultation === null) {
            throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        $this->accessPolicy->assertCanView($consultation, $operator, '您不是该会诊的参与人，无权获取入会链接');

        $target = $this->resolveTarget($targetUserId, $operator);

        if ((int) $target->id !== (int) $operator->id) {
            $this->assertMaySpecifyOther($consultation, $operator);
        }

        $role = $this->roleFor($consultation, $target);
        $room = $this->ensureSession($consultation, $operator);

        $link = $this->roomClient->createJoinLink(
            $room['sessionId'],
            (string) $target->id,
            $role,
            (string) $target->name
        );

        $joinUrl = $link['data']['joinUrl'] ?? null;

        if (($link['ok'] ?? false) !== true || ! is_string($joinUrl) || $joinUrl === '') {
            throw new BusinessException(
                '会诊室入会链接签发失败，请稍后重试',
                ResponseCode::THIRD_PARTY_TIMEOUT,
                null,
                503
            );
        }

        return [
            'consultationId' => (string) $consultation->id,
            'joinUrl' => $joinUrl,
            'expireAt' => $this->expireAt($link['data']['expireAt'] ?? null),
            'role' => $role,
            'rtcStatus' => $room['rtcStatus'],
        ];
    }

    /**
     * 目标人员：未指定时取当前登录用户。
     */
    private function resolveTarget(?int $targetUserId, User $operator): User
    {
        if ($targetUserId === null || $targetUserId === (int) $operator->id) {
            return $operator;
        }

        $target = User::query()->select(['id', 'name'])->find($targetUserId);

        if ($target === null) {
            throw new BusinessException('目标人员不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        return $target;
    }

    /**
     * 仅房主（申请人 / 接诊医生）或值班队列管理员可指定他人取链接。
     */
    private function assertMaySpecifyOther(CstConsultation $consultation, User $operator): void
    {
        $ownerIds = array_filter([
            $consultation->applicant_id,
            $consultation->accepted_doctor_id,
            $consultation->assignee_id,
        ]);

        if (in_array((int) $operator->id, array_map('intval', $ownerIds), true)) {
            return;
        }

        $queue = $consultation->queue_id === null
            ? null
            : SysDutyQueue::query()->find($consultation->queue_id);

        $adminIds = $queue?->admin_user_ids ?? [];

        if (in_array((int) $operator->id, array_map('intval', $adminIds), true)) {
            return;
        }

        throw new BusinessException(
            '仅房主或队列管理员可为他人获取入会链接',
            ResponseCode::FORBIDDEN,
            null,
            403
        );
    }

    /**
     * 入会角色：只有申请人（会诊发起人）是房主，其余一律受邀专家。
     *
     * 会诊室以 ownerTicket 认领房主（POST /api/rooms/{id}/owner-claim），一个房间
     * 只有一个房主，且会诊室会把房主标注成「申请人」。此前接诊医生也被判成 OWNER，
     * 结果两名用户入会后 invitees 里都显示「申请人」，发起人身份串位、房主归属随
     * 最后入会者漂移（实测：王强入会后再看房间，发起人显示为王强）。
     *
     * 接口文档 4.3.9 的「申请人 / 接诊医生均为 OWNER」与会诊室单房主实现冲突，
     * 以实际会诊室行为为准：接诊医生走受邀专家通道（userId + token），仍可正常
     * 入会与收流，只是不认领房主。
     */
    private function roleFor(CstConsultation $consultation, User $target): string
    {
        $isApplicant = $consultation->applicant_id !== null
            && (int) $target->id === (int) $consultation->applicant_id;

        return $isApplicant ? self::ROLE_OWNER : self::ROLE_GUEST;
    }

    /**
     * 探活房间；本地无房间号或探活 404 时，按同一 consultNo 重建。
     *
     * @return array{sessionId: string, rtcStatus: string}
     */
    private function ensureSession(CstConsultation $consultation, User $operator): array
    {
        $sessionId = $consultation->rtc_session_id;

        if ($sessionId !== null && $sessionId !== '') {
            $probe = $this->roomClient->getRoom($sessionId);

            if (($probe['ok'] ?? false) === true) {
                return [
                    'sessionId' => $sessionId,
                    'rtcStatus' => $this->rtcStatus($probe['data'] ?? [], $consultation->rtc_status),
                ];
            }

            if (($probe['notFound'] ?? false) !== true) {
                $this->logRoomFailure('探活房间失败', $consultation, [
                    'session_id' => $sessionId,
                    'reason' => $probe['error'] ?? null,
                ]);

                throw new BusinessException(
                    '会诊室服务不可用，请稍后重试',
                    ResponseCode::THIRD_PARTY_TIMEOUT,
                    null,
                    503
                );
            }
        }

        return $this->recreateRoom($consultation, $operator);
    }

    /**
     * 按同一 consultNo 重建房间（会诊室按 consultNo 幂等复用）。
     *
     * @return array{sessionId: string, rtcStatus: string}
     */
    private function recreateRoom(CstConsultation $consultation, User $operator): array
    {
        $owner = $consultation->applicant_id === null
            ? $operator
            : (User::query()->select(['id', 'name'])->find($consultation->applicant_id) ?? $operator);

        $room = $this->roomClient->createRoom(
            (string) $consultation->consult_no,
            (string) $owner->id,
            (string) $owner->name,
            (string) $consultation->title
        );

        $sessionId = $room['data']['sessionId'] ?? null;

        if (($room['ok'] ?? false) !== true || ! is_string($sessionId) || $sessionId === '') {
            // 会诊室只回一句笼统的「重建失败」，排查时必须能拿到底层原因
            // （未配置 / 连接超时 / 非 200 及响应体），否则只能靠猜。
            $this->logRoomFailure('重建房间失败', $consultation, [
                'reason' => $room['error'] ?? null,
                'has_session_id' => is_string($sessionId) && $sessionId !== '',
            ]);

            throw new BusinessException(
                '会诊室房间不可用且重建失败，请稍后重试',
                ResponseCode::THIRD_PARTY_TIMEOUT,
                null,
                503
            );
        }

        return [
            'sessionId' => $sessionId,
            'rtcStatus' => $this->rtcStatus($room['data'] ?? [], $consultation->rtc_status),
        ];
    }

    /**
     * 房间状态：优先取会诊室响应，其次取本地只读字段，最后兜底未连接。
     *
     * @param  array<string, mixed>  $data
     */
    private function rtcStatus(array $data, ?string $fallback): string
    {
        $status = $data['rtcStatus'] ?? $data['state'] ?? null;

        if (is_string($status) && $status !== '') {
            return $status;
        }

        return $fallback ?? self::RTC_DEFAULT;
    }

    /**
     * 会诊室交互失败留痕。
     *
     * 接口只回笼统文案，底层原因（未配置 / 超时 / 非 200）必须落日志，
     * 否则 50008 无法定位是哪一环断的。
     *
     * @param  array<string, mixed>  $context
     */
    private function logRoomFailure(string $scene, CstConsultation $consultation, array $context): void
    {
        Log::channel('business')->warning('会诊室交互失败', array_merge([
            'scene' => $scene,
            'consultation_id' => $consultation->id,
            'consult_no' => $consultation->consult_no,
            'base_url' => (string) config('services.teleconsultation.base_url', ''),
        ], $context));
    }

    /**
     * 会诊室返回 ISO-8601，接口统一输出 Y-m-d H:i:s；无法解析时原样返回。
     *
     * 会诊室实际给的是 UTC（`2026-11-13T02:35:26.726699045Z`），不转时区会直接
     * 输出成 02:35，比本地时间早 8 小时，前端「有效期至」会显示成已过期。
     */
    private function expireAt(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)
                ->setTimezone((string) config('app.timezone', 'Asia/Shanghai'))
                ->format('Y-m-d H:i:s');
        } catch (Throwable) {
            return $value;
        }
    }
}
