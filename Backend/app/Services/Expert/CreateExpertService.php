<?php

namespace App\Services\Expert;

use App\Enums\ResponseCode;
use App\Enums\Sys\EmploymentStatus;
use App\Enums\Sys\ExpertTitle;
use App\Enums\Sys\ExpertWorkStatus;
use App\Enums\Sys\Occupation;
use App\Enums\Sys\UserStatus;
use App\Exceptions\BusinessException;
use App\Models\SysExpert;
use App\Models\User;
use App\Services\Expert\Support\ExpertOperationLogger;
use App\Services\Expert\Support\ExpertPresenter;
use App\Support\Context\RequestContext;
use Illuminate\Support\Facades\DB;

/**
 * 新增专家（POST /api/v1/experts），同步开通一一对应的登录账号。
 */
class CreateExpertService
{
    public function __construct(
        private readonly ExpertPresenter $presenter,
        private readonly ExpertOperationLogger $logger,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function create(array $payload): array
    {
        $phone = trim((string) $payload['phone']);
        $username = strtolower(trim((string) $payload['username']));

        $this->assertPhoneUnique($phone);
        $this->assertUsernameUnique($username);

        $expert = DB::transaction(function () use ($payload, $phone, $username) {
            $operatorId = RequestContext::userId();

            $account = User::create([
                'login_name' => $username,
                'password_hash' => password_hash((string) $payload['password'], PASSWORD_BCRYPT),
                'name' => $payload['name'],
                'phone' => $phone,
                'email' => $payload['email'] ?? null,
                'job_title' => ExpertTitle::from((string) $payload['title'])->label(),
                'occupation' => Occupation::DOCTOR->value,
                'status' => UserStatus::ENABLED->value,
                'employment_status' => EmploymentStatus::ACTIVE->value,
                'created_by' => $operatorId,
                'updated_by' => $operatorId,
            ]);

            $expert = SysExpert::create([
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
                'status' => SysExpert::STATUS_ACTIVE,
                'work_status' => ExpertWorkStatus::FREE->value,
                'sys_user_id' => $account->id,
                'created_by' => $operatorId,
                'updated_by' => $operatorId,
            ]);

            $this->logger->record($expert, '新增专家', "创建档案并开通账号 {$username}");

            return $expert;
        });

        return $this->presenter->format($expert->fresh());
    }

    private function assertPhoneUnique(string $phone): void
    {
        if (SysExpert::query()->where('phone', $phone)->exists()) {
            throw new BusinessException('该手机号已登记过专家，请更换后重试', ResponseCode::DATA_DUPLICATED);
        }
    }

    private function assertUsernameUnique(string $username): void
    {
        if (User::withTrashed()->where('login_name', $username)->exists()) {
            throw new BusinessException('该登录账号已存在，请更换后重试', ResponseCode::DATA_DUPLICATED);
        }
    }
}
