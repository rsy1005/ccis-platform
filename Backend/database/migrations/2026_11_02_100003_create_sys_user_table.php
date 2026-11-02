<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 系统用户表（sys_user）。
 *
 * 说明：本表已在业务库由外部按《华西项目-数据库表结构 V0.2》建好，
 * 本迁移为版本管理补录（与现网结构逐项核对一致），正常环境无需执行。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_user', function (Blueprint $table) {
            $table->id();
            $table->string('login_name', 64);
            $table->string('password_hash', 100);
            $table->string('name', 64);
            $table->string('phone', 20)->nullable();
            $table->string('email', 128)->nullable();
            $table->string('gender', 8)->default('UNKNOWN');
            $table->string('job_title', 64)->nullable();
            $table->string('occupation', 32)->nullable();
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->string('job_number', 64)->nullable();
            $table->string('account_no', 64)->nullable();
            $table->string('pinyin', 128)->nullable();
            $table->string('pinyin_initials', 64)->nullable();
            $table->string('wbm', 64)->nullable();
            $table->string('gender_code', 32)->nullable();
            $table->string('marital_status_code', 32)->nullable();
            $table->string('nation_code', 32)->nullable();
            $table->unsignedBigInteger('personnel_dept_id')->nullable();
            $table->unsignedBigInteger('business_dept_id')->nullable();
            $table->string('practice_type_code', 32)->nullable();
            $table->string('professional_title_code', 32)->nullable();
            $table->string('professional_title_name', 64)->nullable();
            $table->timestampTz('hip_synced_at')->nullable();
            $table->unsignedBigInteger('org_id')->nullable();
            $table->unsignedBigInteger('dept_id')->nullable();
            $table->string('work_area', 64)->nullable();
            $table->string('default_route', 128)->nullable();
            $table->string('avatar_url', 500)->nullable();
            $table->string('status', 16)->default('ENABLED');
            $table->string('employment_status', 16)->default('ACTIVE');
            $table->date('employment_effective_date')->nullable();
            $table->timestampTz('last_login_at')->nullable();
            $table->string('remark', 500)->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestampTz('updated_at')->useCurrent();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->softDeletesTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sys_user');
    }
};
