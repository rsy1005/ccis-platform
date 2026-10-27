<?php

namespace App\Http\Responses;

use App\Enums\ResponseCode;
use App\Models\SourceRegistry;
use App\Services\Ingest\AckCode;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

/**
 * 统一接入的响应装配。
 *
 * 把 Service 返回的 ACK 结果转换成统一 Result 结构；
 * 保留 ACK 语义（放在 data.ack）与业务错误分类（data.error），
 * 使外部来源仍能按 ACK 判断处理结果。
 */
class IngestAckResponse
{
    /**
     * @param  array<string,mixed>  $result
     */
    public function make(array $result, SourceRegistry $source, ?string $traceId): JsonResponse
    {
        $ack = $result['ack'] ?? AckCode::REJECTED;
        $data = $this->data($result, $source, $traceId);

        return match ($ack) {
            AckCode::ACCEPTED,
            AckCode::APPLIED,
            AckCode::DUPLICATE => Result::success($this->successMessage($ack), $data),

            AckCode::REVIEW_REQUIRED => Result::error(
                ResponseCode::BUSINESS_ERROR,
                $result['message'] ?? '同一信封标识但内容不同，待人工复核',
                $data,
                409
            ),

            AckCode::RETRYABLE_ERROR => Result::error(
                ResponseCode::SYSTEM_ERROR,
                $result['message'] ?? '当前可重试',
                $data,
                503
            ),

            default => Result::error(
                $this->errorCode($result),
                $result['message'] ?? null,
                $data,
                $this->errorStatus($result)
            ),
        };
    }

    /**
     * @param  array<string,mixed>  $result
     * @return array<string,mixed>
     */
    private function data(array $result, SourceRegistry $source, ?string $traceId): array
    {
        $data = [
            'ack' => $result['ack'] ?? AckCode::REJECTED,
            'contractId' => $source->contract_id,
            'sourceSystemId' => $source->source_system_id,
            // 响应中回传服务端确认的县域归属，便于来源侧核对
            'countyId' => $source->county_id,
            'observations' => $result['observations'] ?? 0,
            'traceId' => $traceId,
        ];

        if (isset($result['kind'])) {
            $data['error'] = $result['kind'];
        }
        if (isset($result['message'])) {
            $data['message'] = $result['message'];
        }
        if (isset($result['existing'])) {
            $data['existing'] = (bool) $result['existing'];
        }
        if (isset($result['inbox'])) {
            $data['inboxId'] = $result['inbox']->id;
            $data['stage'] = $result['inbox']->stage;
        }

        return $data;
    }

    private function successMessage(string $ack): string
    {
        return match ($ack) {
            AckCode::ACCEPTED => '已接收，待异步应用',
            AckCode::APPLIED => '已完成幂等应用',
            AckCode::DUPLICATE => '重复报文，返回既有结果',
            default => '成功',
        };
    }

    /**
     * @param  array<string,mixed>  $result
     */
    private function errorCode(array $result): ResponseCode
    {
        return ($result['kind'] ?? null) === AckCode::KIND_AUTH
            ? ResponseCode::UNAUTHORIZED
            : ResponseCode::PARAM_ERROR;
    }

    /**
     * @param  array<string,mixed>  $result
     */
    private function errorStatus(array $result): int
    {
        return ($result['kind'] ?? null) === AckCode::KIND_AUTH ? 401 : 422;
    }
}
