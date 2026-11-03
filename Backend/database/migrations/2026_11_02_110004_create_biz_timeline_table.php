<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 通用业务时间线（biz_timeline）。
 *
 * 说明：本表已在业务库由外部建好，本迁移为版本管理补录（与现网结构一致），
 * 正常环境无需执行。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('biz_timeline', function (Blueprint $table) {
            $table->id();
            $table->string('owner_type', 32);
            $table->unsignedBigInteger('owner_id');
            $table->unsignedBigInteger('patient_id')->nullable();
            $table->unsignedBigInteger('org_id')->nullable();
            $table->string('org_name', 128)->nullable();
            $table->string('action', 64);
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24)->nullable();
            $table->string('content', 1000)->nullable();
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->string('operator_name', 64)->nullable();
            $table->timestampTz('occurred_at');
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['owner_type', 'owner_id', 'occurred_at'], 'idx_biz_timeline_owner');
            $table->index(['patient_id', 'occurred_at'], 'idx_biz_timeline_patient');
            $table->index(['org_id', 'occurred_at'], 'idx_biz_timeline_org');
            $table->index(['owner_type', 'action', 'occurred_at'], 'idx_biz_timeline_action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('biz_timeline');
    }
};
