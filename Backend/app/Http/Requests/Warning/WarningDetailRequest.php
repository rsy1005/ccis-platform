<?php

namespace App\Http\Requests\Warning;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 预警详情路径参数（接口文档 02 §4.1.3）。
 */
class WarningDetailRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return array_merge($this->all(), [
            'id' => $this->route('id'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'id' => ['required', new Id('预警 ID 格式不正确')],
        ];
    }
}
