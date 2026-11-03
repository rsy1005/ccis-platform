<?php

namespace App\Services\EmergencyDispatch\Support;

use App\Enums\Ems\EventStatus;
use App\Models\BizTimeline;
use App\Models\EmsEvent;
use App\Support\Context\RequestContext;

/**
 * 急救事件时间线写入。
 *
 * 所有状态推进、信息修改、作废动作都必须留痕；
 * 操作人取当前上下文快照，人员后续改名/停用仍可追溯。
 */
class EventTimelineWriter
{
    public function record(
        EmsEvent $event,
        string $action,
        ?EventStatus $from = null,
        ?EventStatus $to = null,
        ?string $content = null,
    ): void {
        BizTimeline::create([
            'owner_type' => 'EMS_EVENT',
            'owner_id' => $event->id,
            'patient_id' => $event->patient_id,
            'org_id' => $event->target_org_id,
            'action' => $action,
            'from_status' => $from?->value,
            'to_status' => $to?->value,
            'content' => $content,
            'operator_id' => RequestContext::userId(),
            'operator_name' => RequestContext::username(),
            'occurred_at' => now(),
            'created_at' => now(),
        ]);
    }
}
