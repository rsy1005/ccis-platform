<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 临时身份与正式档案关联记录（pat_identity_link，接口文档 01 §4.4.19~4.4.21）。
 *
 * 一条记录表示一次“临时患者 → 正式档案”的关联；
 * 更正不改写历史，原记录置 CORRECTED 并新建 ACTIVE 记录。
 * 同一临时患者同时只允许一条 ACTIVE（部分唯一索引保证）。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pat_identity_link')) {
            return;
        }

        Schema::create('pat_identity_link', function (Blueprint $table) {
            $table->id();
            $table->string('direction', 32)->default('TEMP_TO_FORMAL')->comment('关联方向');
            $table->unsignedBigInteger('temp_patient_id')->comment('临时患者 ID');
            $table->string('temp_no', 32)->nullable()->comment('临时编号快照');
            $table->string('temp_name', 64)->nullable()->comment('临时姓名快照');
            $table->unsignedBigInteger('formal_patient_id')->nullable()->comment('本地正式患者 ID');
            $table->string('formal_patient_no', 32)->nullable()->comment('本地正式患者编号快照');
            $table->string('formal_name', 64)->nullable()->comment('正式姓名快照');
            $table->string('hip_patient_id', 64)->comment('平台患者 ID');
            $table->string('medical_record_no', 64)->nullable()->comment('医院患者号');
            $table->string('healthcare_record_no', 64)->nullable()->comment('就诊号');
            $table->string('status', 16)->default('ACTIVE')->comment('ACTIVE/CORRECTED/REVOKED/SUPERSEDED');
            $table->string('confirm_note', 255)->nullable()->comment('核对说明');
            $table->string('reason', 255)->nullable()->comment('更正/撤销原因');
            $table->timestampTz('corrected_at')->nullable()->comment('更正时间');
            $table->timestampTz('linked_at')->useCurrent()->comment('关联时间');
            $table->unsignedBigInteger('linked_by')->nullable()->comment('操作人 ID');
            $table->string('linked_by_name', 64)->nullable()->comment('操作人姓名快照');
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();

            $table->index(['formal_patient_id']);
            $table->index(['hip_patient_id']);
        });

        // 同一临时患者同时只允许一条 ACTIVE 关联
        DB::statement(
            'create unique index uk_pat_identity_link_active '
            ."on pat_identity_link (temp_patient_id) where status = 'ACTIVE'"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('pat_identity_link');
    }
};
