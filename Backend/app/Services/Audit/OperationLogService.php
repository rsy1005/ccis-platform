<?php

namespace App\Services\Audit;

use App\Enums\OperationResult;
use App\Models\SysOperationLog;
use App\Support\Context\RequestContext;
use App\Support\Security\SensitiveData;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 操作日志写入（sys_operation_log）。
 *
 * 设计取舍：
 *   - 同步写、独立 try/catch：审计是合规要求，但审计写失败不能把救治业务带崩，
 *     失败只落 exception 通道，由运维补采；
 *   - 请求参数只存摘要，且统一过 SensitiveData，不落密码/令牌/证件号；
 *   - 操作人留 username 快照，人员后续改名或删除仍可追溯。
 */
class OperationLogService
{
    /**
     * 记录一次成功操作。
     *
     * @param  array<string, mixed>  $summary  请求参数摘要（体积小、可读）
     */
    public function record(string $module, string $action, array $summary = []): void
    {
        $this->write($module, $action, $summary, OperationResult::SUCCESS, 200, null, null);
    }

    /**
     * 记录一次失败操作（业务校验失败、状态冲突等）。
     *
     * @param  array<string, mixed>  $summary
     */
    public function recordFail(
        string $module,
        string $action,
        string $errorMessage,
        ?string $errorCode = null,
        int $httpStatus = 400,
        array $summary = []
    ): void {
        $this->write($module, $action, $summary, OperationResult::FAIL, $httpStatus, $errorCode, $errorMessage);
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    private function write(
        string $module,
        string $action,
        array $summary,
        OperationResult $result,
        int $httpStatus,
        ?string $errorCode,
        ?string $errorMessage
    ): void {
        if (! config('project.audit.enabled', true)) {
            return;
        }

        try {
            SysOperationLog::create([
                'trace_id' => RequestContext::traceId(),
                'user_id' => RequestContext::userId(),
                'username' => RequestContext::username(),
                'module' => $module,
                'action' => $action,
                'method' => RequestContext::method(),
                'path' => RequestContext::path(),
                'request_summary' => $summary === [] ? null : SensitiveData::redact($summary),
                'result' => $result->value,
                'http_status' => $httpStatus,
                'error_code' => $errorCode,
                'error_message' => $errorMessage === null ? null : mb_substr($errorMessage, 0, 500),
                'duration_ms' => RequestContext::durationMs(),
                'ip' => RequestContext::ip(),
                'user_agent' => RequestContext::userAgent(),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::channel('exception')->error('操作日志写入失败', [
                'trace_id' => RequestContext::traceId(),
                'module' => $module,
                'action' => $action,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
