<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 医疗质控 · 质控规则与执行记录（接口文档 06 §4.3）。
 *
 * quality_rules 规则主表（condition_json 指标条件表达式，Service 层做 Schema 校验）；
 * quality_rule_runs 执行记录（MANUAL 手动试跑/执行、SCHEDULED 定时执行）。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('quality_rules')) {
            Schema::create('quality_rules', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->comment('规则名称');
                $table->unsignedBigInteger('standard_id')->nullable()->comment('引用质控标准');
                $table->string('severity', 16)->default('REMIND')->comment('严重度 REMIND 提醒 / WARNING 警告 / BLOCK 阻断');
                $table->json('condition_json')->comment('条件表达式 {metric, operator, value}');
                $table->string('remark', 500)->nullable();
                $table->smallInteger('enabled')->default(1)->comment('1 启用 / 0 停用');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->string('created_by_name', 64)->nullable();
                $table->timestampsTz();
                $table->softDeletesTz();
                $table->index('standard_id');
                $table->index('enabled');
                $table->index('severity');
            });
        }

        if (! Schema::hasTable('quality_rule_runs')) {
            Schema::create('quality_rule_runs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('rule_id');
                $table->string('run_type', 16)->comment('MANUAL 手动 / SCHEDULED 定时');
                $table->string('status', 16)->comment('SUCCESS / FAILED');
                $table->smallInteger('matched')->default(0)->comment('是否命中 1/0');
                $table->string('metric_value', 64)->nullable()->comment('本次计算出的指标值');
                $table->string('detail', 500)->nullable()->comment('执行说明（未执行原因/错误信息）');
                $table->unsignedBigInteger('operator_id')->nullable();
                $table->string('operator', 64)->nullable();
                $table->timestampTz('created_at')->useCurrent();
                $table->index(['rule_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_rule_runs');
        Schema::dropIfExists('quality_rules');
    }
};
