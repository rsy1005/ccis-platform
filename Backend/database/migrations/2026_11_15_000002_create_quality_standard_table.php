<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 医疗质控 · 质控标准字典表（接口文档 06 §4.2）。
 *
 * code 全局唯一（未删除记录内）；enabled=0 停用后引用它的规则试跑给出提示。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('quality_standards')) {
            Schema::create('quality_standards', function (Blueprint $table) {
                $table->id();
                $table->string('code', 32)->comment('标准编码 QS-xxx，全局唯一');
                $table->string('name', 100)->comment('标准名称');
                $table->string('category', 50)->nullable()->comment('分类（如 病历质量/用药安全/护理规范）');
                $table->string('content', 2000)->comment('标准内容');
                $table->string('basis', 200)->nullable()->comment('依据文件');
                $table->smallInteger('enabled')->default(1)->comment('1 启用 / 0 停用');
                $table->integer('sort')->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->string('created_by_name', 64)->nullable();
                $table->timestampsTz();
                $table->softDeletesTz();
                $table->index('code');
                $table->index('category');
                $table->index('enabled');
            });

            // 未删除记录内标准编码唯一（对齐 expert 的软删唯一索引做法）
            \Illuminate\Support\Facades\DB::statement(
                'CREATE UNIQUE INDEX IF NOT EXISTS uk_quality_standards_code ON quality_standards (code) WHERE deleted_at IS NULL'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_standards');
    }
};
