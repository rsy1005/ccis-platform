<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 预警台账（wrn_warning）。
 *
 * 说明：本表已在业务库由外部按《华西项目-数据库表结构 V0.2》建好，
 * 本迁移为版本管理补录（与现网结构逐项核对一致），正常环境无需执行。
 * 现网存在部分唯一约束（uk_wrn_warning_no），此处一并保留。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wrn_warning', function (Blueprint $table) {
            $table->id();
            $table->string('warning_no', 32)->unique('uk_wrn_warning_no');
            $table->string('severity', 16);
            $table->string('category', 32);
            $table->string('warning_name', 128);
            $table->unsignedBigInteger('patient_id')->nullable();
            $table->unsignedBigInteger('admission_id')->nullable();
            $table->unsignedBigInteger('event_id')->nullable();
            $table->unsignedBigInteger('org_id')->nullable();
            $table->unsignedBigInteger('dept_id')->nullable();
            $table->string('bed_no', 16)->nullable();
            $table->string('healthcare_record_no', 64)->nullable();
            $table->string('apply_no', 64)->nullable();
            $table->unsignedBigInteger('hip_lab_report_id')->nullable();
            $table->unsignedBigInteger('hip_lab_test_item_id')->nullable();
            $table->string('lab_test_item_code', 64)->nullable();
            $table->string('ref_status', 4)->nullable();
            $table->smallInteger('abnormal_status')->nullable();
            $table->string('trigger_metric', 64)->nullable();
            $table->string('trigger_value', 64)->nullable();
            $table->string('threshold', 64)->nullable();
            $table->string('status', 16)->default('PENDING');
            $table->unsignedBigInteger('handler_id')->nullable();
            $table->string('handler_name', 64)->nullable();
            $table->string('description', 1000)->nullable();
            $table->timestampTz('triggered_at');
            $table->timestampTz('handled_at')->nullable();
            $table->string('source', 16)->default('RULE');
            $table->integer('version')->default(0);
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();
            $table->softDeletesTz();

            $table->index(['status', 'severity', 'triggered_at'], 'idx_wrn_warning_list');
            $table->index(['org_id', 'dept_id', 'triggered_at'], 'idx_wrn_warning_org');
            $table->index(['patient_id', 'triggered_at'], 'idx_wrn_warning_patient');
            $table->index(['handler_id', 'status'], 'idx_wrn_warning_handler');
            $table->index(['category', 'status'], 'idx_wrn_warning_category');
            $table->index(['apply_no', 'ref_status'], 'idx_wrn_warning_lab');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wrn_warning');
    }
};
