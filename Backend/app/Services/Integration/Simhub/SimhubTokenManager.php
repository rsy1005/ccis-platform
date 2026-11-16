<?php

namespace App\Services\Integration\Simhub;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SimHub 车载侧 token 管理（T-01 终端鉴权，文档B §5.1）。
 *
 * - 一机一密换 token，token 有效期 2 小时（expiresIn=7200）；
 * - token 按 deviceCode 分别缓存，一辆车一个 token，不要全院共用一个（§5.1）；
 * - 缓存键 eccis:ext:simhub:token:{deviceCode}，Valkey，TTL 略短于 7200 秒，
 *   提前 5 分钟续期，避免请求半路 401（§5.1 / §10.2#5）；
 * - 401 时由 Client 调 invalidate() 清缓存，重换一次后重试一次，不做循环重试（§5.1）。
 *
 * 注意：T-01（§5.1）是全车载侧的唯一前置依赖；本类按「共享基础设施」实现，
 * 若 5.1 归其他同事负责，需与此实现对齐合并。
 */
final class SimhubTokenManager
{
    public function __construct() {}

    /**
     * 取指定终端的有效 token（不足续期余量时自动重换）。
     */
    public function token(string $deviceCode): string
    {
        $cached = Cache::get($this->cacheKey($deviceCode));

        if (is_array($cached)
            && isset($cached['token'], $cached['expires_at'])
            && $cached['expires_at'] > now()->getTimestamp() + $this->renewAhead()
        ) {
            return (string) $cached['token'];
        }

        return $this->refresh($deviceCode);
    }

    /**
     * 清除缓存（收到 401 时调用，重换一次后重试一次，§5.1）。
     */
    public function invalidate(string $deviceCode): void
    {
        Cache::forget($this->cacheKey($deviceCode));
    }

    /**
     * 调 T-01 换新 token 并写入缓存。
     */
    private function refresh(string $deviceCode): string
    {
        $secret = $this->secret($deviceCode);
        // 真实终端要求带 timestamp 与 sign（md5(deviceCode + timestamp + secret)），
        // 模拟器在两者都存在时校验，时间戳偏差超 300 秒拒绝（§5.1）——
        // 主系统按真实终端口径携带，联调即验证签名链路。
        $timestamp = (string) now()->getTimestamp();

        $response = Http::connectTimeout($this->connectTimeout())
            ->timeout($this->timeout())
            ->acceptJson()
            ->post($this->baseUrl().'/internal/v1/terminal/token', [
                'deviceCode' => $deviceCode,
                'secret' => $secret,
                'timestamp' => $timestamp,
                'sign' => md5($deviceCode.$timestamp.$secret),
            ]);

        $payload = $response->json();

        if ($response->status() !== 200 || ! is_array($payload) || ($payload['code'] ?? null) !== 0) {
            Log::channel('exception')->error('SimHub T-01 换取 token 失败', [
                'device_code' => $deviceCode,
                'http_status' => $response->status(),
                'simhub_code' => $payload['code'] ?? null,
            ]);

            throw SimhubException::fromResponse(
                (int) ($payload['code'] ?? 500),
                $response->status(),
                '车载终端鉴权失败',
            );
        }

        $token = (string) data_get($payload, 'data.token', '');
        $ttl = $this->tokenTtl() - $this->renewAhead();

        Cache::put($this->cacheKey($deviceCode), [
            'token' => $token,
            'expires_at' => now()->getTimestamp() + $ttl,
        ], $ttl);

        return $token;
    }

    /**
     * 终端密钥：配置优先，未配置时按 §5.1 公式派生（密钥不写日志，§2.3）。
     */
    private function secret(string $deviceCode): string
    {
        $configured = (string) config('services.simhub.terminal_secrets', '');

        if ($configured === '') {
            $configured = (string) config('services.simhub.terminal_secret', '');
        }

        foreach (array_filter(explode(',', $configured)) as $pair) {
            [$code, $value] = array_pad(explode('=', $pair, 2), 2, '');
            if (trim($code) === $deviceCode && $value !== '') {
                return trim($value);
            }
        }

        return 'sim-'.substr(md5('simhub-terminal|'.$deviceCode), 0, 16);
    }

    private function cacheKey(string $deviceCode): string
    {
        $prefix = (string) config('services.simhub.token_cache_prefix', '');

        return ($prefix !== '' ? $prefix : 'eccis:ext:simhub:token:').$deviceCode;
    }

    private function baseUrl(): string
    {
        $baseUrl = rtrim((string) config('services.simhub.base_url', ''), '/');

        if ($baseUrl === '') {
            throw new SimhubException(0, 0, '未配置 SimHub 地址（SIMHUB_BASE_URL）');
        }

        return $baseUrl;
    }

    private function connectTimeout(): int
    {
        return (int) config('services.simhub.connect_timeout', 2);
    }

    private function timeout(): int
    {
        return (int) config('services.simhub.timeout', 5);
    }

    private function tokenTtl(): int
    {
        return (int) config('services.simhub.token_ttl', 7200);
    }

    private function renewAhead(): int
    {
        return (int) config('services.simhub.token_renew_ahead', 300);
    }
}
