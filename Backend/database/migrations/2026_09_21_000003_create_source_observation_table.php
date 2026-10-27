<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 来源观察事实（基线 §7.9 的 SourceObservation）。
 *
 * 设计要点：外部事实与内部状态分离。这里只保存"来源说了什么"，
 * 不直接改写患者当前值，也不直接触碰正式临床状态——
 * 外部来源不得直接写正式临床状态（项目架构不变量）。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('source_observation', function (Blueprint $table) {
            $table->id();
            $table->string('county_id');
            $table->string('source_system_id');
            $table->unsignedBigInteger('inbox_id');

            $table->string('patient_ref')->nullable();
            $table->string('device_ref')->nullable();
            $table->string('object_type');
            $table->string('code');
            $table->string('name')->nullable();

            $table->decimal('value', 14, 4)->nullable();
            $table->string('unit')->nullable();
            $table->string('ref_range')->nullable();
            $table->boolean('critical')->default(false);

            // 缺失原因：不得用 0 或默认正常值代替未知（基线 §24.10）
            // 取值 NOT_MEASURED / SOURCE_UNSUPPORTED / NOT_RECEIVED /
            //      REDACTED / INVALID / UNKNOWN
            $table->string('missing_reason')->nullable();
            // STALE 是已有值的质量属性，不以填空覆盖原值
            $table->boolean('stale')->default(false);

            $table->timestamp('collected_at')->nullable();
            $table->timestamps();

            $table->index(['patient_ref', 'code']);
            $table->index('inbox_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('source_observation');
    }
};
