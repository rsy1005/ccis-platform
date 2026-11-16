<?php

namespace App\Services\Simhub;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Support\Cache\CacheKey;
use App\Support\Cache\CacheStore;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 车载终端令牌（T-01 POST /internal/v1/terminal/token）。
 *
 * 按 deviceCode 缓存，TTL 比 expiresIn 少 300 秒；收到 401 时由调用方
 * forget 后重换一次。密钥只用于请求体，不写日志、不出现在响应里。
 */
class SimHubTokenProvider
{
    /**
     * 取缓存中的令牌，未命中或已过期则重新换取。
     */
    public function token(string $deviceCode): string
    {
        $key = $this->cacheKey($deviceCode);
        $cached = CacheStore::get($key);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        return $this->refresh($deviceCode);
    }

    /**
     * 401 后清缓存，由调用方决定是否重换。
     */
    public function forget(string $deviceCode): void
    {
        CacheStore::forget($this->cacheKey($deviceCode));
    }

    private function refresh(string $deviceCode): string
    {
        $url = $this->baseUrl().'/internal/v1/terminal/token';

        $response = $this->postWithRetry($url, [
            'deviceCode' => $deviceCode,
            'secret' => $this->terminalSecret($deviceCode),
        ], $deviceCode);

        $body = $response->json();
        $body = is_array($body) ? $body : [];
        $code = (int) ($body['code'] ?? -1);

        if ($response->status() !== 200 || $code !== 0) {
            Log::channel('api')->warning('模拟器终端令牌换取失败', [
                'device_code' => $deviceCode,
                'http_status' => $response->status(),
                'upstream_code' => $code,
            ]);

            throw SimHubErrorMapper::toException($code, $response->status());
        }

        $data = $body['data'] ?? [];
        $data = is_array($data) ? $data : [];
        $token = trim((string) ($data['token'] ?? ''));

        if ($token === '') {
            throw new BusinessException('模拟器未返回终端令牌', ResponseCode::THIRD_PARTY_TIMEOUT, null, 503);
        }

        $expiresIn = max(1, (int) ($data['expiresIn'] ?? 7200));
        $ttl = max(1, $expiresIn - (int) config('simhub.token_ttl_buffer', 300));

        CacheStore::put($this->cacheKey($deviceCode), $token, $ttl);

        Log::channel('api')->info('模拟器终端令牌已刷新', [
            'device_code' => $deviceCode,
            'expires_in' => $expiresIn,
            'ttl' => $ttl,
        ]);

        return $token;
    }

    /**
     * 仅 5xx/超时重试，最多 3 次（退避 1s/2s）；不重试 4xx。
     */
    private function postWithRetry(string $url, array $payload, string $deviceCode): Response
    {
        $attempts = max(1, (int) config('simhub.retry_attempts', 3));

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                $response = Http::connectTimeout($this->connectTimeout())
                    ->timeout($this->timeout())
                    ->acceptJson()
                    ->post($url, $payload);
            } catch (Throwable $e) {
                if ($attempt < $attempts) {
                    usleep($attempt * 1000000);

                    continue;
                }

                Log::channel('exception')->error('模拟器终端令牌调用异常', [
                    'device_code' => $deviceCode,
                    'message' => $e->getMessage(),
                ]);

                throw new BusinessException('模拟器服务暂不可用，请稍后重试', ResponseCode::THIRD_PARTY_TIMEOUT, null, 503);
            }

            if ($response->status() >= 500 && $attempt < $attempts) {
                usleep($attempt * 1000000);

                continue;
            }

            return $response;
        }

        throw new BusinessException('模拟器服务暂不可用，请稍后重试', ResponseCode::THIRD_PARTY_TIMEOUT, null, 503);
    }

    private function terminalSecret(string $deviceCode): string
    {
        $secret = trim((string) config('simhub.terminal_secret', ''));

        if ($secret !== '') {
            return $secret;
        }

        return 'sim-'.substr(md5('simhub-terminal|'.$deviceCode), 0, 16);
    }

    private function cacheKey(string $deviceCode): string
    {
        return CacheKey::make('ext', 'simhub', 'token', $deviceCode);
    }

    private function baseUrl(): string
    {
        $baseUrl = rtrim((string) config('simhub.base_url', ''), '/');

        if ($baseUrl === '') {
            throw new BusinessException('模拟器服务未配置', ResponseCode::THIRD_PARTY_TIMEOUT, null, 503);
        }

        return $baseUrl;
    }

    private function connectTimeout(): int
    {
        return max(1, (int) config('simhub.connect_timeout', 2));
    }

    private function timeout(): int
    {
        return max(1, (int) config('simhub.timeout', 5));
    }
}
