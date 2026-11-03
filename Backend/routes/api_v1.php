<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Consultation\ConsultationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 业务接口 v1（/api/v1）
|--------------------------------------------------------------------------
|
| 前缀与限流由 RouteServiceProvider 统一挂载，本文件只写端点，不再加 prefix。
|
| 登录、会诊等少量端点写在本文件内；设备、预警、消息按开发手册 6.1
| 的体量要求拆分到 routes/modules/ 下，在此统一 require。
|
*/

/*
|--------------------------------------------------------------------------
| 登录认证（接口文档 05 §4.1）
|--------------------------------------------------------------------------
|
| 登录与刷新令牌是免鉴权入口（凭密码 / 凭刷新令牌换发）；
| 退出登录需要当前访问令牌，因此挂在 auth:api 下。
|
*/

// 4.1.1 登录：凭登录名与密码签发访问令牌与刷新令牌
Route::post('/auth/login', [AuthController::class, 'store']);

// 4.1.3 刷新访问令牌：凭刷新令牌一次性轮换换发新令牌
Route::post('/auth/refresh-token', [AuthController::class, 'refresh']);

// 4.1.2 退出登录：当前访问令牌失效并撤销刷新令牌
Route::post('/auth/logout', [AuthController::class, 'destroy'])->middleware('auth:api');

Route::middleware(['auth:api', 'account.enabled'])->group(function () {
    /*
    |----------------------------------------------------------------------
    | 远程会诊（接口文档 01 §4.3）
    |----------------------------------------------------------------------
    | 鉴权：auth:api（JWT）+ account.enabled（停用账号即时失效），
    | 与 agent.md 第二节「RBAC 暂缓」口径一致——本阶段不加权限中间件。
    |
    | 已实现：4.3.1 列表 / 4.3.2 发起 / 4.3.3 详情。
    |
    */

    // 4.3.1 会诊单列表查询
    Route::get('/consultations', [ConsultationController::class, 'index']);

    // 4.3.2 发起远程会诊
    Route::post('/consultations', [ConsultationController::class, 'store']);

    // 4.3.3 会诊单详情查询（路径参数非数字直接 404，不进 Service 做二次判断）
    Route::get('/consultations/{id}', [ConsultationController::class, 'show'])->whereNumber('id');
});

/*
|--------------------------------------------------------------------------
| 业务模块（接口文档 02）
|--------------------------------------------------------------------------
|
| 各模块自带 auth:api + account.enabled 与模块前缀，统一挂在 /api/v1 下。
|
*/

require __DIR__.'/modules/device.php';
require __DIR__.'/modules/warning.php';
require __DIR__.'/modules/message.php';
