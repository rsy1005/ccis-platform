<?php

use App\Http\Controllers\Api\IngestController;
use App\Http\Controllers\EmergencyDispatch\DispatchTask\DispatchScreenController;
use App\Http\Controllers\EmergencyDispatch\DispatchTask\DispatchTaskCommandController;
use App\Http\Controllers\EmergencyDispatch\DispatchTask\DispatchTaskQueryController;
use App\Http\Controllers\EmergencyDispatch\Event\EventCommandController;
use App\Http\Controllers\EmergencyDispatch\Event\EventQueryController;
use App\Http\Controllers\EmergencyDispatch\Event\EventWorkflowController;
use App\Http\Controllers\EmergencyDispatch\ExternalCase\ExternalCaseController;
use App\Http\Controllers\EmergencyDispatch\Patient\PatientCommandController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// 当前登录用户
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

/*
|--------------------------------------------------------------------------
| 外部来源统一接入（R-026）
|--------------------------------------------------------------------------
|
| 所有外部来源共用此端点，由 source.auth 中间件按凭据识别来源身份。
| 这样来源治理集中在 source_registry 一处，不散落到路由定义里。
|
*/
// 外部来源统一接入
Route::middleware('source.auth')->post('/ingest', IngestController::class);

/*
|--------------------------------------------------------------------------
| 智慧急救调度（/api/v1）
|--------------------------------------------------------------------------
|
| 急救事件 9 个接口 + 实时出警 6 个接口，路径以接口文档 V1.4 为基线。
|
*/
Route::prefix('v1')->middleware(['auth:api', 'account.enabled'])->group(function () {
    // ========== 急救事件 ==========
    // 列表查询
    Route::get('/events', [EventQueryController::class, 'index']);
    // 接警建档
    Route::post('/events', [EventCommandController::class, 'store']);
    // 事件详情
    Route::get('/events/{id}', [EventQueryController::class, 'show']);
    // 状态推进
    Route::post('/events/{id}/status', [EventWorkflowController::class, 'status']);
    // 救治方案查询
    Route::get('/events/{id}/treatment-plan', [EventQueryController::class, 'treatmentPlan']);
    // 修改事件信息
    Route::put('/events/{id}', [EventCommandController::class, 'update']);
    // 事件作废（软删除）
    Route::delete('/events/{id}', [EventCommandController::class, 'destroy']);
    // 关闭事件

    Route::post('/events/{id}/close', [EventWorkflowController::class, 'close']);
    // 一键出警
    Route::post('/events/{id}/dispatch', [EventWorkflowController::class, 'dispatch']);

    // ========== 实时报警 ==========
    // 120 待派车列表
    Route::get('/dispatch/tasks', [DispatchTaskQueryController::class, 'index']);
    // 手工创建
    Route::post('/dispatch/tasks', [DispatchTaskCommandController::class, 'store']);
    // 任务详情
    Route::get('/dispatch/tasks/{id}', [DispatchTaskQueryController::class, 'show']);
    //实时调度大屏
    Route::get('/dispatch/screen', [DispatchScreenController::class, 'show']);
    //120 推送病例
    Route::get('/dispatch/external-cases', [ExternalCaseController::class, 'show']);

    // 调度患者登记
    Route::post('/patients', [PatientCommandController::class, 'store']);
});
