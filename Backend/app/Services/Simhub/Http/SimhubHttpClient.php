<?php

namespace App\Services\Simhub\Http;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Services\Simhub\SimhubConfig;
use App\Services\Simhub\Support\SimhubValue;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * SimHub 统一 HTTP 客户端（接口文档 §2.1 / §2.2 / §2.4）。
 *
 * 负责把模拟器的 8 项差异压在 Client 层：
 *   - 方法：资源化 GET（个别 POST）；
 *   - 鉴权：医院侧 X-App-Id/X-App-Secret；车载侧 Bearer token；
 *   - 外壳：{ code, message, data, serverTime } 解包；
 *   - 错误：非 0 抛适配层异常，由 SimhubErrorMapper 转本地码；
 *   - 机构参数：模拟器单实例单机构，请求时丢弃；
 *   - 重试：仅 5xx/超时，最多 3 次，指数退避。
 */
final class SimhubHttpClient
{
    public const SIDE_HOSPITAL = 'hospital';

    public const SIDE_TERMINAL = 'terminal';

    public function __construct(
        private readonly SimhubConfig $config,
        private readonly TerminalTokenService $tokens,
    ) {}

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>|null notFoundAsNull=true 时 404 返回 null
     */
    public function get(
        string $side,
        string $path,
        array $query = [],
        ?string $deviceCode = null,
        string $apiNo = '',
        bool $notFoundAsNull = false,
    ): ?array {
        return $this->request('GET', $side, $path, $query, $deviceCode, $apiNo, $notFoundAsNull);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>|null
     */
    public function post(
        string $side,
        string $path,
        array $body = [],
        ?string $deviceCode = null,
        string $apiNo = '',
        bool $notFoundAsNull = false,
    ): ?array {
        return $this->request('POST', $side, $path, $body, $deviceCode, $apiNo, $notFoundAsNull);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    private function request(
        string $method,
        string $side,
        string $path,
        array $payload,
        ?string $deviceCode,
        string $apiNo,
        bool $notFoundAsNull,
    ): ?array {
        $side = $this->assertSide($side);
        $deviceCode = $side === self::SIDE_TERMINAL ? $this->assertDeviceCode($deviceCode) : null;
        $requestId = (string) Str::uuid();
        $url = $this->baseUrl($side).'/'.ltrim($path, '/');
        $startedAt = microtime(true);

        try {
            $response = $this->send($method, $side, $url, $payload, $deviceCode, $requestId);

            if ($side === self::SIDE_TERMINAL && $response->status() === 401) {
                // token 过期重换一次；凭据错时第二次仍 401，直接映射 50008，不再重试
                $this->tokens->refresh($deviceCode);
                $response = $this->send($method, $side, $url, $payload, $deviceCode, $requestId);
            }
        } catch (ConnectionException $exception) {
            Log::channel('api')->error('SimHub 接口连接失败', [
                'api_no' => $apiNo,
                'side' => $side,
                'path' => '/'.ltrim($path, '/'),
                'request_id' => $requestId,
                'error' => $exception->getMessage(),
            ]);

            throw new BusinessException('医院平台暂不可用，请稍后重试', ResponseCode::THIRD_PARTY_TIMEOUT, null, 503);
        }

        $responsePayload = $response->json();

        if (! is_array($responsePayload) || ! array_key_exists('code', $responsePayload)) {
            $this->writeLog($apiNo, $side, $path, $response, null, $requestId, $startedAt);

            throw new BusinessException('医院平台暂不可用：响应结构异常', ResponseCode::THIRD_PARTY_TIMEOUT, null, 503);
        }

        $code = (int) $responsePayload['code'];

        $this->writeLog($apiNo, $side, $path, $response, $code, $requestId, $startedAt);

        if ($code === 0) {
            $data = $responsePayload['data'] ?? [];

            return is_array($data) ? $data : [];
        }

        if ($code === 404 && $notFoundAsNull) {
            return null;
        }

        throw SimhubErrorMapper::exception($code, (string) ($responsePayload['message'] ?? ''), $apiNo);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function send(
        string $method,
        string $side,
        string $url,
        array $payload,
        ?string $deviceCode,
        string $requestId,
    ): Response {
        $pending = Http::withHeaders($this->headers($side, $deviceCode, $requestId))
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
            );

        return $method === 'GET'
            ? $pending->get($url, $payload)
            : $pending->post($url, $payload);
    }

    /**
     * @return array<string, string>
     */
    private function headers(string $side, ?string $deviceCode, string $requestId): array
    {
        $headers = [
            'Accept' => 'application/json',
            'X-Request-Id' => $requestId,
        ];

        if ($side === self::SIDE_HOSPITAL) {
            $headers['X-App-Id'] = $this->config->appId();
            $headers['X-App-Secret'] = $this->config->appSecret();

            return $headers;
        }

        $headers['Authorization'] = 'Bearer '.$this->tokens->token((string) $deviceCode);

        return $headers;
    }

    private function baseUrl(string $side): string
    {
        return $side === self::SIDE_HOSPITAL
            ? $this->config->hospitalBaseUrl()
            : $this->config->terminalBaseUrl();
    }

    private function assertSide(string $side): string
    {
        if (! in_array($side, [self::SIDE_HOSPITAL, self::SIDE_TERMINAL], true)) {
            throw new BusinessException('SimHub 接入配置错误：未知的鉴权侧 '.$side, ResponseCode::CONFIG_ERROR);
        }

        return $side;
    }

    private function assertDeviceCode(?string $deviceCode): string
    {
        $deviceCode = trim((string) $deviceCode);

        if ($deviceCode === '') {
            throw new BusinessException('车载设备编码 deviceCode 不能为空', ResponseCode::PARAM_ERROR, null, 422);
        }

        return $deviceCode;
    }

    private function writeLog(
        string $apiNo,
        string $side,
        string $path,
        Response $response,
        ?int $code,
        string $requestId,
        float $startedAt,
    ): void {
        Log::channel('api')->info('SimHub 接口调用', [
            'api_no' => $apiNo,
            'side' => $side,
            'path' => '/'.ltrim($path, '/'),
            'request_id' => $requestId,
            'http_status' => $response->status(),
            'code' => $code,
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'server_time' => SimhubValue::string($response->json('serverTime')),
        ]);
    }
}
