<?php

namespace Tests\Unit\Simhub;

use App\Services\Simhub\Client\HospitalSimhubClient;
use App\Services\Simhub\Client\TerminalSimhubClient;
use App\Services\Simhub\Http\TerminalTokenService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * SimHub 适配层测试基类：只走 Http::fake 与内存缓存，不连接数据库/模拟器。
 */
abstract class SimhubTestCase extends TestCase
{
    protected const BASE_URL = 'http://simhub.test';

    protected const HOSPITAL_URL = 'http://simhub.test/api/v1';

    protected const TERMINAL_URL = 'http://simhub.test/internal/v1';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.simhub.base_url' => self::BASE_URL,
            'services.simhub.hospital_base_path' => '/api/v1',
            'services.simhub.terminal_base_path' => '/internal/v1',
            'services.simhub.app_id' => 'sim-hospital-app',
            'services.simhub.app_secret' => 'sim-hospital-secret',
            'services.simhub.terminal_secret' => '',
            'services.simhub.connect_timeout' => 2,
            'services.simhub.timeout' => 5,
            'services.simhub.retry_max' => 3,
            'services.simhub.retry_sleep_ms' => 0,
            'services.simhub.token_ttl' => 7200,
        ]);

        Cache::flush();
    }

    protected function hospitalClient(): HospitalSimhubClient
    {
        return $this->app->make(HospitalSimhubClient::class);
    }

    protected function terminalClient(): TerminalSimhubClient
    {
        return $this->app->make(TerminalSimhubClient::class);
    }

    protected function tokenService(): TerminalTokenService
    {
        return $this->app->make(TerminalTokenService::class);
    }

    /**
     * @return array<string, mixed>
     */
    protected function envelope(mixed $data): array
    {
        return [
            'code' => 0,
            'message' => 'success',
            'data' => $data,
            'serverTime' => '2026-11-06 09:20:22',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function tokenEnvelope(string $token = 'token-1', int $expiresIn = 7200): array
    {
        return $this->envelope(['token' => $token, 'expiresIn' => $expiresIn]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function errorEnvelope(int $code, string $message): array
    {
        return ['code' => $code, 'message' => $message, 'data' => null, 'serverTime' => '2026-11-06 09:20:22'];
    }

    /**
     * 终端接口测试统一先垫上 T-01 token 响应。
     *
     * @param  array<string, mixed>  $routes
     * @return array<string, mixed>
     */
    protected function withTerminalToken(array $routes, string $token = 'token-1'): array
    {
        return [
            self::TERMINAL_URL.'/terminal/token' => Http::response($this->tokenEnvelope($token)),
        ] + $routes;
    }

    /**
     * 取出 GET 请求的查询参数。
     *
     * @return array<string, mixed>
     */
    protected function queryOf(Request $request): array
    {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return $query;
    }
}
