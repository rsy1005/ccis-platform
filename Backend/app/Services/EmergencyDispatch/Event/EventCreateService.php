<?php

namespace App\Services\EmergencyDispatch\Event;

use App\Enums\Ems\EventStatus;
use App\Enums\Ems\RiskLevel;
use App\Enums\Ems\SyncStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\EmsEvent;
use App\Models\PatPatient;
use App\Services\EmergencyDispatch\Support\CodeGenerator;
use App\Services\EmergencyDispatch\Support\EventTimelineWriter;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 接警建档（POST /api/v1/events）。
 *
 * 只创建事件与患者绑定关系，初始状态 ACCEPTED；
 * 不写诊断、病史、体征等临床数据（那些属于患者主档与病历域）。
 */
class EventCreateService
{
    public function __construct(private readonly EventTimelineWriter $timeline) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function create(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $patient = $this->patient($data['patientId'] ?? null);
            $now = now();

            $event = EmsEvent::query()->create([
                'event_no' => CodeGenerator::eventNo(),
                'status' => EventStatus::ACCEPTED->value,
                'risk_level' => RiskLevel::MEDIUM->value,
                'source' => $data['source'],
                'patient_id' => $patient?->id,
                'call_time' => $now,
                'occurred_at' => $now,
                'sync_status' => SyncStatus::NONE->value,
                'version' => 0,
                'created_by' => RequestContext::userId(),
                'updated_by' => RequestContext::userId(),
            ]);

            $this->timeline->record($event, 'CREATE', null, EventStatus::ACCEPTED, '接警建档');
            Log::channel('business')->info('急救事件接警建档', [
                'event_id' => $event->id,
                'event_no' => $event->event_no,
                'patient_id' => $event->patient_id,
            ]);

            $patientType = $patient?->patient_type ?: ($data['patientType'] ?: 'FORMAL');

            return [
                'id' => (string) $event->id,
                'eventNo' => $event->event_no,
                'status' => $event->status,
                'riskLevel' => $event->risk_level,
                'source' => $event->source,
                'patientId' => $event->patient_id === null ? null : (string) $event->patient_id,
                'patientType' => $patientType,
                'callTime' => $event->call_time?->format('Y-m-d H:i:s'),
                'occurredAt' => $event->occurred_at?->format('Y-m-d H:i:s'),
                'version' => (int) $event->version,
                'createdAt' => $event->created_at?->format('Y-m-d H:i:s'),
            ];
        });
    }

    private function patient(int|string|null $patientId): ?PatPatient
    {
        if ($patientId === null) {
            return null;
        }

        $patient = PatPatient::query()->find($patientId);

        if ($patient === null) {
            throw new BusinessException('绑定的患者不存在', ResponseCode::DATA_NOT_FOUND);
        }

        return $patient;
    }
}
