<?php

use App\Http\Controllers\Api\Consultation\ConsultVideoDataController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 会诊室数据回调路由（/openapi/video/consults）
|--------------------------------------------------------------------------
|
| 会诊室（teleconsultation）不持有患者数据，房间界面的患者面板与监护面板
| 转调主系统取数。主系统按会诊编号（consult_no）返回固定契约的顶层字段，
| 不套 code/msg/data 外壳 —— 会诊室直接反序列化顶层字段，套外壳会全部落空。
|
| 鉴权：X-Service-Token，与 /internal/v1 共用同一套内部服务凭据
| （config('project.internal.token') → INTERNAL_SERVICE_TOKEN）。
| 路由组在 RouteServiceProvider 统一挂 service.token，不单独挂鉴权。
|
*/

Route::prefix('openapi/video/consults/{consultNo}')->group(function () {
    // 患者上下文：身份 + 住院信息 + 临床摘要
    Route::get('/patient', [ConsultVideoDataController::class, 'patient']);

    // 最新监护体征快照
    Route::get('/vitals', [ConsultVideoDataController::class, 'vitals']);

    // 监护体征趋势序列（from/to/intervalSeconds）
    Route::get('/vitals/series', [ConsultVideoDataController::class, 'vitalsSeries']);
});
