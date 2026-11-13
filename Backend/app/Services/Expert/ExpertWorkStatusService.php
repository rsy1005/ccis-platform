<?php

namespace App\Services\Expert;

use App\Enums\Sys\ExpertWorkStatus;
use App\Models\SysExpert;
use App\Services\Expert\Support\ExpertOperationLogger;
use App\Services\Expert\Support\ExpertPresenter;

/**
 * 切换工作状态（PUT /api/v1/experts/{id}/work-status）。
 *
 * 无入参，服务端按当前值取反：FREE ↔ BUSY。
 */
class ExpertWorkStatusService
{
    public function __construct(
        private readonly ExpertPresenter $presenter,
        private readonly ExpertOperationLogger $logger,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toggle(string $expertId): array
    {
        $expert = SysExpert::query()->findOrFail((int) $expertId);

        $from = ExpertWorkStatus::tryFrom((string) $expert->work_status) ?? ExpertWorkStatus::FREE;
        $to = $from === ExpertWorkStatus::BUSY ? ExpertWorkStatus::FREE : ExpertWorkStatus::BUSY;

        $expert->work_status = $to->value;
        $expert->save();

        $this->logger->record($expert, '切换工作状态', "{$from->label()} → {$to->label()}");

        return $this->presenter->format($expert);
    }
}
