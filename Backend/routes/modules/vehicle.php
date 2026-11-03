<?php

use App\Http\Controllers\Vehicle\VehicleQueryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 车辆监控（接口文档 01 §4.5）：/api/v1/vehicles
|--------------------------------------------------------------------------
|
| 台账、排班、轨迹、车载设备均为只读；写入走 /internal/v1（routes/internal.php）。
| 鉴权：auth:api（JWT）+ account.enabled（账号状态），页面级权限暂缓（agent.md 第二节）。
*/

Route::middleware(['auth:api', 'account.enabled'])->group(function () {
    Route::get('/vehicles', [VehicleQueryController::class, 'list']);
    Route::get('/vehicles/{id}', [VehicleQueryController::class, 'detail']);
    Route::get('/vehicles/{id}/shifts', [VehicleQueryController::class, 'shifts']);
    Route::get('/vehicles/{id}/track', [VehicleQueryController::class, 'track']);
    Route::get('/vehicles/{id}/devices', [VehicleQueryController::class, 'devices']);
});
