<?php

use App\Http\Controllers\Api\Consultation\ConsultationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 远程会诊（接口文档 01 §4.3）
|--------------------------------------------------------------------------
|
| 鉴权：auth:api（JWT）+ account.enabled（停用账号即时失效），
| 与 agent.md 第二节「RBAC 暂缓」口径一致——本阶段不加权限中间件。
|
| 已实现：4.3.1 列表 / 4.3.2 发起 / 4.3.3 详情。
| 后续 4.3.4 起的写接口在本文件内继续追加，不新建模块文件。
|
*/

Route::middleware(['auth:api', 'account.enabled'])->group(function () {
    Route::get('/consultations', [ConsultationController::class, 'index']);

    Route::post('/consultations', [ConsultationController::class, 'store']);

    // 路径参数非数字直接 404，不进 Service 做二次判断
    Route::get('/consultations/{id}', [ConsultationController::class, 'show'])->whereNumber('id');
});
