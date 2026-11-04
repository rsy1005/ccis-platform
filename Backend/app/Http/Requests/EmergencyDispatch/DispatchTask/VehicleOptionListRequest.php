<?php

namespace App\Http\Requests\EmergencyDispatch\DispatchTask;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 派车车辆下拉查询参数（接口文档 01A §4.1）。
 *
 * orgId 不传时取当前登录用户所属机构；
 * limit 默认 50，最大 200。
 */
class VehicleOptionListRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'orgId' => ['nullable', new Id('所属机构 ID 格式不正确')],
            'keyword' => ['nullable', 'string', 'max:64'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'limit.integer' => '返回条数必须是整数',
            'limit.min' => '返回条数至少为 1',
            'limit.max' => '返回条数最多为 200',
        ];
    }

    /**
     * 所属机构 ID；未传返回 null，由 Service 回退到当前登录用户所属机构。
     */
    public function orgId(): ?int
    {
        $orgId = $this->validated('orgId');

        return $orgId === null ? null : (int) $orgId;
    }

    /**
     * 关键字：车牌号或车辆编号，空串归一为 null。
     */
    public function keyword(): ?string
    {
        return parent::keyword();
    }

    /**
     * 返回条数上限，默认 50。
     */
    public function limit(): int
    {
        $limit = $this->validated('limit');

        return $limit === null ? 50 : (int) $limit;
    }
}
