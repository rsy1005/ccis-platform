<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 设备镜像表（dev_device）。
 *
 * 说明：本表已在业务库由外部按《华西项目-数据库表结构 V0.2》建好，
 * 本迁移为版本管理补录（与现网结构逐项核对一致），正常环境无需执行。
 * 注：设计文档中 UK(device_code)、UK(ext_source, ext_id) 未在现网落实，
 *     此处与现网保持一致（不加唯一约束），差异已记入数据库变更记录。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dev_device', function (Blueprint $table) {
            $table->id();
            $table->string('device_code', 64);
            $table->string('name', 64);
            $table->string('device_type', 32);
            $table->string('model', 64)->nullable();
            $table->unsignedBigInteger('org_id')->nullable();
            $table->unsignedBigInteger('dept_id')->nullable();
            $table->unsignedBigInteger('bed_id')->nullable();
            $table->unsignedBigInteger('patient_id')->nullable();
            $table->unsignedBigInteger('admission_id')->nullable();
            $table->string('status', 16)->default('IDLE');
            $table->string('collection_status', 16)->default('UNKNOWN');
            $table->string('ext_source', 32)->nullable();
            $table->string('ext_id', 64)->nullable();
            $table->timestampTz('synced_at')->nullable();
            $table->string('sync_status', 16)->default('NONE');
            $table->string('stream_url', 500)->nullable();
            $table->timestampTz('stream_expire_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();
            $table->softDeletesTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dev_device');
    }
};
