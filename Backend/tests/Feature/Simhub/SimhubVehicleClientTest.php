<?php

namespace Tests\Feature\Simhub;

use App\Services\Integration\Simhub\SimhubException;
use App\Enums\ResponseCode;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * 车载侧客户端的鉴权与重试纪律（文档B §5.1 / §7.1 / §8.3）。
 *
 * 重点覆盖：
 * - T-01 换 token 后携带 Bearer 调业务接口；
 * - 401：清缓存重换 token 后重试一次，再失败不循环重试；
 * - 5xx/超时：指数退避最多 3 次（测试置 retry_times=0 避免真实 sleep）；
 * - 601/602：调用方问题，绝不重试；
 * - 404：业务正常结果，映射主系统 DATA_NOT_FOUND。
 */
class SimhubVehicleClientTest extends SimhubTestCase
{
    /** @var list<string> 记录每次请求的 URL，用于调用次数断言 */
    private array $calls = [];

    private function fakeSimhub(callable $respond): void
    {
        Http::fake(function (Request $request) use ($respond) {
            $this->calls[] = (string) $request->url();

            return $respond($request);
        });
    }

    private function client(): \App\Services\Integration\Simhub\SimhubVehicleClient
    {
        return app(\App\Services\Integration\Simhub\SimhubVehicleClient::class);
    }

    private function countCalled(string $needle): int
    {
        return count(array_filter($this->calls, fn (string $url) => str_contains($url, $needle)));
    }

    public function test_换取token后携带Bearer调用业务接口(): void
    {
        $tokenBody = $this->tokenResponse();
        $this->fakeSimhub(function (Request $request) use ($tokenBody) {
            if (str_contains((string) $request->url(), '/terminal/token')) {
                return Http::response($tokenBody);
            }

            return Http::response([
                'code' => 0,
                'data' => [
                    'list' => [['alarmCode' => 'SPO2_LOW', 'alarmLevel' => 'HIGH', 'alarmMessage' => '血氧饱和度低于 90%', 'alarmAt' => '2026-11-05 08:01:00']],
                    'total' => 1, 'page' => 1, 'pageSize' => 50,
                ],
            ]);
        });

        $alarms = $this->client()->alarms($this->vehicleCode);

        $this->assertCount(1, $alarms);
        $this->assertSame(1, $this->countCalled('/terminal/token'));
        $this->assertSame(1, $this->countCalled('/devices/alarms'));
    }

    public function test_401清缓存重换token后重试一次成功(): void
    {
        config(['services.simhub.retry_times' => 0]);
        $tokenBody = $this->tokenResponse();

        $alarmCallCount = 0;
        $this->fakeSimhub(function (Request $request) use ($tokenBody, &$alarmCallCount) {
            if (str_contains((string) $request->url(), '/terminal/token')) {
                return Http::response($tokenBody);
            }
            $alarmCallCount++;

            // 第一次 401，第二次成功（§5.1：重换 token 后重试一次）
            return $alarmCallCount === 1
                ? Http::response(['code' => 401, 'message' => 'token 过期'], 401)
                : Http::response(['code' => 0, 'data' => ['list' => [], 'total' => 0, 'page' => 1, 'pageSize' => 50]]);
        });

        $this->assertSame([], $this->client()->alarms($this->vehicleCode));
        $this->assertSame(2, $alarmCallCount);
    }

    public function test_401重换后仍401则抛出不再循环重试(): void
    {
        config(['services.simhub.retry_times' => 0]);
        $tokenBody = $this->tokenResponse();

        $this->fakeSimhub(function (Request $request) use ($tokenBody) {
            if (str_contains((string) $request->url(), '/terminal/token')) {
                return Http::response($tokenBody);
            }

            return Http::response(['code' => 401, 'message' => 'token 过期'], 401);
        });

        try {
            $this->client()->alarms($this->vehicleCode);
            $this->fail('应当抛出 SimhubException');
        } catch (SimhubException $e) {
            $this->assertSame(401, $e->simhubCode);
            // token 恰好换取 2 次（首次 + 重换一次），alarms 恰好请求 2 次（初次 + 重试一次）
            $this->assertSame(2, $this->countCalled('/terminal/token'));
            $this->assertSame(2, $this->countCalled('/devices/alarms'));
        }
    }

    public function test_601绝不重试(): void
    {
        config(['services.simhub.retry_times' => 3]);
        $tokenBody = $this->tokenResponse();

        $this->fakeSimhub(function (Request $request) use ($tokenBody) {
            if (str_contains((string) $request->url(), '/terminal/token')) {
                return Http::response($tokenBody);
            }

            return Http::response(['code' => 601, 'message' => '必填参数缺失'], 400);
        });

        try {
            $this->client()->alarms($this->vehicleCode);
            $this->fail('应当抛出 SimhubException');
        } catch (SimhubException $e) {
            $this->assertSame(601, $e->simhubCode);
            $this->assertSame(ResponseCode::PARAM_ERROR, $e->mainSystemCode());
            $this->assertFalse($e->retryable);
        }

        // 调用方 Bug 绝不重试（文档B §7.1），只请求 1 次
        $this->assertSame(1, $this->countCalled('/devices/alarms'));
    }

    public function test_404映射主系统DATA_NOT_FOUND且不重试(): void
    {
        config(['services.simhub.retry_times' => 3]);
        $tokenBody = $this->tokenResponse();

        $this->fakeSimhub(function (Request $request) use ($tokenBody) {
            if (str_contains((string) $request->url(), '/terminal/token')) {
                return Http::response($tokenBody);
            }

            return Http::response(['code' => 404, 'message' => '车辆未绑定患者'], 404);
        });

        try {
            $this->client()->alarms($this->vehicleCode);
            $this->fail('应当抛出 SimhubException');
        } catch (SimhubException $e) {
            $this->assertSame(ResponseCode::DATA_NOT_FOUND, $e->mainSystemCode());
            $this->assertFalse($e->retryable);
        }

        $this->assertSame(1, $this->countCalled('/devices/alarms'));
    }

    public function test_500重试耗尽后抛出可重试异常(): void
    {
        config(['services.simhub.retry_times' => 0]); // 避免测试内真实 sleep
        $tokenBody = $this->tokenResponse();

        $this->fakeSimhub(function (Request $request) use ($tokenBody) {
            if (str_contains((string) $request->url(), '/terminal/token')) {
                return Http::response($tokenBody);
            }

            return Http::response(['code' => 500, 'message' => '服务内部错误'], 500);
        });

        try {
            $this->client()->alarms($this->vehicleCode);
            $this->fail('应当抛出 SimhubException');
        } catch (SimhubException $e) {
            $this->assertSame(500, $e->simhubCode);
            $this->assertTrue($e->retryable);
            $this->assertSame(ResponseCode::THIRD_PARTY_TIMEOUT, $e->mainSystemCode());
        }
    }
}
