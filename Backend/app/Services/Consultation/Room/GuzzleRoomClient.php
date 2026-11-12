<?php

namespace App\Services\Consultation\Room;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 会诊室 HTTP 客户端实现（4.3.29：裸 JSON 响应，无统一外壳）。
 *
 * 超时口径（用户确认）：连接 2s、总 5s——发起会诊是同步接口，
 * 宁可快速失败走 PLACEHOLDER 待重试，不让救护车端干等。
 */
class GuzzleRoomClient implements RoomClientInterface
{
    public function createRoom(string $consultNo, string $ownerUserId, string $ownerName, ?string $roomName): array
    {
        $baseUrl = rtrim((string) config('services.teleconsultation.base_url', ''), '/');

        if ($baseUrl === '' || (string) config('services.teleconsultation.service_token', '') === '') {
            return $this->failure('会诊室服务未配置', null);
        }

        $payload = [
            'consultNo' => $consultNo,
            'ownerUserId' => $ownerUserId,
            'ownerName' => $ownerName,
        ];

        if ($roomName !== null && $roomName !== '') {
            $payload['roomName'] = $roomName;
        }

        Log::channel('api')->info('调用会诊室建房', ['consult_no' => $consultNo]);

        try {
            $response = Http::connectTimeout($this->connectTimeout())
                ->timeout($this->timeout())
                ->withOptions(['verify' => $this->verifyOption()])
                ->withHeaders($this->headers())
                ->post($baseUrl.'/api/rooms', $payload);
        } catch (Throwable $e) {
            Log::channel('exception')->error('会诊室建房调用异常', [
                'consult_no' => $consultNo,
                'message' => $e->getMessage(),
            ]);

            return $this->failure('会诊室连接失败：'.$e->getMessage(), null);
        }

        if ($response->status() !== 200) {
            Log::channel('api')->warning('会诊室建房返回非 200', [
                'consult_no' => $consultNo,
                'http_status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 500),
            ]);

            return $this->failure('会诊室返回 HTTP '.$response->status(), null);
        }

        return [
            'ok' => true,
            'data' => $response->json() ?? [],
            'error' => null,
        ];
    }

    /**
     * 结束房间（DELETE /api/rooms/{sessionId}）。
     *
     * 404 视为房间已不存在（幂等成功），其余非 200 视为失败。
     */
    public function deleteRoom(string $sessionId): array
    {
        $baseUrl = rtrim((string) config('services.teleconsultation.base_url', ''), '/');

        if ($baseUrl === '' || (string) config('services.teleconsultation.service_token', '') === '') {
            return $this->failure('会诊室服务未配置', null);
        }

        Log::channel('api')->info('调用会诊室结束房间', ['session_id' => $sessionId]);

        try {
            $response = Http::connectTimeout($this->connectTimeout())
                ->timeout($this->timeout())
                ->withOptions(['verify' => $this->verifyOption()])
                ->withHeaders($this->headers())
                ->delete($baseUrl.'/api/rooms/'.urlencode($sessionId));
        } catch (Throwable $e) {
            Log::channel('exception')->error('会诊室结束房间调用异常', [
                'session_id' => $sessionId,
                'message' => $e->getMessage(),
            ]);

            return $this->failure('会诊室连接失败：'.$e->getMessage(), null);
        }

        if ($response->status() === 404) {
            // 房间已不存在：按幂等成功处理
            return ['ok' => true, 'data' => [], 'error' => null];
        }

        if ($response->status() !== 200) {
            Log::channel('api')->warning('会诊室结束房间返回非 200', [
                'session_id' => $sessionId,
                'http_status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 500),
            ]);

            return $this->failure('会诊室返回 HTTP '.$response->status(), null);
        }

        return [
            'ok' => true,
            'data' => $response->json() ?? [],
            'error' => null,
        ];
    }

    /**
     * 房间探活（GET /api/rooms/{sessionId}）。
     *
     * 404 显式标记 notFound，供调用方按同一 consultNo 重建；
     * 其余非 200 视为服务不可用。
     */
    public function getRoom(string $sessionId): array
    {
        $baseUrl = rtrim((string) config('services.teleconsultation.base_url', ''), '/');

        if ($baseUrl === '' || (string) config('services.teleconsultation.service_token', '') === '') {
            return $this->probeFailure('会诊室服务未配置');
        }

        Log::channel('api')->info('调会诊室探活房间', ['session_id' => $sessionId]);

        try {
            $response = Http::connectTimeout($this->connectTimeout())
                ->timeout($this->timeout())
                ->withOptions(['verify' => $this->verifyOption()])
                ->withHeaders($this->headers())
                ->get($baseUrl.'/api/rooms/'.urlencode($sessionId));
        } catch (Throwable $e) {
            Log::channel('exception')->error('会诊室探活调用异常', [
                'session_id' => $sessionId,
                'message' => $e->getMessage(),
            ]);

            return $this->probeFailure('会诊室连接失败：'.$e->getMessage());
        }

        if ($response->status() === 404) {
            return [
                'ok' => false,
                'notFound' => true,
                'data' => [],
                'error' => '房间不存在',
            ];
        }

        if ($response->status() !== 200) {
            Log::channel('api')->warning('会诊室探活返回非 200', [
                'session_id' => $sessionId,
                'http_status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 500),
            ]);

            return $this->probeFailure('会诊室返回 HTTP '.$response->status());
        }

        return [
            'ok' => true,
            'notFound' => false,
            'data' => $response->json() ?? [],
            'error' => null,
        ];
    }

    /**
     * 现签入会链接（POST /api/rooms/{sessionId}/join-link）。
     *
     * 只转调会诊室签发；成功时 data 为会诊室原始响应（joinUrl / expireAt / role）。
     */
    public function createJoinLink(string $sessionId, string $userId, string $role, string $name): array
    {
        $baseUrl = rtrim((string) config('services.teleconsultation.base_url', ''), '/');

        if ($baseUrl === '' || (string) config('services.teleconsultation.service_token', '') === '') {
            return $this->failure('会诊室服务未配置', null);
        }

        Log::channel('api')->info('调会诊室现签入会链接', [
            'session_id' => $sessionId,
            'user_id' => $userId,
            'role' => $role,
        ]);

        try {
            $response = Http::connectTimeout($this->connectTimeout())
                ->timeout($this->timeout())
                ->withOptions(['verify' => $this->verifyOption()])
                ->withHeaders($this->headers())
                ->post($baseUrl.'/api/rooms/'.urlencode($sessionId).'/join-link', [
                    'userId' => $userId,
                    'role' => $role,
                    'name' => $name,
                ]);
        } catch (Throwable $e) {
            Log::channel('exception')->error('会诊室现签入会链接调用异常', [
                'session_id' => $sessionId,
                'user_id' => $userId,
                'message' => $e->getMessage(),
            ]);

            return $this->failure('会诊室连接失败：'.$e->getMessage(), null);
        }

        if ($response->status() !== 200) {
            Log::channel('api')->warning('会诊室现签入会链接返回非 200', [
                'session_id' => $sessionId,
                'user_id' => $userId,
                'http_status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 500),
            ]);

            return $this->failure('会诊室返回 HTTP '.$response->status(), null);
        }

        return [
            'ok' => true,
            'data' => $response->json() ?? [],
            'error' => null,
        ];
    }

    /**
     * @return array{ok: bool, data: array<string, mixed>, error: ?string}
     */
    private function failure(string $error, ?array $data): array
    {
        return ['ok' => false, 'data' => $data ?? [], 'error' => $error];
    }

    /**
     * @return array{ok: bool, notFound: bool, data: array<string, mixed>, error: ?string}
     */
    private function probeFailure(string $error): array
    {
        return ['ok' => false, 'notFound' => false, 'data' => [], 'error' => $error];
    }

    /**
     * HTTPS 证书校验选项。
     *
     * PHP 未配置 curl.cainfo 时（Windows 常见），cURL 会报 error 60，
     * 这里优先使用 config 指定的 CA 包（项目内置 resources/certs/cacert.pem），
     * 找不到时回退系统默认 CA。
     */
    private function verifyOption(): bool|string
    {
        $configured = trim((string) config('services.teleconsultation.ca_bundle', ''));

        if ($configured !== '') {
            $isAbsolute = str_starts_with($configured, '/')
                || preg_match('/^[A-Za-z]:[\\\\\\/]/', $configured) === 1;
            $path = $isAbsolute ? $configured : base_path($configured);

            if (is_file($path)) {
                return $path;
            }
        }

        return true;
    }

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        return [
            'X-Service-Token' => (string) config('services.teleconsultation.service_token'),
            'Accept' => 'application/json',
        ];
    }

    private function connectTimeout(): int
    {
        return max(1, (int) config('services.teleconsultation.connect_timeout', 2));
    }

    private function timeout(): int
    {
        return max(1, (int) config('services.teleconsultation.timeout', 5));
    }
}
