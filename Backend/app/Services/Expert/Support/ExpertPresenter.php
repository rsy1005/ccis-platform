<?php

namespace App\Services\Expert\Support;

use App\Enums\Sys\UserStatus;
use App\Models\SysExpert;

/**
 * 专家档案对外结构组装（含关联账号摘要）。
 */
class ExpertPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function format(SysExpert $expert): array
    {
        $expert->loadMissing('account');
        $account = $expert->account;

        return [
            'id' => (string) $expert->id,
            'name' => $expert->name,
            'phone' => $expert->phone,
            'title' => $expert->title,
            'dept' => $expert->dept,
            'hospital' => $expert->hospital,
            'specialty' => $expert->specialty,
            'province' => $expert->province,
            'city' => $expert->city,
            'district' => $expert->district,
            'nationality' => $expert->nationality,
            'email' => $expert->email,
            'remark' => $expert->remark,
            'status' => (int) $expert->status,
            'workStatus' => $expert->work_status,
            'account' => $account === null ? null : [
                'username' => $account->login_name,
                'enabled' => $account->status === UserStatus::ENABLED->value,
                'createdAt' => $account->created_at?->format('Y-m-d H:i:s'),
            ],
            'createdAt' => $expert->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
