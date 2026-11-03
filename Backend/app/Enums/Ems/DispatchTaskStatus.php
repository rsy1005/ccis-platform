<?php

namespace App\Enums\Ems;

use App\Enums\Concerns\EnumHelpers;

/**
 * 调度任务状态（ems_dispatch_task.status）。
 */
enum DispatchTaskStatus: string
{
    use EnumHelpers;

    case PENDING = 'PENDING';
    case DISPATCHED = 'DISPATCHED';
    case ON_SCENE = 'ON_SCENE';
    case TRANSPORTING = 'TRANSPORTING';
    case ARRIVED = 'ARRIVED';
    case COMPLETED = 'COMPLETED';
    case CANCELLED = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => '待派车',
            self::DISPATCHED => '已派车',
            self::ON_SCENE => '已到场',
            self::TRANSPORTING => '转运中',
            self::ARRIVED => '已到院',
            self::COMPLETED => '已完成',
            self::CANCELLED => '已取消',
        };
    }

    public function isActive(): bool
    {
        return $this !== self::COMPLETED && $this !== self::CANCELLED;
    }

    /**
     * 事件状态推进时，联动调度任务的目标状态。
     */
    public static function fromEventStatus(EventStatus $status): self
    {
        return match ($status) {
            EventStatus::ACCEPTED => self::PENDING,
            EventStatus::DISPATCHED => self::DISPATCHED,
            EventStatus::ON_SCENE => self::ON_SCENE,
            EventStatus::TRANSPORTING => self::TRANSPORTING,
            EventStatus::ARRIVED => self::ARRIVED,
            EventStatus::CLOSED => self::COMPLETED,
        };
    }

    /**
     * 进行中任务状态（车辆占用判定用）。
     *
     * @return array<int, string>
     */
    public static function activeValues(): array
    {
        return [
            self::PENDING->value,
            self::DISPATCHED->value,
            self::ON_SCENE->value,
            self::TRANSPORTING->value,
            self::ARRIVED->value,
        ];
    }
}
