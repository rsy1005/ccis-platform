<?php

namespace App\Services\EmergencyDispatch\Event;

use App\Enums\Ems\EventStatus;
use App\Enums\Ems\EventSource;
use App\Enums\Ems\SyncStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\EmsEvent;
use App\Services\EmergencyDispatch\Support\CodeGenerator;
use App\Services\EmergencyDispatch\Support\EventTimelineWriter;
use App\Support\Context\RequestContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 手动新增急救事件（POST /api/v1/events/manual，接口文档 06 §4.3.1）。
 *
 * 用于「只报事件不派车」：只落事件，初始 ACCEPTED，不建调度任务；
 * source 固定 MANUAL，callTime 保持为空，时间线只写「事件创建」。
 */
class ManualEventCreateService
{
    public function __construct(private readonly EventTimelineWriter $timeline) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function create(array $data): array
    {
        $occurredAt = Carbon::createFromFormat('Y-m-d H:i:s', $data['occurredAt']);

        if ($occurredAt->gt(now())) {
            throw new BusinessException('事发时间不得晚于当前时间', ResponseCode::PARAM_ILLEGAL, null, 422);
        }

        return DB::transaction(function () use ($data, $occurredAt): array {
            $this->assertExtTaskNoUnique($data['extTaskNo']);

            $event = EmsEvent::query()->create([
                'event_no' => CodeGenerator::eventNo(),
                'status' => EventStatus::ACCEPTED->value,
                'risk_level' => $data['riskLevel'],
                'chief_complaint' => $data['chiefComplaint'],
                'address' => $data['address'] ?? null,
                'occurred_at' => $occurredAt,
                'call_time' => null,
                'target_org_id' => $data['targetOrgId'] ?? null,
                'source' => EventSource::MANUAL->value,
                'ext_task_no' => $data['extTaskNo'],
                'sync_status' => SyncStatus::NONE->value,
                'version' => 0,
                'created_by' => RequestContext::userId(),
                'updated_by' => RequestContext::userId(),
            ]);

            $this->timeline->record($event, 'CREATE', null, EventStatus::ACCEPTED, '手动新增急救事件');

            Log::channel('business')->info('手动新增急救事件', [
                'event_id' => $event->id,
                'event_no' => $event->event_no,
                'ext_task_no' => $event->ext_task_no,
            ]);

            return $this->payload($event);
        });
    }

    /**
     * 120 任务号（机构内）唯一，重复登记直接拒绝，避免事件重复入库。
     */
    private function assertExtTaskNoUnique(string $extTaskNo): void
    {
        $exists = EmsEvent::query()
            ->where('ext_task_no', $extTaskNo)
            ->exists();

        if ($exists) {
            throw new BusinessException(
                "120 任务号 {$extTaskNo} 已登记，请勿重复创建事件",
                ResponseCode::DATA_DUPLICATED,
                null,
                409
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(EmsEvent $event): array
    {
        $event->loadMissing('targetOrg');

        return [
            'id' => (string) $event->id,
            'eventNo' => $event->event_no,
            'status' => $event->status,
            'source' => $event->source,
            'extTaskNo' => $event->ext_task_no,
            'riskLevel' => $event->risk_level,
            'chiefComplaint' => $event->chief_complaint,
            'address' => $event->address,
            'targetOrgId' => $event->target_org_id === null ? null : (string) $event->target_org_id,
            'targetOrgName' => $event->targetOrg?->name,
            'occurredAt' => $event->occurred_at?->format('Y-m-d H:i:s'),
            'callTime' => $event->call_time?->format('Y-m-d H:i:s'),
            'patientId' => null,
            'version' => (int) $event->version,
            'createdAt' => $event->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
