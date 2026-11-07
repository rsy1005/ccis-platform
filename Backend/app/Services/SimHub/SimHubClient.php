<?php

namespace App\Services\SimHub;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 模拟器车载侧查询客户端（主系统调用模拟器接口文档 §5.2～§5.6）。
 *
 * 统一处理 Bearer 令牌、401 重换一次、5xx/超时重试与错误码映射。
 * 返回的是模拟器 data 原始数组，字段映射由各业务 Service 负责。
 */
class SimHubClient
{
    public function __construct(
        private readonly SimHubTokenProvider $tokens,
    ) {}

    /**
     * 轨迹查询（G-02 GET /internal/v1/vehicles/{code}/track）。
     *
     * @return array<int, array<string, mixed>>
     */
    public function track(string $vehicleCode, string $deviceCode, int $maxPoints = 500): array
    {
        $data = $this->get(
            '/internal/v1/vehicles/'.rawurlencode($vehicleCode).'/track',
            ['maxPoints' => min(1000, max(1, $maxPoints))],
            $deviceCode,
        );

        if ($data === null) {
            return [];
        }

        if (array_is_list($data)) {
            return $data;
        }

        return is_array($data['list'] ?? null) ? $data['list'] : [];
    }

    /**
     * 里程与工时（G-04 GET /internal/v1/vehicles/{code}/mileage）。
     *
     * @return array<string, mixed>
     */
    public function mileage(string $vehicleCode, string $deviceCode): array
    {
        $data = $this->get(
            '/internal/v1/vehicles/'.rawurlencode($vehicleCode).'/mileage',
            [],
            $deviceCode,
        );

        return $data ?? [];
    }

    /**
     * 车载监护最新一条（M-01 GET /internal/v1/vitals/latest）。
     *
     * 404（车辆未绑定患者）是正常空状态，返回 null，不报错。
     *
     * @return array<string, mixed>|null
     */
    public function latestVital(string $vehicleCode, string $deviceCode): ?array
    {
        return $this->get(
            '/internal/v1/vitals/latest',
            ['vehicleCode' => $vehicleCode],
            $deviceCode,
            true,
        );
    }

    /**
     * 车辆台账分页（GET /internal/v1/vehicles，接口文档 §5.2）。
     *
     * 台账是全局列表，deviceCode 仅用于换取 Bearer 令牌，不参与列表查询参数；
     * page 从 1 起、pageSize 上限 200；翻页超出时 list 为空但 total 仍真实，
     * 由调用方以 total 判断是否拉完。
     *
     * @return array{list: array<int, array<string, mixed>>, total: int, page: int, pageSize: int}
     */
    public function vehicles(int $page, int $pageSize, string $deviceCode): array
    {
        $data = $this->get(
            '/internal/v1/vehicles',
            ['page' => max(1, $page), 'pageSize' => min(200, max(1, $pageSize))],
            $deviceCode,
        );

        if ($data === null) {
            return ['list' => [], 'total' => 0, 'page' => $page, 'pageSize' => $pageSize];
        }

        return [
            'list' => is_array($data['list'] ?? null) ? $data['list'] : [],
            'total' => (int) ($data['total'] ?? 0),
            'page' => (int) ($data['page'] ?? $page),
            'pageSize' => (int) ($data['pageSize'] ?? $pageSize),
        ];
    }

    /**
     * 车辆状态（G-03 GET /internal/v1/vehicles/{code}/status，接口文档 §5.3）。
     *
     * @return array<string, mixed>  accStatus / doorStatus / powerStatus
     */
    public function vehicleStatus(string $vehicleCode, string $deviceCode): array
    {
        $data = $this->get(
            '/internal/v1/vehicles/'.rawurlencode($vehicleCode).'/status',
            [],
            $deviceCode,
        );

        return $data ?? [];
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>|null
     */
    private function get(string $path, array $query, string $deviceCode, bool $notFoundAsEmpty = false): ?array
    {
        $response = $this->send($path, $query, $this->tokens->token($deviceCode));

        if ($response->status() === 401) {
            // token 过期/失效：清缓存重换一次后重试一次，不循环重试
            $this->tokens->forget($deviceCode);
            $response = $this->send($path, $query, $this->tokens->token($deviceCode));
        }

        $body = $response->json();
        $body = is_array($body) ? $body : [];
        $code = (int) ($body['code'] ?? -1);

        if ($response->status() < 400 && $code === 0) {
            $data = $body['data'] ?? null;

            return is_array($data) ? $data : null;
        }

        if ($notFoundAsEmpty && ($code === 404 || $response->status() === 404)) {
            Log::channel('api')->info('模拟器车载监护为空状态', [
                'path' => $path,
                'http_status' => $response->status(),
            ]);

            return null;
        }

        Log::channel('api')->warning('模拟器接口返回失败', [
            'path' => $path,
            'http_status' => $response->status(),
            'upstream_code' => $code,
            'body' => mb_substr($response->body(), 0, 500),
        ]);

        throw SimHubErrorMapper::toException($code, $response->status());
    }

    /**
     * 仅 5xx/超时重试，最多 3 次（退避 1s/2s）；4xx 立即返回。
     */
    private function send(string $path, array $query, string $token): Response
    {
        $url = $this->baseUrl().$path;
        $attempts = max(1, (int) config('simhub.retry_attempts', 3));

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                $response = Http::connectTimeout($this->connectTimeout())
                    ->timeout($this->timeout())
                    ->withToken($token)
                    ->acceptJson()
                    ->get($url, $query);
            } catch (Throwable $e) {
                if ($attempt < $attempts) {
                    usleep($attempt * 1000000);

                    continue;
                }

                Log::channel('exception')->error('模拟器接口调用异常', [
                    'path' => $path,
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
