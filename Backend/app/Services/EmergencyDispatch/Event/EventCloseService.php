<?php

namespace App\Services\EmergencyDispatch\Event;

use App\Enums\Ems\EventAction;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\EmsEvent;

/**
 * 事件关闭（POST /api/v1/events/{id}/close）。
 *
 * 复用状态机的 CLOSE 动作：关闭后进入终态，幂等；
 * 关闭后不再允许状态推进与节点上报。
 */
class EventCloseService
{
    public function __construct(private readonly EventStatusService $statusService) {}

    /**
     * @return array<string, mixed>
     */
    public function close(int|string $id): array
    {
        $result = $this->statusService->advance($id, EventAction::CLOSE);

        $event = EmsEvent::query()->find($id);

        if ($event === null) {
            throw new BusinessException('急救事件不存在', ResponseCode::DATA_NOT_FOUND);
        }

        return [
            'id' => $result['id'],
            'eventNo' => $result['eventNo'],
            'status' => $result['status'],
            'closedAt' => $event->closed_at?->format('Y-m-d H:i:s'),
            'version' => (int) $event->version,
            'updatedAt' => $event->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
