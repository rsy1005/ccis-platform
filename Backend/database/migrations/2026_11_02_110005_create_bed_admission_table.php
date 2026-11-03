<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 在院占用（bed_admission）。
 *
 * 说明：本表已在业务库由外部建好，本迁移为版本管理补录（与现网结构一致），
 * 正常环境无需执行。现网对「同一床位仅一条 ACTIVE」建有部分唯一索引，此处从略。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bed_admission', function (Blueprint $table) {
            $table->id();
            $table->string('admission_no', 32)->unique('uk_bed_admission_no');
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('org_id');
            $table->unsignedBigInteger('dept_id');
            $table->unsignedBigInteger('bed_id')->nullable();
            $table->string('bed_no', 16)->nullable();
            $table->unsignedBigInteger('hip_encounter_id')->nullable();
            $table->unsignedBigInteger('healthcare_record_id')->nullable();
            $table->string('healthcare_record_no', 64)->nullable();
            $table->string('admission_type', 16)->default('INPATIENT');
            $table->string('status', 16)->default('ACTIVE');
            $table->timestampTz('admitted_at');
            $table->timestampTz('discharged_at')->nullable();
            $table->string('diagnosis', 500)->nullable();
            $table->string('severity', 16)->default('STABLE');
            $table->unsignedBigInteger('attending_doctor_id')->nullable();
            $table->unsignedBigInteger('duty_doctor_id')->nullable();
            $table->string('allergy_history', 500)->nullable();
            $table->smallInteger('latest_news_score')->nullable();
            $table->timestampTz('latest_vital_at')->nullable();
            $table->smallInteger('latest_hr')->nullable();
            $table->smallInteger('latest_rr')->nullable();
            $table->smallInteger('latest_spo2')->nullable();
            $table->decimal('latest_temp', 4, 1)->nullable();
            $table->string('latest_nibp', 16)->nullable();
            $table->string('source_system', 32)->nullable();
            $table->string('source_id', 64)->nullable();
            $table->timestampTz('synced_at')->nullable();
            $table->integer('version')->default(0);
            $table->timestampTz('created_at')->useCurrent();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestampTz('updated_at')->useCurrent();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->softDeletesTz();

            $table->index(['patient_id', 'status'], 'idx_bed_admission_patient');
            $table->index(['healthcare_record_no'], 'idx_bed_admission_encounter');
            $table->index(['org_id', 'dept_id', 'status'], 'idx_bed_admission_dept');
            $table->index(['severity', 'latest_news_score', 'latest_vital_at'], 'idx_bed_admission_severity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bed_admission');
    }
};
