<?php

namespace App\Enums\Ems;

use App\Enums\Concerns\EnumHelpers;

/**
 * 急救事件状态推进动作（POST /api/v1/events/{id}/status）。
 *
 * 每个动作只映射到一个目标状态，来源状态由状态机校验，
 * 从根上杜绝「请求里随便传 status」。
 */
enum EventAction: string
{
    use EnumHelpers;

    case ACCEPT = 'ACCEPT';
    case DISPATCH = 'DISPATCH';
    case ARRIVE_SCENE = 'ARRIVE_SCENE';
    case START_TRANSPORT = 'START_TRANSPORT';
    case ARRIVE_HOSPITAL = 'ARRIVE_HOSPITAL';
    case CLOSE = 'CLOSE';

    public function label(): string
    {
        return match ($this) {
            self::ACCEPT => '接警',
            self::DISPATCH => '出车',
            self::ARRIVE_SCENE => '到场',
            self::START_TRANSPORT => '转运',
            self::ARRIVE_HOSPITAL => '到院',
            self::CLOSE => '关闭',
        };
    }

    public function targetStatus(): EventStatus
    {
        return match ($this) {
            self::ACCEPT => EventStatus::ACCEPTED,
            self::DISPATCH => EventStatus::DISPATCHED,
            self::ARRIVE_SCENE => EventStatus::ON_SCENE,
            self::START_TRANSPORT => EventStatus::TRANSPORTING,
            self::ARRIVE_HOSPITAL => EventStatus::ARRIVED,
            self::CLOSE => EventStatus::CLOSED,
        };
    }

    /**
     * 当前状态是否允许执行本动作。
     */
    public function allowedFrom(EventStatus $current): bool
    {
        return match ($this) {
            self::ACCEPT => $current === EventStatus::ACCEPTED,
            self::DISPATCH => $current === EventStatus::ACCEPTED,
            self::ARRIVE_SCENE => $current === EventStatus::DISPATCHED,
            self::START_TRANSPORT => $current === EventStatus::ON_SCENE,
            self::ARRIVE_HOSPITAL => $current === EventStatus::TRANSPORTING,
            self::CLOSE => $current !== EventStatus::CLOSED,
        };
    }

    /**
     * 联动写入调度任务的节点编码（ems_dispatch_node.node）。
     */
    public function dispatchNode(): string
    {
        return match ($this) {
            self::ACCEPT => 'ACCEPT',
            self::DISPATCH => 'DISPATCH',
            self::ARRIVE_SCENE => 'ARRIVE_SCENE',
            self::START_TRANSPORT => 'START_TRANSPORT',
            self::ARRIVE_HOSPITAL => 'ARRIVE_HOSPITAL',
            self::CLOSE => 'COMPLETE',
        };
    }
}
