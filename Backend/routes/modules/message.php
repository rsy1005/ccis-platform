<?php

use App\Http\Controllers\Message\MessageQueryController;
use App\Http\Controllers\Message\MessageReadController;
use Illuminate\Support\Facades\Route;

/*
 * 统一消息（接口文档 02 §4.1.6 — §4.1.9）。
 * 固定路径必须先于 /{id}/read 注册。
 */
Route::middleware(['auth:api', 'account.enabled'])->prefix('messages')->group(function () {
    Route::get('/', [MessageQueryController::class, 'index']);
    Route::get('/unread-count', [MessageQueryController::class, 'unreadCount']);
    Route::put('/read-all', [MessageReadController::class, 'readAll']);
    Route::put('/{id}/read', [MessageReadController::class, 'read'])->whereNumber('id');
});
