<?php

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
| 当前仅体征批量写入、NEWS 计算、车辆轨迹上报、设备状态上报等
| 4 类内部接口规划在此；未实现前不注册任何端点。
|
*/

Route::prefix('internal/v1')->group(function () {
    // 车辆监控：轨迹上报、设备状态上报（接口文档 01 §4.5.5 / 4.5.7）
    Route::post('/vehicles/{id}/track', [VehicleIngestController::class, 'reportTrack']);
    Route::post('/vehicles/{id}/devices/status', [VehicleIngestController::class, 'reportDeviceStatus']);
});
