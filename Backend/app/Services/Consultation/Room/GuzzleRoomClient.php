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
     * @return array{ok: bool, data: array<string, mixed>, error: ?string}
     */
    private function failure(string $error, ?array $data): array
    {
        return ['ok' => false, 'data' => $data ?? [], 'error' => $error];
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
