<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 科室表（org_department）。
 *
 * 说明：本表已在业务库由外部按《华西项目-数据库表结构 V0.2》建好，
 * 本迁移为版本管理补录（与现网结构逐项核对一致），正常环境无需执行。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('org_department', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id');
            $table->string('name', 64);
            $table->string('code', 32)->nullable();
            $table->string('type', 32)->default('CLINICAL');
            $table->unsignedBigInteger('hip_campus_id')->nullable();
            $table->unsignedBigInteger('hip_dept_id')->nullable();
            $table->unsignedBigInteger('parent_dept_id')->nullable();
            $table->unsignedBigInteger('parent_business_dept_id')->nullable();
            $table->string('parent_business_dept_name', 64)->nullable();
            $table->string('subject_code', 32)->nullable();
            $table->string('subject_name', 64)->nullable();
            $table->string('org_subject_code', 32)->nullable();
            $table->string('org_subject_name', 64)->nullable();
            $table->string('dept_type_code', 16)->nullable();
            $table->string('dept_type_name', 16)->nullable();
            $table->string('pinyin', 128)->nullable();
            $table->string('pinyin_initials', 64)->nullable();
            $table->string('wbm', 64)->nullable();
            $table->jsonb('service_scopes')->nullable();
            $table->smallInteger('inpatient_area')->nullable();
            $table->smallInteger('hip_status')->nullable();
            $table->timestampTz('hip_synced_at')->nullable();
            $table->unsignedBigInteger('chief_id')->nullable();
            $table->boolean('is_public')->default(true);
            $table->boolean('is_work_unit')->default(false);
            $table->string('status', 16)->default('ENABLED');
            $table->string('description', 500)->nullable();
            $table->integer('member_count')->default(0);
            $table->integer('sort_no')->default(0);
            $table->integer('version')->default(0);
            $table->timestampTz('created_at')->useCurrent();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestampTz('updated_at')->useCurrent();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->softDeletesTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('org_department');
    }
};
