<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 床位表（bed_bed）。
 *
 * 说明：本表已在业务库由外部按《华西项目-数据库表结构 V0.2》建好，
 * 本迁移为版本管理补录（与现网结构逐项核对一致），正常环境无需执行。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bed_bed', function (Blueprint $table) {
            $table->id();
            $table->string('bed_no', 16);
            $table->string('hip_bed_code', 64)->nullable();
            $table->unsignedBigInteger('org_id');
            $table->unsignedBigInteger('dept_id');
            $table->unsignedBigInteger('hip_dept_id')->nullable();
            $table->unsignedBigInteger('area_id')->nullable();
            $table->string('area_name', 64)->nullable();
            $table->string('room_no', 64)->nullable();
            $table->smallInteger('bed_property')->nullable();
            $table->unsignedBigInteger('bed_type_id')->nullable();
            $table->string('bed_type_name', 64)->nullable();
            $table->unsignedBigInteger('bed_region_id')->nullable();
            $table->string('bed_region_name', 64)->nullable();
            $table->smallInteger('is_effective')->nullable();
            $table->timestampTz('hip_synced_at')->nullable();
            $table->string('bed_type', 16)->default('GENERAL');
            $table->string('bed_status', 16)->default('AVAILABLE');
            $table->unsignedBigInteger('reserved_patient_id')->nullable();
            $table->string('reserve_reason', 255)->nullable();
            $table->unsignedBigInteger('reserved_by')->nullable();
            $table->timestampTz('reserved_at')->nullable();
            $table->timestampTz('reserved_until')->nullable();
            $table->integer('sort_no')->default(0);
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();
            $table->softDeletesTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bed_bed');
    }
};
