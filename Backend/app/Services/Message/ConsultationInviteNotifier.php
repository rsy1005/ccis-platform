<?php

namespace App\Services\Message;

use App\Enums\MessageCategory;
use App\Enums\MessageLevel;
use App\Models\CstConsultation;
use App\Models\User;

/**
 * 会诊场景的站内消息（邀请 / 已接单）。
 *
 * 只负责「说什么、点开去哪」，投递细节（幂等、落库、缓存失效）交给 MessageDispatcher。
 * 两条消息都指向会诊列表并带上会诊 ID，前端据此自动打开详情弹窗。
 *
 * 文案里的标题同时充当库内去重标识，改动标题等于让历史消息不再参与判重，
 * 调整措辞时需同步考虑这一点（少量重复投递可接受，重复轰炸不可接受）。
 */
class ConsultationInviteNotifier
{
    /** 业务类型，与前端「会诊」分类对齐 */
    private const BIZ_TYPE = 'CONSULTATION';

    /** 会诊列表路由，前端在该页读取 query.id 打开详情 */
    private const TARGET_PATH = '/consultations';

    public function __construct(private readonly MessageDispatcher $dispatcher) {}

    /**
     * 发起会诊后邀请指定专家。
     *
     * 未指定专家（进值班队列抢单）时不投递：抢单是「池子」语义，没有确定的接收人。
     */
    public function notifyInvite(CstConsultation $consultation, ?User $doctor): void
    {
        if ($doctor === null) {
            return;
        }

        $applicantName = $this->applicantName($consultation);

        $this->dispatcher->dispatch(
            receiverId: (int) $doctor->id,
            category: MessageCategory::CONSULTATION,
            level: MessageLevel::NONE,
            title: '会诊邀请',
            description: sprintf(
                '%s 邀请您参加会诊 %s（患者：%s），请前往待会诊接单',
                $applicantName,
                (string) $consultation->consult_no,
                $this->patientName($consultation)
            ),
            bizType: self::BIZ_TYPE,
            bizId: (int) $consultation->id,
            targetPath: self::TARGET_PATH,
            targetQuery: ['id' => (string) $consultation->id],
            scene: 'invite',
        );
    }

    /**
     * 接单后通知申请人（接单人自己就是申请人时不投递，避免自我通知）。
     */
    public function notifyAccepted(CstConsultation $consultation, User $assignee): void
    {
        $applicantId = (int) ($consultation->applicant_id ?? 0);

        if ($applicantId === 0 || $applicantId === (int) $assignee->id) {
            return;
        }

        $this->dispatcher->dispatch(
            receiverId: $applicantId,
            category: MessageCategory::CONSULTATION,
            level: MessageLevel::NONE,
            title: '会诊已接单',
            description: sprintf(
                '%s 已接下会诊 %s（患者：%s），可以进入会诊室',
                (string) $assignee->name,
                (string) $consultation->consult_no,
                $this->patientName($consultation)
            ),
            bizType: self::BIZ_TYPE,
            bizId: (int) $consultation->id,
            targetPath: self::TARGET_PATH,
            targetQuery: ['id' => (string) $consultation->id],
            scene: 'accept',
        );
    }

    private function applicantName(CstConsultation $consultation): string
    {
        $name = $consultation->relationLoaded('applicant')
            ? $consultation->applicant?->name
            : $consultation->applicant()->value('name');

        return $name === null || $name === '' ? '会诊发起方' : (string) $name;
    }

    private function patientName(CstConsultation $consultation): string
    {
        $name = $consultation->relationLoaded('patient')
            ? $consultation->patient?->name
            : $consultation->patient()->value('name');

        return $name === null || $name === '' ? '未指定患者' : (string) $name;
    }
}
