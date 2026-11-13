<?php

namespace App\Services\Expert\Support;

use App\Models\ExpertOperationLog;
use App\Models\SysExpert;
use App\Support\Context\RequestContext;

/**
 * 专家管理操作日志写入。
 */
class ExpertOperationLogger
{
    public function record(SysExpert $expert, string $action, string $detail): void
    {
        ExpertOperationLog::create([
            'expert_id' => $expert->id,
            'expert_name' => $expert->name,
            'action' => $action,
            'detail' => mb_substr($detail, 0, 500),
            'operator' => RequestContext::username() ?? '系统管理员',
            'operator_id' => RequestContext::userId(),
            'created_at' => now(),
        ]);
    }
}
