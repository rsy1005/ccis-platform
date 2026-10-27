<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 接入消息主账（基线详细设计 §24.3）。
 *
 * 唯一约束 (source_system_id, envelope_id) 是幂等性的物理保证：
 * 插入冲突时读取既有行并加锁，不重复产生副作用。
 *
 * 主账只保存稳定身份与当前处理阶段，不用一个状态列承载所有修订。
 * payload_digest 用于判断"同一修订但内容不同"的冲突。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inbox_message', function (Blueprint $table) {
            $table->id();
            $table->string('envelope_id');
            $table->string('source_system_id');
            $table->string('source_message_id')->nullable();
            $table->string('contract_id');
            $table->string('event_type');
            $table->string('payload_schema_version');

            // 规范化摘要：相同修订但摘要不同 = 内容冲突，必须停止副作用
            $table->string('payload_digest', 64);
            // 用 json() 而非 jsonb()：PostgreSQL 上落为 jsonb，SQLite 上落为 text，
            // 保证本地验证与正式环境同一套迁移
            $table->json('payload');

            // RECEIVED（已可靠接收待处理）/ APPLIED（已应用）
            $table->string('stage')->default('RECEIVED');

            // 四类时间：发生 / 采集 / 接收 / 记录
            $table->timestamp('occurred_at')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->timestamp('received_at');
            $table->timestamp('recorded_at')->nullable();

            $table->timestamps();

            $table->unique(['source_system_id', 'envelope_id']);
            $table->index(['source_system_id', 'source_message_id']);
            $table->index(['contract_id', 'event_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inbox_message');
    }
};
