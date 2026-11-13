<?php

namespace App\Services\Simhub;

/**
 * SimHub 接入配置（接口文档 §2.1 / §2.3 / §8.3）。
 *
 * 联调环境从 config/services.php 读取；正式接入时 base_url、app_id、
 * app_secret 应由 sys_platform_integration（code=HIP_WEIYUAN）解密下发，
 * 本类只作为读取入口，不把密钥写入日志或响应。
 */
final class SimhubConfig
{
    public function baseUrl(): string
    {
        return rtrim((string) config('services.simhub.base_url', ''), '/');
    }

    public function hospitalBaseUrl(): string
    {
        return $this->baseUrl().$this->normalizePath((string) config('services.simhub.hospital_base_path', '/api/v1'));
    }

    public function terminalBaseUrl(): string
    {
        return $this->baseUrl().$this->normalizePath((string) config('services.simhub.terminal_base_path', '/internal/v1'));
    }

    public function appId(): string
    {
        return (string) config('services.simhub.app_id', '');
    }

    public function appSecret(): string
    {
        return (string) config('services.simhub.app_secret', '');
    }

    /**
     * 车载侧一机一密：未配置统一密钥时按文档派生。
     */
    public function terminalSecret(string $deviceCode): string
    {
        $configured = (string) config('services.simhub.terminal_secret', '');

        if ($configured !== '') {
            return $configured;
        }

        return 'sim-'.substr(md5('simhub-terminal|'.$deviceCode), 0, 16);
    }

    public function connectTimeout(): int
    {
        return max(1, (int) config('services.simhub.connect_timeout', 2));
    }

    public function timeout(): int
    {
        return max(1, (int) config('services.simhub.timeout', 5));
    }

    public function retryMax(): int
    {
        return max(1, (int) config('services.simhub.retry_max', 3));
    }

    public function retrySleepMs(): int
    {
        return max(0, (int) config('services.simhub.retry_sleep_ms', 1000));
    }

    public function tokenTtl(): int
    {
        return max(60, (int) config('services.simhub.token_ttl', 7200));
    }

    private function normalizePath(string $path): string
    {
        $path = trim($path);

        if ($path === '') {
            return '';
        }

        return '/'.trim($path, '/');
    }
}
