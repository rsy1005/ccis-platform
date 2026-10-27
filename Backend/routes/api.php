<?php

use App\Http\Controllers\Api\IngestController;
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
Route::middleware('source.auth')->post('/ingest', IngestController::class);
