<?php

namespace App\Services\Consultation;

use App\Enums\Consultation\AssignmentStatus;
use App\Enums\Consultation\ConsultationStatus;
use App\Enums\Consultation\MediaMode;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\User;
use App\Services\Consultation\Room\RoomClientInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 修改会诊单（接口文档 4.3.4）。
 *
 * 可改范围：仅 status=WAITING（尚未接诊）的会诊单；
 * 字段白名单：目标机构 / 目标科室 / 指定医生 / 标题 / 备注。
 *
 * 并发保护：事务 + lockForUpdate + version 校验。
 * 校验与写入在同一把行锁内完成，A、B 并发改同一 version 时后到者必拿到
 * 已被改过的 version，返回 409 而不是静默覆盖。
 *
 * 字段语义：目标三字段只写「本次显式传入」的（未传沿用原值、显式 null 显式清空，
 * 细则见 ConsultationUpdateTargetResolver）；标题与备注传 null 视为未传，不清空标题。
 *
 * 变更目标医生需重建外部房间：先结束旧房间，再按同一 consultNo 重新建房，
 * 房间字段仍由会诊室直写，主系统只读。重建在事务之外执行（HTTP 不进事务）。
 */
class ConsultationUpdateService
{
    public function __construct(
        private readonly ConsultationUpdateTargetResolver $targetResolver,
        private readonly RoomClientInterface $roomClient,
        private readonly ConsultationTimelineWriter $timeline,
    ) {}

    /**
     * @param  array<string, mixed>  $input  已过校验的入参（snake_case，保留键存在性）
     * @return array<string, mixed>
     */
    public function update(int $id, array $input, User $operator): array
    {
        $result = DB::transaction(function () use ($id, $input, $operator): array {
            $consultation = CstConsultation::query()->lockForUpdate()->find($id);

            if ($consultation === null) {
                throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
            }

            $this->assertUpdatable($consultation, (int) $input['version']);

            $changes = $this->targetResolver->resolve($consultation, $input);

            $this->applyChanges($consultation, $changes, $input, $operator);

            return [
                'consultation' => $consultation,
                'doctorChanged' => $changes['doctorChanged'],
            ];
        });

        $consultation = $result['consultation'];
        $consultation->load(['applicant:id,name']);

        if ($result['doctorChanged']) {
            $this->rebuildRoom($consultation);
            $consultation->refresh();
        }

        Log::channel('business')->info('会诊单已修改', [
            'consultation_id' => $consultation->id,
            'consult_no' => $consultation->consult_no,
            'doctor_changed' => $result['doctorChanged'],
        ]);

        return $this->payload($consultation);
    }

    /**
     * 校验可改性与乐观锁。
     */
    private function assertUpdatable(CstConsultation $consultation, int $version): void
    {
        if ($consultation->status !== ConsultationStatus::WAITING->value) {
            throw new BusinessException(
                '仅待接诊的会诊单可修改',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                409
            );
        }

        if ($consultation->assignment_status === AssignmentStatus::TRANSFERRING->value) {
            throw new BusinessException(
                '转交待确认期间不允许修改会诊单',
                ResponseCode::HANDOVER_PENDING,
                null,
                409
            );
        }

        if ($version !== (int) $consultation->version) {
            throw new BusinessException(
                '数据已被他人修改，请刷新后重试',
                ResponseCode::DATA_VERSION_CONFLICT,
                null,
                409
            );
        }
    }

    /**
     * 落库变更：只写本次显式传入的字段，未传的字段一律保持原值。
     *
     * @param  array<string, mixed>  $changes
     * @param  array<string, mixed>  $input
     */
    private function applyChanges(CstConsultation $consultation, array $changes, array $input, User $operator): void
    {
        if ($changes['targetChanged']) {
            $consultation->target_org_id = $changes['orgId'];
            $consultation->target_dept_id = $changes['deptId'];
            $consultation->target_doctor_id = $changes['doctorId'];
            $consultation->queue_id = $changes['queue']?->id;
            $consultation->sla_deadline = $changes['slaDeadline'];
        }

        if (isset($input['title']) && $input['title'] !== null) {
            $consultation->title = $input['title'];
        }

        if (isset($input['remark']) && $input['remark'] !== null) {
            $consultation->remark = $input['remark'];
        }

        $consultation->version = (int) $consultation->version + 1;
        $consultation->updated_by = (int) $operator->id;
        $consultation->save();

        $this->timeline->record(
            $consultation,
            'NOTE',
            $consultation->status,
            $consultation->status,
            '修改会诊单',
            $operator
        );
    }

    /**
     * 重建外部房间：结束旧房间 → 按同一 consultNo 重新建房。
     *
     * 失败不回滚业务修改，只置 PLACEHOLDER + rtc_sync_status=2 待重试。
     */
    private function rebuildRoom(CstConsultation $consultation): void
    {
        $sessionId = $consultation->rtc_session_id;

        if ($sessionId !== null && $sessionId !== '') {
            $closed = $this->roomClient->deleteRoom($sessionId);

            if (($closed['ok'] ?? false) !== true) {
                Log::channel('business')->warning('会诊修改时结束旧房间失败，仍继续建房', [
                    'consultation_id' => $consultation->id,
                    'session_id' => $sessionId,
                    'reason' => $closed['error'] ?? null,
                ]);
            }
        }

        $applicant = $consultation->applicant;
        $room = $this->roomClient->createRoom(
            (string) $consultation->consult_no,
            (string) ($applicant?->id ?? $consultation->applicant_id),
            (string) ($applicant?->name ?? ''),
            (string) $consultation->title
        );

        if (($room['ok'] ?? false) !== true) {
            $consultation->forceFill([
                'media_mode' => MediaMode::PLACEHOLDER->value,
                'rtc_sync_status' => 2,
            ])->save();

            Log::channel('business')->warning('会诊修改后音视频未就绪', [
                'consultation_id' => $consultation->id,
                'consult_no' => $consultation->consult_no,
                'reason' => $room['error'] ?? null,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(CstConsultation $consultation): array
    {
        return [
            'id' => (string) $consultation->id,
            'consultNo' => $consultation->consult_no,
            'title' => $consultation->title,
            'status' => $consultation->status,
            'targetOrgId' => $this->idString($consultation->target_org_id),
            'targetDeptId' => $this->idString($consultation->target_dept_id),
            'targetDoctorId' => $this->idString($consultation->target_doctor_id),
            'remark' => $consultation->remark,
            'version' => (int) $consultation->version,
            'updatedAt' => optional($consultation->updated_at)->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * ID 一律按字符串返回（bigint 超过 JS 安全整数会丢精度）。
     */
    private function idString(mixed $value): ?string
    {
        return $value === null || $value === '' ? null : (string) $value;
    }
}
