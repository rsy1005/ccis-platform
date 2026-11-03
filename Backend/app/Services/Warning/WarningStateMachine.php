<?php

namespace App\Services\Warning;

use App\Enums\WarningAction;
use App\Enums\WarningStatus;

/**
 * 预警处置状态机（接口文档 02 §4.1.4）。
 *
 * 状态流转的唯一真源：详情页的可执行动作列表与动作接口的合法性校验都取这里，
 * 避免两处各写一份 match 后漂移。
 */
class WarningStateMachine
{
    /**
     * 当前状态可执行的动作（返回接口契约的动作码数组）。
     *
     * @return array<int, string>
     */
    public function availableActions(WarningStatus $status): array
    {
        return array_map(
            fn (WarningAction $action): string => $action->value,
            match ($status) {
                WarningStatus::PENDING => [
                    WarningAction::ACKNOWLEDGE,
                    WarningAction::PROCESS,
                    WarningAction::ESCALATE,
                    WarningAction::IGNORE,
                ],
                WarningStatus::PROCESSING => [
                    WarningAction::PROCESS,
                    WarningAction::CLOSE,
                    WarningAction::ESCALATE,
                ],
                WarningStatus::HANDLED, WarningStatus::IGNORED => [],
            }
        );
    }

    /**
     * 动作后的状态；当前状态不允许该动作时返回 null。
     *
     * ESCALATE 只升级严重程度、不改处理状态，故返回原状态。
     */
    public function nextStatus(WarningStatus $from, WarningAction $action): ?WarningStatus
    {
        $allowedFrom = match ($action) {
            WarningAction::ACKNOWLEDGE => [WarningStatus::PENDING],
            WarningAction::PROCESS => [WarningStatus::PENDING, WarningStatus::PROCESSING],
            WarningAction::CLOSE => [WarningStatus::PROCESSING],
            WarningAction::ESCALATE => [WarningStatus::PENDING, WarningStatus::PROCESSING],
            WarningAction::IGNORE => [WarningStatus::PENDING],
        };

        if (! in_array($from, $allowedFrom, true)) {
            return null;
        }

        return match ($action) {
            WarningAction::ACKNOWLEDGE, WarningAction::PROCESS => WarningStatus::PROCESSING,
            WarningAction::CLOSE => WarningStatus::HANDLED,
            WarningAction::IGNORE => WarningStatus::IGNORED,
            WarningAction::ESCALATE => $from,
        };
    }
}
