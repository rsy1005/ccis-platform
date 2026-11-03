<?php

use App\Http\Controllers\DepartmentMonitor\DepartmentMonitorAlertCategoriesController;
use App\Http\Controllers\DepartmentMonitor\DepartmentMonitorSummaryController;
use Illuminate\Support\Facades\Route;

/*
 * 科室监控（接口文档 02 §4.2）。
 */
Route::middleware(['auth:api', 'account.enabled'])->prefix('department-monitor')->group(function () {
    // 4.2.1 获取科室监控总览
    Route::get('/summary', [DepartmentMonitorSummaryController::class, 'summary']);

    // 4.2.2 获取分类预警统计
    Route::get('/alert-categories', [DepartmentMonitorAlertCategoriesController::class, 'index']);
});
