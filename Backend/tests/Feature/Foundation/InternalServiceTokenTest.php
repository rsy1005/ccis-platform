<?php

namespace Tests\Feature\Foundation;

use App\Support\Result;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * 内部服务鉴权：未配置不放行、缺令牌拒绝、令牌错拒绝、令牌对放行。
 */
class InternalServiceTokenTest extends TestCase
{
    private const TOKEN = 'service-token-for-test';

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['api', 'service.token'])->get('/internal/_test/ping', function () {
            return Result::success('pong');
        });
    }

    public function test_未配置令牌时内部接口不可用(): void
    {
        config(['project.internal.token' => '']);

        $this->getJson('/internal/_test/ping')
            ->assertStatus(503)
            ->assertJsonPath('code', 90005)
            ->assertJsonPath('success', false);
    }

    public function test_缺少令牌被拒绝(): void
    {
        config(['project.internal.token' => self::TOKEN]);

        $this->getJson('/internal/_test/ping')
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_令牌错误被拒绝(): void
    {
        config(['project.internal.token' => self::TOKEN]);

        $this->getJson('/internal/_test/ping', ['X-Service-Token' => 'wrong-token'])
            ->assertStatus(401)
            ->assertJsonPath('code', 20001);
    }

    public function test_令牌正确时放行(): void
    {
        config(['project.internal.token' => self::TOKEN]);

        $this->getJson('/internal/_test/ping', ['X-Service-Token' => self::TOKEN])
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('success', true);
    }
}
