<?php

namespace App\Http\Requests\User;

use App\Enums\Sys\UserStatus;
use App\Http\Requests\BaseRequest;

/**
 * 医务人员列表（GET /api/v1/users）。
 */
class UserListRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'pageNum' => array_merge($this->paginationRules()['pageNum'], ['bail']),
            'pageSize' => array_merge($this->paginationRules()['pageSize'], ['bail']),
            'keyword' => ['sometimes', 'nullable', 'string', 'max:255'],
            'orgId' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'deptId' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'status' => ['sometimes', 'nullable', 'string', 'in:' . implode(',', UserStatus::values())],
            'roleCode' => ['sometimes', 'nullable', 'string', 'max:64'],
        ];
    }

    public function filters(): array
    {
        return [
            'keyword' => $this->keyword(),
            'orgId' => $this->input('orgId'),
            'deptId' => $this->input('deptId'),
            'status' => $this->input('status'),
            'roleCode' => $this->input('roleCode'),
        ];
    }
}
