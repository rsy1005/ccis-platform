<?php

namespace App\Services\Simhub\Http;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Services\Simhub\SimhubConfig;
use App\Services\Simhub\Support\SimhubValue;
use App\Support\Cache\CacheKey;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * 车载侧 token 换取与缓存（T-01，接口文档 §2.1 / §2.3 / §8.3）。
 *
 * 缓存键固定 eccis:ext:simhub:token:{deviceCode}；部署时 CACHE_PREFIX 必须留空，
 * 否则会出现双前缀。token 过期前 5 分钟主动失效，避免临界期 401。
 */
final class TerminalTokenService
{
    private const TOKEN_CACHE_SEGMENT = 'simhub';

    private const EXPIRY_SAFETY_SECONDS = 300;

    public function __construct(private readonly SimhubConfig $config) {}

    public function token(string $deviceCode): string
    {
        $deviceCode = $this->assertDeviceCode($deviceCode);
        $cached = Cache::get($this->cacheKey($deviceCode));

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        return $this->issue($deviceCode)['token'];
    }

    /**
     * 强制重换一次（401 后调用）。
     */
    public function refresh(string $deviceCode): string
    {
        $deviceCode = $this->assertDeviceCode($deviceCode);

        return $this->issue($deviceCode)['token'];
    }

    /**
     * 调用 T-01 换取 token，写入缓存并返回归一后的数据。
     *
     * @return array{token: string, expiresIn: int, raw: array<string, mixed>}
     */
    public function issue(string $deviceCode): array
    {
        $deviceCode = $this->assertDeviceCode($deviceCode);
        $startedAt = microtime(true);

        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'X-Request-Id' => (string) Str::uuid(),
            ])
                ->withOptions([
                    'connect_timeout' => $this->config->connectTimeout(),
                    'timeout' => $this->config->timeout(),
                ])
                ->retry(
                    $this->config->retryMax(),
                    $this->config->retrySleepMs(),
                    static fn (\Throwable $exception): bool => $exception instanceof ConnectionException
                        || ($exception instanceof RequestException && $exception->response->serverError()),
                    false,
                )
                ->post($this->config->terminalBaseUrl().'/terminal/token', [
                    'deviceCode' => $deviceCode,
                    'secret' => $this->config->terminalSecret($deviceCode),
                ]);
        } catch (ConnectionException $exception) {
            Log::channel('api')->error('SimHub T-01 换 token 连接失败', [
                'device_code' => $deviceCode,
                'error' => $exception->getMessage(),
            ]);

            throw new BusinessException('医院平台暂不可用，请稍后重试', ResponseCode::THIRD_PARTY_TIMEOUT, null, 503);
        }

        $payload = $response->json();

        if (! is_array($payload) || ! array_key_exists('code', $payload)) {
            Log::channel('api')->error('SimHub T-01 响应结构异常', [
                'device_code' => $deviceCode,
                'http_status' => $response->status(),
            ]);

            throw new BusinessException('医院平台暂不可用：响应结构异常', ResponseCode::THIRD_PARTY_TIMEOUT, null, 503);
        }

        $code = (int) $payload['code'];

        if ($code !== 0) {
            throw SimhubErrorMapper::exception($code, (string) ($payload['message'] ?? ''), 'T-01');
        }

        $data = $payload['data'] ?? [];

        if (! is_array($data)) {
            throw new BusinessException('医院平台暂不可用：token 数据为空', ResponseCode::THIRD_PARTY_TIMEOUT, null, 503);
        }

        $token = SimhubValue::string($data['token'] ?? $data['accessToken'] ?? $data['access_token'] ?? null);

        if ($token === null) {
            throw new BusinessException('医院平台暂不可用：token 数据为空', ResponseCode::THIRD_PARTY_TIMEOUT, null, 503);
        }

        $expiresIn = SimhubValue::intOrNull($data['expiresIn'] ?? $data['expires_in'] ?? null)
            ?? $this->config->tokenTtl();

        $ttl = max(60, $expiresIn - self::EXPIRY_SAFETY_SECONDS);

        Cache::put($this->cacheKey($deviceCode), $token, $ttl);

        Log::channel('api')->info('SimHub T-01 换 token', [
            'api_no' => 'T-01',
            'device_code' => $deviceCode,
            'http_status' => $response->status(),
            'code' => $code,
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'expires_in' => $expiresIn,
            'server_time' => SimhubValue::string($payload['serverTime'] ?? null),
        ]);

        return [
            'token' => $token,
            'expiresIn' => $expiresIn,
            'raw' => $data,
        ];
    }

    public function forget(string $deviceCode): void
    {
        Cache::forget($this->cacheKey($deviceCode));
    }

    public function cacheKey(string $deviceCode): string
    {
        return CacheKey::make('ext', self::TOKEN_CACHE_SEGMENT, 'token', $deviceCode);
    }

    private function assertDeviceCode(string $deviceCode): string
    {
        $deviceCode = trim($deviceCode);

        if ($deviceCode === '') {
            throw new BusinessException('车载设备编码 deviceCode 不能为空', ResponseCode::PARAM_ERROR, null, 422);
        }

        return $deviceCode;
    }
}
