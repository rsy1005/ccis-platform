<?php

namespace Tests\Unit\Simhub;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * T-01 token 换取、缓存与失效（接口文档 §2.3 / §8.3）。
 */
class TerminalTokenServiceTest extends SimhubTestCase
{
    public function test_token_is_issued_once_and_cached(): void
    {
        Http::fake([
            self::TERMINAL_URL.'/terminal/token' => Http::sequence()
                ->push($this->tokenEnvelope('token-1'))
                ->push($this->tokenEnvelope('token-2')),
        ]);

        $service = $this->tokenService();

        $this->assertSame('token-1', $service->token('DEV001'));
        $this->assertSame('token-1', $service->token('DEV001'));
        $this->assertSame('token-1', Cache::get('eccis:ext:simhub:token:DEV001'));
        Http::assertSentCount(1);
    }

    public function test_refresh_forces_new_token(): void
    {
        Http::fake([
            self::TERMINAL_URL.'/terminal/token' => Http::sequence()
                ->push($this->tokenEnvelope('token-1'))
                ->push($this->tokenEnvelope('token-2')),
        ]);

        $service = $this->tokenService();

        $this->assertSame('token-1', $service->token('DEV001'));
        $this->assertSame('token-2', $service->refresh('DEV001'));
        $this->assertSame('token-2', Cache::get('eccis:ext:simhub:token:DEV001'));
        Http::assertSentCount(2);
    }

    public function test_access_token_alias_is_supported(): void
    {
        Http::fake([
            self::TERMINAL_URL.'/terminal/token' => Http::response(
                $this->envelope(['accessToken' => 'alias-token', 'expires_in' => 3600]),
            ),
        ]);

        $result = $this->tokenService()->issue('DEV002');

        $this->assertSame('alias-token', $result['token']);
        $this->assertSame(3600, $result['expiresIn']);
    }

    public function test_expires_in_shorter_than_safety_window_still_caches_one_minute(): void
    {
        Http::fake([
            self::TERMINAL_URL.'/terminal/token' => Http::response($this->tokenEnvelope('short-token', 120)),
        ]);

        $this->tokenService()->token('DEV003');

        // 120s - 300s 安全窗 < 60s，按 60s 下限缓存，避免缓存负 TTL
        $this->assertSame('short-token', Cache::get('eccis:ext:simhub:token:DEV003'));
    }

    public function test_token_request_carries_device_code_and_derived_secret(): void
    {
        Http::fake([
            self::TERMINAL_URL.'/terminal/token' => Http::response($this->tokenEnvelope('token-1')),
        ]);

        $this->tokenService()->token('DEV-XYZ');

        Http::assertSent(function (Request $request): bool {
            $expected = 'sim-'.substr(md5('simhub-terminal|DEV-XYZ'), 0, 16);

            return $request->url() === self::TERMINAL_URL.'/terminal/token'
                && $request->data() === ['deviceCode' => 'DEV-XYZ', 'secret' => $expected];
        });
    }

    public function test_token_error_601_maps_to_param_error(): void
    {
        Http::fake([
            self::TERMINAL_URL.'/terminal/token' => Http::response($this->errorEnvelope(601, '设备编码不能为空'), 400),
        ]);

        try {
            $this->tokenService()->token('DEV001');
            $this->fail('应抛出 BusinessException');
        } catch (BusinessException $exception) {
            $this->assertSame(ResponseCode::PARAM_ERROR, $exception->codeEnum);
            $this->assertSame(422, $exception->httpStatus);
        }
    }

    public function test_token_without_token_field_maps_to_timeout(): void
    {
        Http::fake([
            self::TERMINAL_URL.'/terminal/token' => Http::response($this->envelope([])),
        ]);

        try {
            $this->tokenService()->token('DEV001');
            $this->fail('应抛出 BusinessException');
        } catch (BusinessException $exception) {
            $this->assertSame(ResponseCode::THIRD_PARTY_TIMEOUT, $exception->codeEnum);
            $this->assertSame(503, $exception->httpStatus);
        }
    }

    public function test_empty_device_code_is_rejected_without_request(): void
    {
        Http::fake();

        try {
            $this->tokenService()->token('  ');
            $this->fail('应抛出 BusinessException');
        } catch (BusinessException $exception) {
            $this->assertSame(ResponseCode::PARAM_ERROR, $exception->codeEnum);
        }

        Http::assertNothingSent();
    }
}
