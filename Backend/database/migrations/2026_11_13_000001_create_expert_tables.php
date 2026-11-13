<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 专家管理：专家档案与操作日志。
 *
 * public.sql 已定义 expert 表（sys_user_id 关联 sys_user.id），此处仅作缺失兜底，
 * 列长度与索引语义严格对齐 SQL；操作日志表 SQL 未定义，由本迁移创建。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('expert')) {
            Schema::create('expert', function (Blueprint $table) {
                $table->id();
                $table->string('name', 64);
                $table->string('phone', 11);
                $table->string('title', 32);
                $table->string('dept', 100)->nullable();
                $table->string('hospital', 200)->nullable();
                $table->string('specialty', 500)->nullable();
                $table->string('province', 50)->nullable();
                $table->string('city', 50)->nullable();
                $table->string('district', 50)->nullable();
                $table->string('nationality', 50)->default('中国');
                $table->string('email', 128)->nullable();
                $table->string('remark', 200)->nullable();
                $table->smallInteger('status')->default(1);
                $table->string('work_status', 16)->default('FREE');
                $table->unsignedBigInteger('sys_user_id')->nullable();
                $table->unsignedBigInteger('org_id')->nullable();
                $table->unsignedBigInteger('dept_id')->nullable();
                $table->integer('version')->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestampsTz();
                $table->softDeletesTz();
                $table->index('name');
                $table->index('dept');
                $table->index('title');
                $table->index(['status', 'work_status']);
                $table->index('created_at');
            });

            // 与 public.sql 对齐：未删除记录内手机号、登录账号唯一
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS uk_expert_phone ON expert (phone) WHERE deleted_at IS NULL');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS uk_expert_sys_user ON expert (sys_user_id) WHERE sys_user_id IS NOT NULL AND deleted_at IS NULL');
        }

        if (! Schema::hasTable('expert_operation_log')) {
            Schema::create('expert_operation_log', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('expert_id');
                $table->string('expert_name', 64);
                $table->string('action', 32);
                $table->string('detail', 500)->nullable();
                $table->string('operator', 64)->nullable();
                $table->unsignedBigInteger('operator_id')->nullable();
                $table->timestampTz('created_at')->useCurrent();
                $table->index(['expert_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('expert_operation_log');

        // expert 以 public.sql 为准，回滚时不删除业务数据表
    }
};
