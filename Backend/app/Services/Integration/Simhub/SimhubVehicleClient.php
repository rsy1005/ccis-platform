<?php

namespace App\Services\Integration\Simhub;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SimHub 车载侧 HTTP 客户端（/internal/v1，Bearer token 鉴权）。
 *
 * 通用约定（主系统调用模拟器接口文档）：
 * - 响应外壳 { code, message, data, serverTime }，code=0 成功，非 0 时 data=null（§2.4）；
 * - 超时：连接 2s、总 5s（§8.3）；
 * - 重试：仅 5xx/超时，指数退避 1s/2s/4s，最多 3 次（§7.1 / §8.3）；
 *   601/602 是调用方问题，绝不重试（§7.1）；
 * - 401：清 token 缓存、重换一次后重试一次，再失败即上报，不做循环重试（§5.1）。
 *
 * 拉取类查询使用配置的默认终端身份换取 token（假设 A1，见交付说明）。
 */
final class SimhubVehicleClient
{
    public function __construct(private readonly SimhubTokenManager $tokens) {}

    /**
     * M-07 车载设备报警（文档B §5.7）。
     *
     * 响应元素：alarmCode / alarmLevel(HIGH|MEDIUM) / alarmMessage / alarmAt。
     * alarmLevel 只有 HIGH / MEDIUM；按当前体征生成，会随病情变化。
     *
     * @return list<array{alarmCode: string, alarmLevel: string, alarmMessage: string, alarmAt: string}>
     */
    public function alarms(string $vehicleCode): array
    {
        return $this->listOf($this->request('GET', '/internal/v1/devices/alarms', ['vehicleCode' => $vehicleCode]));
    }

    /**
     * V-01 摄像头台账（文档B §5.8）。
     *
     * vehicleCode 不传返回全部车辆摄像头（默认 4 车 8 路），同步时按车逐个拉（§5.8）。
     * 响应元素：deviceCode / deviceType(CAMERA_PTZ|CAMERA_IP) / installPosition /
     * resolution / online / lastOnlineAt。
     */
    public function cameras(string $vehicleCode): array
    {
        return $this->listOf($this->request('GET', '/internal/v1/videos/cameras', ['vehicleCode' => $vehicleCode]));
    }

    /**
     * V-02 实时取流（文档B §5.9）。
     *
     * 关键约束：streamUrl 带时效令牌，10 分钟过期（§5.9）——地址不落库，
     * 播放前才取，必须连同 streamExpireAt 一起返回给前端。
     */
    public function stream(string $deviceCode): array
    {
        return $this->request('GET', '/internal/v1/videos/stream', ['deviceCode' => $deviceCode]);
    }

    /**
     * T-02 120 派车单（文档B §5.10）。
     *
     * taskStatus 传 null 拉全部（用于完结单全量对齐）；否则只拉指定状态。
     * 终端只读，主系统不得回写派车单（§5.10 红线）。
     */
    public function tasks(?string $taskStatus, int $page = 1, int $pageSize = 100): array
    {
        $query = array_filter([
            'taskStatus' => $taskStatus,
            'page' => $page,
            'pageSize' => min($pageSize, 200), // pageSize 上限 200（文档A §3.5）
        ], fn ($v) => $v !== null && $v !== '');

        return $this->request('GET', '/internal/v1/terminal/tasks', $query);
    }

    /**
     * T-12 任务节点查询（文档B §5.11）。
     *
     * 返回按上报顺序的节点：node(DISPATCH/ARRIVE_SCENE/PATIENT_ONBOARD/ARRIVE_HOSPITAL)、
     * occurredAt、operator。只核对不覆盖（§5.11）。
     */
    public function taskNodes(string $taskNo): array
    {
        return $this->listOf($this->request('GET', "/internal/v1/terminal/tasks/{$taskNo}/nodes"));
    }

    /**
     * C-04 终端台账（文档B §5.12）。
     *
     * 响应元素：deviceCode / model / firmware / simNo / installDate；
     * firmware/simNo/installDate 本地无列，仅详情展示，不入库（§5.12）。
     */
    public function terminalDevices(): array
    {
        return $this->listOf($this->request('GET', '/internal/v1/terminal/devices'));
    }

    /**
     * 通用请求：token 注入、401 重换重试一次、5xx/超时指数退避、外壳解包。
     *
     * @return mixed 模拟器 data 字段内容
     */
    private function request(string $method, string $path, array $query = []): mixed
    {
        $baseUrl = rtrim((string) config('services.simhub.base_url', ''), '/');
        $deviceCode = trim((string) config('services.simhub.default_device_code', ''));
        $maxRetries = max(0, (int) config('services.simhub.retry_max', 3));

        if ($baseUrl === '') {
            throw new SimhubException(0, 0, '未配置 SimHub 地址（SIMHUB_BASE_URL）');
        }

        if ($deviceCode === '') {
            throw new SimhubException(0, 0, '未配置 SimHub 默认终端（SIMHUB_DEFAULT_DEVICE_CODE），无法换取车载侧 token');
        }

        $retries = 0;
        $retried401 = false;

        while (true) {
            try {
                $response = Http::connectTimeout((int) config('services.simhub.connect_timeout', 2))
                    ->timeout((int) config('services.simhub.timeout', 5))
                    ->acceptJson()
                    ->withToken($this->tokens->token($deviceCode))
                    ->{$method}($baseUrl.$path, $query);
            } catch (ConnectionException $e) {
                // 超时/连接失败：可重试，退避 1s/2s/4s（§7.1）
                if ($retries >= $maxRetries) {
                    Log::channel('exception')->error('SimHub 请求超时放弃重试', ['path' => $path]);
                    throw SimhubException::timeout($method, $path, $e);
                }
                sleep(2 ** $retries);
                $retries++;

                continue;
            }

            $simhubCode = (int) ($response->json('code') ?? 0);
            $simhubMessage = (string) ($response->json('message') ?? '');

            // 401：清缓存重换 token 后重试一次（§5.1），再失败不循环重试
            if ($response->status() === 401 || $simhubCode === 401) {
                if ($retried401) {
                    throw SimhubException::fromResponse(401, $response->status(), '车载侧鉴权失败（重换 token 后仍 401）');
                }
                $this->tokens->invalidate($deviceCode);
                $retried401 = true;

                continue;
            }

            // 5xx：可重试（§7.1）
            if ($response->status() >= 500 || $simhubCode === 500) {
                if ($retries >= $maxRetries) {
                    throw SimhubException::fromResponse(
                        $simhubCode !== 0 ? $simhubCode : 500,
                        $response->status(),
                        $simhubMessage !== '' ? $simhubMessage : 'SimHub 服务内部错误',
                    );
                }
                sleep(2 ** $retries);
                $retries++;

                continue;
            }

            // 4xx（400/404 等）：业务码语义映射，不重试
            if ($response->status() !== 200 || $simhubCode !== 0) {
                throw SimhubException::fromResponse(
                    $simhubCode !== 0 ? $simhubCode : $response->status(),
                    $response->status(),
                    $simhubMessage !== '' ? $simhubMessage : sprintf('SimHub 返回 HTTP %d', $response->status()),
                );
            }

            // code=0 成功（§2.4）；空列表也是 code=0，list=[] 由调用方按空态处理
            return $response->json('data');
        }
    }

    /**
     * 列表类响应解包（文档A §3.5 统一分页）：data 为 {list, total, page, pageSize}
     * 时取 list；兼容裸数组形态。2026-11-06 联调取证：M-07/V-01/C-04/T-12 的 data
     * 均为分页对象，直接 foreach 会把 list 当成一条残缺记录整体跳过。
     */
    private function listOf(mixed $data): array
    {
        if (is_array($data) && array_key_exists('list', $data) && is_array($data['list'])) {
            return $data['list'];
        }

        return is_array($data) ? $data : [];
    }
}
