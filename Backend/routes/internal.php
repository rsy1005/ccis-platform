<?php

use App\Http\Controllers\EmergencyDispatch\Patient\PatientIngestController;
use App\Http\Controllers\Integration\SimhubGatewayController;
use App\Http\Controllers\Vehicle\VehicleIngestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 内部服务路由（/internal/v1）
|--------------------------------------------------------------------------
|
| 依据《接口文档总览》§2：内部服务接口 Base URL 为 /internal/v1，
| 鉴权使用请求头 X-Service-Token（服务间调用，不面向前端）。
| 中间件挂载见 RouteServiceProvider：api 组 + service.token 别名，
| 该组默认已带鉴权与独立限流，新增端点直接写在下面的分组内即可，不要单独挂鉴权。
|
*/

Route::prefix('internal/v1')->group(function () {
    // 患者登记：体征批量写入、NEWS 评分计算（接口文档 01 §4.4.9 / 4.4.10）
    Route::post('/vitals/batch', [PatientIngestController::class, 'vitalsBatch']);
    Route::post('/patients/{patientId}/news/evaluate', [PatientIngestController::class, 'newsEvaluate'])
        ->whereNumber('patientId');

    // 车辆监控：轨迹上报、设备状态上报（接口文档 01 §4.5.5 / 4.5.7）
    Route::post('/vehicles/{id}/track', [VehicleIngestController::class, 'reportTrack']);
    Route::post('/vehicles/{id}/devices/status', [VehicleIngestController::class, 'reportDeviceStatus']);

    // ========== 车载侧适配层（主系统调用模拟器接口文档 §5.7~§5.12） ==========
    // 路径与文档 §1.3 清单总表 1:1，上游为模拟器同名接口（SimhubVehicleClient）。
    // 5.7 M-07 车载设备报警：拉取 + 幂等落 wrn_warning
    Route::get('/devices/alarms', [SimhubGatewayController::class, 'alarms']);
    // 5.8 V-01 摄像头台账：拉取 + 落 ems_vehicle_device
    Route::get('/videos/cameras', [SimhubGatewayController::class, 'cameras']);
    // 5.9 V-02 实时取流：纯代理，时效地址不落库
    Route::get('/videos/stream', [SimhubGatewayController::class, 'stream']);
    // 5.10 T-02 派车任务：按 taskStatus 分页拉取 + 落只读镜像
    Route::get('/terminal/tasks', [SimhubGatewayController::class, 'tasks']);
    // 5.11 T-12 任务节点：与本地节点只核对不覆盖；本地无该任务时透传终端视角
    Route::get('/terminal/tasks/{taskNo}/nodes', [SimhubGatewayController::class, 'taskNodes']);
    // 5.12 C-04 终端台账：拉取 + 落 ems_vehicle_device
    Route::get('/terminal/devices', [SimhubGatewayController::class, 'terminalDevices']);
});

