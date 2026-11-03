<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 操作日志（sys_operation_log）。
 *
 * 说明：本表已在业务库由外部建好，本迁移为版本管理补录（与现网结构一致），
 * 正常环境无需执行。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_operation_log', function (Blueprint $table) {
            $table->id();
            $table->string('trace_id', 64)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('username', 64)->nullable();
            $table->string('module', 32);
            $table->string('action', 64);
            $table->string('method', 8)->nullable();
            $table->string('path', 200)->nullable();
            $table->jsonb('request_summary')->nullable();
            $table->string('result', 8);
            $table->smallInteger('http_status')->nullable();
            $table->string('error_code', 64)->nullable();
            $table->string('error_message', 500)->nullable();
            $table->integer('duration_ms')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 300)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['created_at'], 'idx_sys_operation_log_created');
            $table->index(['user_id', 'created_at'], 'idx_sys_operation_log_user');
            $table->index(['module', 'action'], 'idx_sys_operation_log_module');
            $table->index(['result', 'created_at'], 'idx_sys_operation_log_result');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sys_operation_log');
    }
};
