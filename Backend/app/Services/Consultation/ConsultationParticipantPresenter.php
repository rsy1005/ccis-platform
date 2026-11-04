<?php

namespace App\Services\Consultation;

use App\Models\CstParticipant;

/**
 * 会诊参与人响应组装（接口文档 4.3.10 / 4.3.11）。
 *
 * 参与人姓名/机构/角色名称优先取表内快照；快照为空时按角色码兜底名称。
 * 会诊室是入离会时间与在线态的唯一写入方，这里只读。
 */
class ConsultationParticipantPresenter
{
    /**
     * 参与角色名称兜底（role_name 快照为空时使用）。
     */
    private const ROLE_NAMES = [
        1 => '申请人',
        2 => '接诊',
        3 => '参与方',
    ];

    /**
     * @return array<string, mixed>
     */
    public function present(CstParticipant $participant): array
    {
        $role = (int) $participant->role;

        return [
            'id' => (string) $participant->id,
            'consultationId' => (string) $participant->consultation_id,
            'userId' => $participant->user_id === null ? null : (string) $participant->user_id,
            'name' => $participant->name,
            'orgName' => $participant->org_name,
            'role' => $role,
            'roleName' => $this->roleName($role, $participant->role_name),
            'joinAt' => $this->datetime($participant->join_at),
            'leaveAt' => $this->datetime($participant->leave_at),
            'online' => (bool) $participant->online,
            'source' => $participant->source,
            'phone' => $participant->phone,
            'createdAt' => $this->datetime($participant->created_at),
        ];
    }

    /**
     * 角色名称：优先取快照，为空按角色码兜底（车辆会诊状态接口共用）。
     */
    public function roleName(int $role, ?string $snapshot = null): ?string
    {
        $snapshot = trim((string) $snapshot);

        return $snapshot !== '' ? $snapshot : (self::ROLE_NAMES[$role] ?? null);
    }

    private function datetime(mixed $value): ?string
    {
        return $value === null ? null : $value->format('Y-m-d H:i:s');
    }
}
