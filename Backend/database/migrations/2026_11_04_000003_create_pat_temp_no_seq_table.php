<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 临时编号序列与预留（pat_temp_no_seq，接口文档 01 §4.4.16）。
 *
 * 编号规则 TMP{yyyyMMdd}{4 位序号}，全局唯一；
 * 预留 30 分钟，超时未使用自动回收（RESERVED → RELEASED），
 * 已使用（USED）的编号永不复用。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pat_temp_no_seq')) {
            return;
        }

        Schema::create('pat_temp_no_seq', function (Blueprint $table) {
            $table->id();
            $table->string('temp_no', 32)->comment('临时编号 TMP{yyyyMMdd}{4 位序号}');
            $table->date('temp_date')->comment('编号所属日期');
            $table->integer('seq')->comment('当日序号');
            $table->string('client_request_id', 64)->nullable()->comment('前端幂等号');
            $table->string('reserved_token', 32)->comment('预留凭据');
            $table->string('status', 16)->default('RESERVED')->comment('RESERVED/USED/RELEASED');
            $table->timestampTz('reserved_at')->useCurrent()->comment('预留时间');
            $table->timestampTz('reserved_until')->comment('预留截止时间');
            $table->timestampTz('used_at')->nullable()->comment('占用时间');
            $table->unsignedBigInteger('patient_id')->nullable()->comment('占用患者 ID');
            $table->timestampTz('created_at')->useCurrent();

            $table->unique('temp_no');
            $table->index(['temp_date', 'seq']);
            $table->index('client_request_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pat_temp_no_seq');
    }
};
