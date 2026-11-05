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
 * 干预记录归档（接口文档 02 §4.2.7）。
 *
 * 待处理或已复评 → 已归档；乐观锁 version 先判冲突（30008/409），
 * 已归档按幂等返回，不改写数据。
 */
class DepartmentMonitorInterventionArchiveService
{
    public function archive(string $id, int $version, User $operator): void
    {
        Lock::run(
            "mon-intervention:{$id}:archive",
            (int) config('project.idempotency_ttl', 60),
            function () use ($id, $version, $operator): void {
                DB::transaction(
                    fn (): mixed => $this->apply($id, $version, $operator)
                );
            }
        );

        Log::channel('business')->info('干预记录已归档', [
            'id' => $id,
            'operator_id' => $operator->id,
            'version' => $version,
        ]);
    }

    private function apply(string $id, int $version, User $operator): void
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
            return;
        }

        $record->status = InterventionStatus::ARCHIVED;
        $record->archived_at = now();
        $record->version = (int) $record->version + 1;
        $record->save();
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
}