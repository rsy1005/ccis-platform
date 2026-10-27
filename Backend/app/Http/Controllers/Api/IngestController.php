<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ingest\IngestEnvelopeRequest;
use App\Http\Responses\IngestAckResponse;
use App\Models\SourceRegistry;
use App\Services\Ingest\IngestService;
use Illuminate\Http\JsonResponse;

/**
 * 统一接入端点（基线详细设计 §7.2 UnifiedEventIngressPort）。
 *
 * 所有外部来源共用一个端点，靠来源凭据识别身份；
 * Controller 只负责接收请求、调用 Service、返回统一结果。
 */
class IngestController extends Controller
{
    public function __construct(
        private readonly IngestService $ingest,
        private readonly IngestAckResponse $ackResponse,
    ) {}

    public function __invoke(IngestEnvelopeRequest $request): JsonResponse
    {
        /** @var SourceRegistry $source */
        $source = $request->attributes->get('source');

        $result = $this->ingest->accept($request->all(), $source);

        return $this->ackResponse->make($result, $source, $request->input('traceId'));
    }
}
