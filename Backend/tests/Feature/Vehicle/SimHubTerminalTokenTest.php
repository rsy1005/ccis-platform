<?php

namespace Tests\Feature\Vehicle;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Services\SimHub\SimHubTokenProvider;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * T-01 终端鉴权（POST /internal/v1/terminal/token）单元语义测试。
 *
 * 全程 Http::fake 拦截、缓存走 array 驱动，不连数据库、不连真实模拟器。
 */
class SimHubTerminalTokenTest extends TestCase
{
    private const BASE_URL = 'http://simhub.test';

    protected function setUp(): void
    {
        parent::setUp();

        config(['simhub.base_url' => self::BASE_URL]);
        config(['simhub.terminal_secret' => '']);
        config(['simhub.retry_attempts' => 1]);
    }

    private function provider(): SimHubTokenProvider
    {
        return new SimHubTokenProvider;
    }

    public function test_换取成功返回令牌(): void
    {
        Http::fake([
            '*/internal/v1/terminal/token' => Http::response([
                'code' => 0,
                'data' => ['token' => 'tk-abc', 'expireAt' => '2026-11-07T12:00:00+08:00', 'expiresIn' => 7200],
            ], 200),
        ]);

        $this->assertSame('tk-abc', $this->provider()->token('TERM-120-01'));
    }

    public function test_请求体携带派生的secret(): void
    {
        Http::fake([
            '*/internal/v1/terminal/token' => Http::response([
                'code' => 0,
                'data' => ['token' => 'tk-abc', 'expiresIn' => 7200],
            ], 200),
        ]);

        $this->provider()->token('TERM-120-01');

        $expectedSecret = 'sim-'.substr(md5('simhub-terminal|TERM-120-01'), 0, 16);

        Http::assertSent(function ($request) use ($expectedSecret) {
            return $request->url() === self::BASE_URL.'/internal/v1/terminal/token'
                && $request['deviceCode'] === 'TERM-120-01'
                && $request['secret'] === $expectedSecret;
        });
    }

    public function test_缓存命中不重复请求(): void
    {
        Http::fake([
            '*/internal/v1/terminal/token' => Http::response([
                'code' => 0,
                'data' => ['token' => 'tk-abc', 'expiresIn' => 7200],
            ], 200),
        ]);

        $provider = $this->provider();
        $provider->token('TERM-120-01');
        $provider->token('TERM-120-01');

        Http::assertSentCount(1);
    }

    public function test_expires_in缺省按7200缓存(): void
    {
        Http::fake([
            '*/internal/v1/terminal/token' => Http::response([
                'code' => 0,
                'data' => ['token' => 'tk-abc'],
            ], 200),
        ]);

        $provider = $this->provider();

        $this->assertSame('tk-abc', $provider->token('TERM-120-01'));
        // 第二次命中缓存，说明已按 (7200 - 300) 秒写入
        $this->assertSame('tk-abc', $provider->token('TERM-120-01'));
        Http::assertSentCount(1);
    }

    public function test_鉴权失败映射第三方超时(): void
    {
        Http::fake([
            '*/internal/v1/terminal/token' => Http::response(['code' => 401, 'msg' => 'invalid secret'], 401),
        ]);

        try {
            $this->provider()->token('TERM-120-01');
            $this->fail('应抛出 BusinessException');
        } catch (BusinessException $e) {
            $this->assertSame(ResponseCode::THIRD_PARTY_TIMEOUT, $e->codeEnum);
            $this->assertSame(503, $e->httpStatus);
        }
    }

    public function test_空令牌抛第三方超时(): void
    {
        Http::fake([
            '*/internal/v1/terminal/token' => Http::response([
                'code' => 0,
                'data' => ['token' => '', 'expiresIn' => 7200],
            ], 200),
        ]);

        try {
            $this->provider()->token('TERM-120-01');
            $this->fail('应抛出 BusinessException');
        } catch (BusinessException $e) {
            $this->assertSame(ResponseCode::THIRD_PARTY_TIMEOUT, $e->codeEnum);
            $this->assertSame(503, $e->httpStatus);
        }
    }
}