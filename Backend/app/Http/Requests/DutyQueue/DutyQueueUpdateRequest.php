<?php

namespace App\Http\Requests\DutyQueue;

/**
 * 修改值班队列（接口文档 4.3.27）。
 *
 * 复用新增的字段规则（PUT 为整体更新：name / orgId 仍必填）；
 * 差别只在 shifts：**不传则不动现有班次**，传了按完整快照整体替换。
 */
class DutyQueueUpdateRequest extends DutyQueueCreateRequest
{
    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $payload = parent::payload();

        // 不传 shifts 时返回 null，Service 据此跳过班次改动
        if (! $this->has('shifts')) {
            $payload['shifts'] = null;
        }

        return $payload;
    }
}
