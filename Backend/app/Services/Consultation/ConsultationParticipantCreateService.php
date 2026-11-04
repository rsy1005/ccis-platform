<?php

namespace App\Services\Consultation;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CstConsultation;
use App\Models\CstParticipant;
use App\Models\User;
use App\Services\Audit\OperationLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 追加会诊参与人（接口文档 4.3.11）。
 *
 * 只补录 role=3 参与方，source=LOCAL；同一 (consultation_id, user_id, role=3)
 * 只更新姓名/机构/电话快照，不新增行、不改写会诊室已写行的 source。
 * 写服务时间线与操作审计；外部人员不传 userId 时直接新增（user_id 为空）。
 */
class ConsultationParticipantCreateService
{
    private const ROLE_PARTICIPANT = 3;

    private const ROLE_NAME = '参与方';

    public function __construct(
        private readonly ConsultationNameLookup $names,
        private readonly ConsultationTimelineWriter $timeline,
        private readonly ConsultationParticipantPresenter $presenter,
        private readonly OperationLogService $audit,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function create(int $consultationId, ?int $userId, string $name, ?string $phone, User $operator): array
    {
        $participant = DB::transaction(function () use ($consultationId, $userId, $name, $phone, $operator): CstParticipant {
            // 锁会诊单：同一会诊的并发补录串行，避免同人同角色撞唯一索引
            $consultation = CstConsultation::query()->lockForUpdate()->find($consultationId);

            if ($consultation === null) {
                throw new BusinessException('会诊单不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
            }

            $orgName = $this->resolveOrgName($userId);
            $participant = $this->upsert($consultation, $userId, $name, $phone, $orgName);

            $this->timeline->record(
                $consultation,
                'NOTE',
                null,
                null,
                '追加参与人：'.$name,
                $operator
            );

            return $participant;
        });

        $this->audit->record('consultation', 'participant_add', [
            'consultationId' => (string) $consultationId,
            'participantId' => (string) $participant->id,
            'userId' => $userId === null ? null : (string) $userId,
            'name' => $name,
        ]);

        Log::channel('business')->info('会诊参与人已追加', [
            'consultation_id' => $consultationId,
            'participant_id' => $participant->id,
            'user_id' => $userId,
        ]);

        return $this->presenter->present($participant);
    }

    /**
     * 主系统用户必须存在；机构名称取快照，供参与人列表直接展示。
     */
    private function resolveOrgName(?int $userId): ?string
    {
        if ($userId === null) {
            return null;
        }

        $user = User::query()->select(['id', 'org_id'])->find($userId);

        if ($user === null) {
            throw new BusinessException('用户不存在', ResponseCode::DATA_NOT_FOUND, null, 404);
        }

        if ($user->org_id === null) {
            return null;
        }

        return $this->names->organizations([$user->org_id])[(int) $user->org_id] ?? null;
    }

    /**
     * 同 user_id + role=3 已存在则只更新快照；否则新增 LOCAL 行。
     *
     * 已有行的 source 不改写：会诊室写入的行保持 EXTERNAL。
     */
    private function upsert(
        CstConsultation $consultation,
        ?int $userId,
        string $name,
        ?string $phone,
        ?string $orgName
    ): CstParticipant {
        $existing = $userId === null ? null : CstParticipant::query()
            ->where('consultation_id', $consultation->id)
            ->where('user_id', $userId)
            ->where('role', self::ROLE_PARTICIPANT)
            ->first();

        if ($existing !== null) {
            $existing->name = $name;
            $existing->phone = $phone;

            if ($orgName !== null) {
                $existing->org_name = $orgName;
            }

            $existing->save();

            return $existing;
        }

        return CstParticipant::query()->create([
            'consultation_id' => $consultation->id,
            'user_id' => $userId,
            'role' => self::ROLE_PARTICIPANT,
            'role_name' => self::ROLE_NAME,
            'name' => $name,
            'org_name' => $orgName,
            'source' => 'LOCAL',
            'online' => false,
            'phone' => $phone,
        ]);
    }
}
