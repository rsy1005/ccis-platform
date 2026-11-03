<?php

namespace App\Services\EmergencyDispatch\Event;

use App\Enums\Ems\EventStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\EmsEvent;
use App\Services\EmergencyDispatch\Support\EventTimelineWriter;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;

/**
 * 事件信息修改（PUT /api/v1/events/{id}）。
 *
 * 字段白名单：riskLevel / targetOrgId / chiefComplaint / sceneNote；
 * 事件号、创建人、创建时间、状态与患者临床字段不可修改。
 */
class EventUpdateService
{
    /** 请求字段 => 表字段白名单 */
    private const FIELDS = [
        'riskLevel' => 'risk_level',
        'targetOrgId' => 'target_org_id',
        'chiefComplaint' => 'chief_complaint',
        'sceneNote' => 'scene_note',
    ];

    public function __construct(private readonly EventTimelineWriter $timeline) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function update(int|string $id, array $data): array
    {
        return DB::transaction(function () use ($id, $data): array {
            $event = EmsEvent::query()->lockForUpdate()->find($id);

            if ($event === null) {
                throw new BusinessException('急救事件不存在', ResponseCode::DATA_NOT_FOUND);
            }

            if ($event->status === EventStatus::CLOSED->value) {
                throw new BusinessException('事件已关闭，不允许修改', ResponseCode::BUSINESS_STATE_FORBIDDEN);
            }

            if ((int) $data['version'] !== (int) $event->version) {
                throw new BusinessException('数据已被他人修改，请刷新后重试', ResponseCode::DATA_VERSION_CONFLICT);
            }

            $changed = $this->apply($event, $data);

            $event->version = (int) $event->version + 1;
            $event->updated_by = RequestContext::userId();
            $event->save();

            if ($changed !== []) {
                $this->timeline->record($event, 'UPDATE', null, null, '修改事件信息：'.implode(',', $changed));
            }

            return [
                'id' => (string) $event->id,
                'eventNo' => $event->event_no,
                'status' => $event->status,
                'riskLevel' => $event->risk_level,
                'targetOrgId' => $event->target_org_id === null ? null : (string) $event->target_org_id,
                'chiefComplaint' => $event->chief_complaint,
                'sceneNote' => $event->scene_note,
                'version' => (int) $event->version,
                'updatedAt' => $event->updated_at?->format('Y-m-d H:i:s'),
            ];
        });
    }

    /**
     * 按白名单写入变更字段，返回实际变更的表字段名。
     *
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    private function apply(EmsEvent $event, array $data): array
    {
        $changed = [];

        foreach (self::FIELDS as $key => $column) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $event->{$column} = $key === 'targetOrgId' && $data[$key] !== null
                ? (int) $data[$key]
                : $data[$key];
            $changed[] = $column;
        }

        return $changed;
    }
}
