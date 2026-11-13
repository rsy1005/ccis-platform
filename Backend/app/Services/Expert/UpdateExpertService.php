<?php

namespace App\Services\Expert;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\SysExpert;
use App\Services\Expert\Support\ExpertOperationLogger;
use App\Services\Expert\Support\ExpertPresenter;
use App\Support\Context\RequestContext;

/**
 * 编辑专家（PUT /api/v1/experts/{id}）。
 *
 * 只改基础档案，不含登录账号、在册状态与工作状态。
 */
class UpdateExpertService
{
    public function __construct(
        private readonly ExpertPresenter $presenter,
        private readonly ExpertOperationLogger $logger,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function update(string $expertId, array $payload): array
    {
        $expert = SysExpert::query()->findOrFail((int) $expertId);

        $phone = trim((string) $payload['phone']);
        $this->assertPhoneUnique($phone, (int) $expert->id);

        $expert->fill([
            'name' => $payload['name'],
            'phone' => $phone,
            'title' => $payload['title'],
            'dept' => $payload['dept'] ?? null,
            'hospital' => $payload['hospital'] ?? null,
            'specialty' => $payload['specialty'] ?? null,
            'province' => $payload['province'] ?? null,
            'city' => $payload['city'] ?? null,
            'district' => $payload['district'] ?? null,
            'nationality' => $payload['nationality'] ?? '中国',
            'email' => $payload['email'] ?? null,
            'remark' => $payload['remark'] ?? null,
            'updated_by' => RequestContext::userId(),
        ]);
        $expert->save();

        $this->logger->record(
            $expert,
            '编辑信息',
            "姓名 {$expert->name}，手机号 {$expert->phone}，科室 ".($expert->dept ?? '未填写')
        );

        return $this->presenter->format($expert);
    }

    private function assertPhoneUnique(string $phone, int $expertId): void
    {
        $exists = SysExpert::query()
            ->where('phone', $phone)
            ->whereKeyNot($expertId)
            ->exists();

        if ($exists) {
            throw new BusinessException('该手机号已登记过专家，请更换后重试', ResponseCode::DATA_DUPLICATED);
        }
    }
}
