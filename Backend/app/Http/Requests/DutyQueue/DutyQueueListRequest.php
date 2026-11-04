<?php

namespace App\Http\Requests\DutyQueue;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 值班队列查询（接口文档 4.3.26）。
 *
 * orgId 不传时取当前登录用户所属机构；
 * at 不传时取当前时间，用于判断「此刻谁当班」。
 */
class DutyQueueListRequest extends BaseRequest
{
    /**
     * 解析时刻格式。
     */
    private const AT_FORMAT = 'Y-m-d H:i:s';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'orgId' => ['nullable', new Id],
            'deptId' => ['nullable', new Id],
            'at' => ['nullable', 'string', 'date_format:'.self::AT_FORMAT],
            'enabledOnly' => ['nullable'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'at.date_format' => '解析时刻格式应为 YYYY-MM-DD HH:mm:ss',
        ];
    }

    /**
     * 传给 Service 的筛选条件。
     *
     * @return array{org_id: ?int, dept_id: ?int, at: \Illuminate\Support\Carbon, enabled_only: bool}
     */
    public function filters(): array
    {
        return [
            'org_id' => $this->orgId(),
            'dept_id' => $this->deptId(),
            'at' => $this->at(),
            'enabled_only' => $this->boolean('enabledOnly', true),
        ];
    }

    /**
     * 机构 ID；未传返回 null（由 Service 回退到当前登录用户所属机构）。
     */
    public function orgId(): ?int
    {
        $orgId = $this->validated('orgId');

        return $orgId === null ? null : (int) $orgId;
    }

    /**
     * 科室 ID；未传返回 null。
     */
    public function deptId(): ?int
    {
        $deptId = $this->validated('deptId');

        return $deptId === null ? null : (int) $deptId;
    }

    /**
     * 解析时刻；未传取当前时间。
     */
    public function at(): \Illuminate\Support\Carbon
    {
        $at = $this->validated('at');

        return $at === null
            ? \Illuminate\Support\Carbon::now()
            : \Illuminate\Support\Carbon::createFromFormat(self::AT_FORMAT, $at);
    }
}
