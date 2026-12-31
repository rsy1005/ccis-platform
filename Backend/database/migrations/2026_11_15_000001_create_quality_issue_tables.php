<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 医疗质控 · 质控看板：问题整改闭环（接口文档 06 §4.1）。
 *
 * quality_issues 问题主表 + quality_issue_logs 状态流转日志表。
 * 状态机：PENDING(待处理) → PROCESSING(整改中) → RESOLVED(已处理) → CLOSED(已关闭)，
 * RESOLVED/CLOSED 允许重开回 PROCESSING；全部流转写入日志表。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('quality_issues')) {
            Schema::create('quality_issues', function (Blueprint $table) {
                $table->id();
                $table->string('issue_no', 32)->comment('问题编号 QI-yyyyMMdd-xxx');
                $table->string('title', 100)->comment('问题标题');
                $table->string('description', 1000)->nullable()->comment('问题描述');
                $table->string('dept', 100)->nullable()->comment('责任科室名称（演示口径存名称）');
                $table->string('source', 16)->default('MANUAL')->comment('来源 MANUAL 手工登记 / RULE 规则触发');
                $table->unsignedBigInteger('rule_id')->nullable()->comment('来源规则（source=RULE 时填写）');
                $table->string('status', 16)->default('PENDING')->comment('状态 PENDING/PROCESSING/RESOLVED/CLOSED');
                $table->string('handler', 64)->nullable()->comment('当前整改责任人姓名');
                $table->unsignedBigInteger('handler_id')->nullable();
                $table->date('deadline')->nullable()->comment('整改截止日期');
                $table->string('process_remark', 1000)->nullable()->comment('最近一次整改处理意见');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->string('created_by_name', 64)->nullable();
                $table->timestampsTz();
                $table->softDeletesTz();
                $table->unique('issue_no');
                $table->index('status');
                $table->index('dept');
                $table->index('rule_id');
                $table->index('deadline');
                $table->index('created_at');
            });
        }

        if (! Schema::hasTable('quality_issue_logs')) {
            Schema::create('quality_issue_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('issue_id');
                $table->string('action', 16)->comment('动作 CREATE/PROCESS/CLOSE/REOPEN');
                $table->string('detail', 500)->nullable()->comment('操作说明');
                $table->string('operator', 64)->nullable();
                $table->unsignedBigInteger('operator_id')->nullable();
                $table->timestampTz('created_at')->useCurrent();
                $table->index(['issue_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_issue_logs');
        Schema::dropIfExists('quality_issues');
    }
};
