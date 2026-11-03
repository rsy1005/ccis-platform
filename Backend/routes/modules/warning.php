<?php

use App\Http\Controllers\Warning\WarningActionController;
use App\Http\Controllers\Warning\WarningQueryController;
use Illuminate\Support\Facades\Route;

/*
 * 院内早期预警（接口文档 02 §4.1.1 — §4.1.5）。
 * 固定路径必须先于 {id} 注册，否则会被 {id} 吞掉。
 */
Route::middleware(['auth:api', 'account.enabled'])->prefix('warnings')->group(function () {
    Route::get('/', [WarningQueryController::class, 'index']);
    Route::get('/overview', [WarningQueryController::class, 'overview']);
    Route::get('/focus-patients', [WarningQueryController::class, 'focusPatients']);
    Route::get('/{id}', [WarningQueryController::class, 'show'])->whereNumber('id');
    Route::post('/{id}/actions', [WarningActionController::class, 'store'])->whereNumber('id');
});
