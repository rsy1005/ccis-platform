<?php

namespace App\Http\Requests\Message;

use App\Http\Requests\BaseRequest;
use App\Rules\Id;

/**
 * 消息单条已读路径参数（接口文档 02 §4.1.7）。
 */
class MessageReadRequest extends BaseRequest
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
            'id' => ['required', new Id('消息 ID 格式不正确')],
        ];
    }
}
