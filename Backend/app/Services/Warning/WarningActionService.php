<?php

namespace App\Services\Warning;

use App\Enums\ResponseCode;
use App\Enums\WarningAction;
use App\Enums\WarningStatus;
use App\Exceptions\BusinessException;
use App\Http\Requests\Warning\WarningActionRequest;
use App\Models\BizTimeline;
use App\Models\SysAttachment;
use App\Models\User;
use App\Models\WrnWarning;
use App\Services\Audit\OperationLogService;
use App\Support\Concurrency\Lock;
use Illuminate\Support\Facades\DB;

/**
 * 预警处置动作（接口文档 02 §4.1.4）。
 *
 * 同一预警的动作串行执行；version 先判冲突（30008/409），再走状态机
 * （非法流转 40002/409）。CLOSE 重复提交按幂等处理（不再改写数据）。
 */
class WarningActionService
{
    private const ATTACHMENT_BIZ_TYPE = 'WRN_ACTION';

    public function __construct(
        private readonly WarningStateMachine $stateMachine,
        private readonly OperationLogService $audit,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(string $id, WarningActionRequest $request, User $user): array
    {
        $lockKey = "wrn-warning:{$id}:action";
        $lockSeconds = (int) config('project.idempotency_ttl', 60);

        return Lock::run($lockKey, $lockSeconds, function () use ($id, $request, $user): array {
            return DB::transaction(fn (): array => $this->apply($id, $request, $user));
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function apply(string $id, WarningActionRequest $request, User $user): array
    {
        /** @var WrnWarning $warning */
        $warning = WrnWarning::query()->lockForUpdate()->findOrFail($id);
        $action = WarningAction::from((string) $request->input('action'));
        $expectedVersion = (int) $request->input('version');

        if ($expectedVersion !== (int) $warning->version) {
            throw new BusinessException(
                ResponseCode::DATA_VERSION_CONFLICT->msg(),
                ResponseCode::DATA_VERSION_CONFLICT,
                httpStatus: 409
            );
        }

        $fromStatus = $warning->status;
        $toStatus = $fromStatus === null ? null : $this->stateMachine->nextStatus($fromStatus, $action);

        if ($toStatus === null) {
            // 重复闭环：状态已闭环，按幂等返回当前数据，不重复写时间轴
            if ($action === WarningAction::CLOSE && $fromStatus === WarningStatus::HANDLED) {
                return $this->payload($warning, $action);
            }

            throw new BusinessException(
                '当前状态不可执行该动作',
                ResponseCode::BUSINESS_STATE_FORBIDDEN,
                httpStatus: 409
            );
        }

        $warning->status = $toStatus;
        $warning->handler_id = $user->id;
        $warning->handler_name = $user->name;

        if ($action === WarningAction::ESCALATE && $warning->severity !== null) {
            $warning->severity = $warning->severity->escalate() ?? $warning->severity;
        }

        if ($action === WarningAction::CLOSE) {
            $warning->handled_at = now();
        }

        $warning->version = (int) $warning->version + 1;
        $warning->save();

        $this->writeTimeline($warning, $action, $fromStatus, $toStatus, $request, $user);
        $this->writeAttachments($warning, $request, $user);
        $this->recordAudit($action, $warning, $expectedVersion);

        return $this->payload($warning, $action);
    }

    private function writeTimeline(
        WrnWarning $warning,
        WarningAction $action,
        ?WarningStatus $fromStatus,
        WarningStatus $toStatus,
        WarningActionRequest $request,
        User $user
    ): void {
        $content = trim((string) $request->input('content', ''));

        BizTimeline::create([
            'owner_type' => 'WARNING',
            'owner_id' => $warning->id,
            'patient_id' => $warning->patient_id,
            'org_id' => $warning->org_id,
            'action' => $action->value,
            'from_status' => $fromStatus?->value,
            'to_status' => $toStatus->value,
            'content' => $content === '' ? null : $content,
            'operator_id' => $user->id,
            'operator_name' => $user->name,
            'occurred_at' => now(),
            'created_at' => now(),
        ]);
    }

    /**
     * 处置附件只登记 URL；同一预警下重复 URL 不重复入库。
     */
    private function writeAttachments(WrnWarning $warning, WarningActionRequest $request, User $user): void
    {
        $urls = array_values(array_unique((array) $request->input('attachmentUrls', [])));

        foreach ($urls as $url) {
            SysAttachment::firstOrCreate(
                [
                    'biz_type' => self::ATTACHMENT_BIZ_TYPE,
                    'biz_id' => $warning->id,
                    'url' => $url,
                ],
                [
                    'uploader_id' => $user->id,
                    'uploader_name' => $user->name,
                    'created_at' => now(),
                ]
            );
        }
    }

    /**
     * 审计在事务提交后写，避免回滚事务留下脏日志。
     */
    private function recordAudit(WarningAction $action, WrnWarning $warning, int $previousVersion): void
    {
        DB::afterCommit(function () use ($action, $warning, $previousVersion): void {
            $this->audit->record('warning', $action->value, [
                'id' => (string) $warning->id,
                'warningNo' => $warning->warning_no,
                'status' => $warning->status?->value,
                'version' => (int) $warning->version,
                'previousVersion' => $previousVersion,
            ]);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(WrnWarning $warning, WarningAction $action): array
    {
        return [
            'id' => (string) $warning->id,
            'warningNo' => $warning->warning_no,
            'action' => $action->value,
            'status' => $warning->status?->value,
            'handlerName' => $warning->handler_name,
            'handledAt' => $warning->handled_at?->format('Y-m-d H:i:s'),
            'version' => (int) $warning->version,
            'updatedAt' => $warning->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
