<?php

namespace App\Services\DepartmentMonitor;

use App\Enums\InterventionStatus;
use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\MonIntervention;
use App\Models\User;
use App\Support\Concurrency\Lock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 干预记录复评（接口文档 02 §4.2.6）。
 *
 * PENDING → REVIEWED；乐观锁 version 先判冲突（30008/409），
 * 已复评按幂等返回，已归档不可复评（40002/409）。
 */
class DepartmentMonitorInterventionReviewService
{
    /**
     * @return array<string, mixed>
     */
    public function review(string $id, int $version, User $operator): array
    {
        $payload = Lock::run(
            "mon-intervention:{$id}:review",
            (int) config('project.idempotency_ttl', 60),
            fn (): array => DB::transaction(
                fn (): array => $this->apply($id, $version, $operator)
            )
        );

        Log::channel('business')->info('干预记录已复评', [
            'id' => $id,
            'operator_id' => $operator->id,
            'version' => $payload['version'],
        ]);

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function apply(string $id, int $version, User $operator): array
    {
        /** @var MonIntervention|null $record */
        $record = MonIntervention::query()->lockForUpdate()->find($id);

        if ($record === null) {
            throw new BusinessException(
                '干预记录不存在',
                ResponseCode::DATA_NOT_FOUND,
                null,
                404
            );
        }

        $this->assertVersion($record, $version);

        if ($record->status === InterventionStatus::ARCHIVED) {
            throw new BusinessException(
                '记录已归档，不可复评',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                409
            );
        }

        if ($record->status === InterventionStatus::REVIEWED) {
            return $this->payload($record);
        }

        $record->status = InterventionStatus::REVIEWED;
        $record->reviewed_at = now();
        $record->reviewed_by = (int) $operator->id;
        $record->version = (int) $record->version + 1;
        $record->save();

        return $this->payload($record);
    }

    private function assertVersion(MonIntervention $record, int $version): void
    {
        if ($version !== (int) $record->version) {
            throw new BusinessException(
                '记录已被他人更新，请刷新后重试',
                ResponseCode::DATA_VERSION_CONFLICT,
                null,
                409
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(MonIntervention $record): array
    {
        return [
            'id' => (string) $record->id,
            'status' => $record->status?->value,
            'version' => (int) $record->version,
            'reviewedAt' => $record->reviewed_at?->format('Y-m-d H:i:s'),
            'updatedAt' => $record->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}