<?php

namespace App\Services\FiveCenters;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\CtrReceiveConsultation;
use App\Services\Audit\OperationLogService;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 接收会诊动作（接口文档 02 §4.5.4 / §4.5.5）。
 *
 * 状态机：PENDING →(accept)→ PROCESSING →(complete)→ PROCESSED；
 * 均带 version 乐观锁（不匹配 409 / 30008）；
 * 重复接单 / 重复完成按幂等处理：直接返回当前数据、不写审计；
 * PENDING 直接完成按状态不允许（409 / 40002）。
 */
class FiveCentersReceiveConsultationActionService
{
    public function __construct(
        private readonly CenterResolver $resolver,
        private readonly OperationLogService $operationLog,
    ) {}

    /**
     * §4.5.4 接单：PENDING → PROCESSING，记录接诊医生与时间。
     *
     * @return array<string, mixed>
     */
    public function accept(string $code, int $id, int $version): array
    {
        $row = $this->resolveRow($code, $id);

        // 幂等：非待处理状态直接返回当前数据（文档业务规则「重复接单幂等」）
        if ($row->status !== CtrReceiveConsultation::STATUS_PENDING) {
            return $this->format($row);
        }

        $this->assertVersion($row, $version);

        $row = DB::transaction(function () use ($row): CtrReceiveConsultation {
            $row->forceFill([
                'status' => CtrReceiveConsultation::STATUS_PROCESSING,
                'handler_id' => RequestContext::userId(),
                'handler_name' => RequestContext::username(),
                'version' => $row->version + 1,
            ])->save();

            return $row;
        });

        $this->operationLog->record('five_centers', 'receive_consultation.accept', [
            'id' => $row->id,
            'consultNo' => $row->consult_no,
            'fromVersion' => $row->version - 1,
        ]);

        Log::channel('business')->info('接收会诊接单', [
            'trace_id' => RequestContext::traceId(),
            'id' => $row->id,
            'consultNo' => $row->consult_no,
        ]);

        return $this->format($row);
    }

    /**
     * §4.5.5 完成处理：PROCESSING → PROCESSED，处理意见必填。
     *
     * @return array<string, mixed>
     */
    public function complete(string $code, int $id, string $note, int $version): array
    {
        $row = $this->resolveRow($code, $id);

        // 幂等：已处理直接返回当前数据（文档业务规则「重复完成幂等」）
        if ($row->status === CtrReceiveConsultation::STATUS_PROCESSED) {
            return $this->format($row);
        }

        // 待处理不可直接完成，必须先接单
        if ($row->status === CtrReceiveConsultation::STATUS_PENDING) {
            throw new BusinessException(
                '会诊尚未接单，不可直接完成处理',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                null,
                ResponseCode::BUSINESS_STATE_FORBIDDEN->httpStatus()
            );
        }

        $this->assertVersion($row, $version);

        $handledAt = now();
        $row = DB::transaction(function () use ($row, $note, $handledAt): CtrReceiveConsultation {
            $row->forceFill([
                'status' => CtrReceiveConsultation::STATUS_PROCESSED,
                'handled_at' => $handledAt,
                'note' => $note,
                'version' => $row->version + 1,
            ])->save();

            return $row;
        });

        $this->operationLog->record('five_centers', 'receive_consultation.complete', [
            'id' => $row->id,
            'consultNo' => $row->consult_no,
            'fromVersion' => $row->version - 1,
        ]);

        Log::channel('business')->info('接收会诊完成处理', [
            'trace_id' => RequestContext::traceId(),
            'id' => $row->id,
            'consultNo' => $row->consult_no,
        ]);

        return $this->format($row);
    }

    /**
     * 按中心编码 + 会诊 ID 定位记录；跨中心访问按数据不存在（404）报错。
     */
    private function resolveRow(string $code, int $id): CtrReceiveConsultation
    {
        $center = $this->resolver->resolve($code);

        $row = CtrReceiveConsultation::query()
            ->where('id', $id)
            ->where('center_id', $center->id)
            ->first();

        if ($row === null) {
            throw new BusinessException(
                '会诊记录不存在',
                ResponseCode::DATA_NOT_FOUND,
                null,
                ResponseCode::DATA_NOT_FOUND->httpStatus()
            );
        }

        return $row;
    }

    private function assertVersion(CtrReceiveConsultation $row, int $version): void
    {
        if ($row->version !== $version) {
            throw new BusinessException(
                '会诊申请已被他人处理，请刷新后重试',
                ResponseCode::DATA_VERSION_CONFLICT,
                ['currentVersion' => $row->version],
                ResponseCode::DATA_VERSION_CONFLICT->httpStatus()
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function format(CtrReceiveConsultation $row): array
    {
        return [
            'id' => (string) $row->id,
            'consultNo' => $row->consult_no,
            'status' => $row->status,
            'handlerName' => $row->handler_name,
            'handledAt' => $row->handled_at?->format('Y-m-d H:i:s'),
            'note' => $row->note,
            'version' => $row->version,
            'updatedAt' => $row->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
