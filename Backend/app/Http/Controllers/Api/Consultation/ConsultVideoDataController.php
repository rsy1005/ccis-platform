<?php

namespace App\Http\Controllers\Api\Consultation;

use App\Http\Controllers\Controller;
use App\Services\Consultation\ConsultVideoDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 会诊室数据回调（/openapi/video/consults/{consultNo}/*）。
 *
 * 会诊室不持有患者数据，房间界面的患者面板与监护面板转调这里取数。
 * 鉴权用 X-Service-Token（与 /internal/v1 同一套内部服务凭据），只对服务间调用开放。
 *
 * 响应体不使用统一外壳（code/msg/data）：会诊室按固定契约直接反序列化顶层字段
 * （consultId / patient / items / points…），套外壳会导致字段全部落到 null。
 */
class ConsultVideoDataController extends Controller
{
    public function __construct(
        private readonly ConsultVideoDataService $consultVideoData
    ) {}

    /**
     * 患者上下文（GET /openapi/video/consults/{consultNo}/patient）。
     */
    public function patient(Request $request, string $consultNo): JsonResponse
    {
        return response()->json($this->consultVideoData->patient($consultNo));
    }

    /**
     * 最新体征快照（GET /openapi/video/consults/{consultNo}/vitals）。
     */
    public function vitals(Request $request, string $consultNo): JsonResponse
    {
        return response()->json($this->consultVideoData->vitals($consultNo));
    }

    /**
     * 体征趋势序列（GET /openapi/video/consults/{consultNo}/vitals/series）。
     */
    public function vitalsSeries(Request $request, string $consultNo): JsonResponse
    {
        $intervalSeconds = (int) $request->query('intervalSeconds', 30);

        return response()->json($this->consultVideoData->vitalsSeries(
            $consultNo,
            $request->query('from'),
            $request->query('to'),
            $intervalSeconds > 0 ? $intervalSeconds : 30
        ));
    }
}
