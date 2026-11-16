<?php

namespace Tests\Feature\Simhub;

use App\Models\EmsAmbulance;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * SimHub 对接（主系统调用模拟器接口文档 §5.7~§5.12）测试基类。
 *
 * 约束（单元测试规范）：
 * - 仅连远程测试库 critical_care_test（.env.testing），仅插入+事务回滚，
 *   严禁任何 DDL（DatabaseTransactions 保证回滚）；
 * - 模拟器一律 Http::fake，测试不依赖真实 SimHub 进程。
 */
abstract class SimhubTestCase extends TestCase
{
    use DatabaseTransactions;

    protected int $vehicleId = 0;
    protected string $vehicleCode = '120-01';

    protected function setUp(): void
    {
        parent::setUp();

        // 车载侧适配层路由挂在 /internal/v1（X-Service-Token 鉴权）：
        // 测试内配置令牌并带上请求头
        config(['project.internal.token' => 'internal-test-token']);
        $this->withHeader('X-Service-Token', 'internal-test-token');

        // sys_user 也可能被共享库回补（login_name 唯一），同样 firstOrCreate
        $user = User::query()->firstOrCreate(
            ['login_name' => 'simhub-tester'],
            [
                'password_hash' => 'not-used-in-tests',
                'name' => 'SimHub 测试用户',
                'status' => 'ENABLED',
            ],
        );
        $this->actingAs($user, 'api');

        // 共享测试库可能已有 120-01（其他同学回补的车辆），复用避免唯一索引冲突
        $ambulance = EmsAmbulance::query()->firstOrCreate(
            ['vehicle_code' => $this->vehicleCode],
            [
                'plate_no' => '川 A·1200',
                'model' => '福特全顺 V348',
                'status' => 'STANDBY',
            ],
        );
        $this->vehicleId = $ambulance->id;
    }

    /**
     * T-01 换 token 的标准模拟响应（文档B §5.1）。
     */
    protected function tokenResponse(): array
    {
        return ['code' => 0, 'message' => 'success', 'data' => [
            'token' => 'simhub-test-token',
            'expireAt' => '2026-11-05 10:00:00',
            'expiresIn' => 7200,
        ]];
    }
}
