<?php

namespace App\Enums\Ems;

use App\Enums\Concerns\EnumHelpers;

/**
 * 急救事件状态（ems_event.status）。
 *
 * 接口文档 4.1.1：ACCEPTED / DISPATCHED / ON_SCENE / TRANSPORTING / ARRIVED / CLOSED。
 * 不设草稿态，状态只能通过动作接口推进，禁止任意赋值。
 */
enum EventStatus: string
{
    use EnumHelpers;

    case ACCEPTED = 'ACCEPTED';
    case DISPATCHED = 'DISPATCHED';
    case ON_SCENE = 'ON_SCENE';
    case TRANSPORTING = 'TRANSPORTING';
    case ARRIVED = 'ARRIVED';
    case CLOSED = 'CLOSED';

    public function label(): string
    {
        return match ($this) {
            self::ACCEPTED => '已接警',
            self::DISPATCHED => '已出车',
            self::ON_SCENE => '已到场',
            self::TRANSPORTING => '转运中',
            self::ARRIVED => '已到院',
            self::CLOSED => '已关闭',
        };
    }

    /**
     * 是否仍处于进行中（未关闭）。
     */
    public function isActive(): bool
    {
        return $this !== self::CLOSED;
    }
}
