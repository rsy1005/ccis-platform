<?php

use App\Http\Controllers\Device\DeviceQueryController;
use Illuminate\Support\Facades\Route;

/*
 * 床旁设备（接口文档 02 §4.4）。
 * 只读镜像：不提供新增 / 编辑 / 删除 / 绑定 / 解绑。
 * type-options 必须先于 {id} 注册，否则会被 {id} 吞掉。
 */
Route::middleware(['auth:api', 'account.enabled'])->prefix('devices')->group(function () {
    Route::get('/', [DeviceQueryController::class, 'index']);
    Route::get('/type-options', [DeviceQueryController::class, 'typeOptions']);
    Route::get('/{id}', [DeviceQueryController::class, 'show'])->whereNumber('id');
});
