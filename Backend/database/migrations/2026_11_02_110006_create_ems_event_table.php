<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 急救事件（ems_event）。
 *
 * 说明：本表已在业务库由外部建好，本迁移为版本管理补录（与现网结构一致），
 * 正常环境无需执行。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ems_event', function (Blueprint $table) {
            $table->id();
            $table->string('event_no', 32)->nullable();
            $table->string('status', 24)->default('ACCEPTED');
            $table->string('risk_level', 8)->default('MEDIUM');
            $table->string('triage_level', 4)->nullable();
            $table->string('chief_complaint', 500)->nullable();
            $table->string('provisional_diagnosis', 500)->nullable();
            $table->string('address', 255)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->timestampTz('call_time')->nullable();
            $table->timestampTz('occurred_at');
            $table->unsignedBigInteger('target_org_id')->nullable();
            $table->unsignedBigInteger('target_dept_id')->nullable();
            $table->unsignedBigInteger('patient_id')->nullable();
            $table->string('hip_patient_id', 64)->nullable();
            $table->unsignedBigInteger('hip_encounter_id')->nullable();
            $table->string('healthcare_record_no', 64)->nullable();
            $table->unsignedBigInteger('treatment_plan_id')->nullable();
            $table->string('source', 16)->default('MANUAL');
            $table->string('ext_task_no', 64)->nullable();
            $table->timestampTz('synced_at')->nullable();
            $table->string('sync_status', 16)->default('NONE');
            $table->timestampTz('expected_arrival_at')->nullable();
            $table->string('scene_note', 1000)->nullable();
            $table->timestampTz('hospital_arrived_at')->nullable();
            $table->timestampTz('closed_at')->nullable();
            $table->integer('version')->default(0);
            $table->timestampTz('created_at')->useCurrent();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestampTz('updated_at')->useCurrent();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->softDeletesTz();

            $table->index(['status', 'occurred_at'], 'idx_ems_event_list');
            $table->index(['target_org_id', 'status'], 'idx_ems_event_target');
            $table->index(['patient_id', 'occurred_at'], 'idx_ems_event_patient');
            $table->index(['healthcare_record_no'], 'idx_ems_event_encounter');
            $table->index(['ext_task_no'], 'idx_ems_event_ext');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ems_event');
    }
};
