<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 患者表（pat_patient）。
 *
 * 说明：本表已在业务库由外部按《华西项目-数据库表结构 V0.2》建好，
 * 本迁移为版本管理补录（与现网结构逐项核对一致），正常环境无需执行。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pat_patient', function (Blueprint $table) {
            $table->id();
            $table->string('patient_no', 32);
            $table->unsignedBigInteger('hip_profile_id')->nullable();
            $table->string('hip_patient_id', 64)->nullable();
            $table->string('medical_record_no', 64)->nullable();
            $table->string('name', 64);
            $table->string('patient_type', 16)->default('FORMAL');
            $table->string('gender', 8)->default('UNKNOWN');
            $table->string('gender_code', 32)->nullable();
            $table->string('marital_status_code', 32)->nullable();
            $table->smallInteger('living_status')->nullable();
            $table->smallInteger('platform_status')->nullable();
            $table->integer('hip_data_version')->nullable();
            $table->timestampTz('hip_synced_at')->nullable();
            $table->date('birth_date')->nullable();
            $table->integer('age')->nullable();
            $table->string('age_unit', 8)->default('YEAR');
            $table->string('id_card_no', 128)->nullable();
            $table->string('id_card_last4', 4)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('contact_name', 64)->nullable();
            $table->string('contact_phone', 20)->nullable();
            $table->string('allergy_history', 500)->nullable();
            $table->string('source', 16)->default('MANUAL');
            $table->string('source_system', 32)->nullable();
            $table->string('source_id', 64)->nullable();
            $table->unsignedBigInteger('org_id')->nullable();
            $table->unsignedBigInteger('dept_id')->nullable();
            $table->string('stage', 24)->default('PENDING');
            $table->boolean('focus')->default(false);
            $table->timestampTz('first_visit_at')->nullable();
            $table->string('remark', 500)->nullable();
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
        Schema::dropIfExists('pat_patient');
    }
};
