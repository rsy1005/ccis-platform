<?php

namespace App\Services\Audit;

use App\Enums\OperationResult;
use App\Models\SysLoginLog;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 登录日志写入（sys_login_log）。
 *
 * 与操作日志分开的原因：登录失败时还没有身份上下文，
 * 需要显式传入登录名与失败原因，不能依赖 RequestContext。
 */
class LoginLogService
{
    /**
     * @param  string  $event  LOGIN / LOGOUT / REFRESH_TOKEN / RESET_PASSWORD
     * @param  string|null  $failReason  PASSWORD_ERROR / ACCOUNT_LOCKED / ACCOUNT_DISABLED / TOKEN_INVALID / TOKEN_EXPIRED / USER_NOT_FOUND / OTHER
     */
    public function record(
        string $event,
        OperationResult $result,
        ?int $userId = null,
        ?string $loginName = null,
        ?string $failReason = null
    ): void {
        if (! config('project.audit.enabled', true)) {
            return;
        }

        try {
            SysLoginLog::create([
                'user_id' => $userId ?? RequestContext::userId(),
                'login_name' => $loginName,
                'event' => $event,
                'result' => $result->value,
                'fail_reason' => $result === OperationResult::FAIL ? $failReason : null,
                'ip' => RequestContext::ip(),
                'user_agent' => RequestContext::userAgent(),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::channel('exception')->error('登录日志写入失败', [
                'event' => $event,
                'result' => $result->value,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
