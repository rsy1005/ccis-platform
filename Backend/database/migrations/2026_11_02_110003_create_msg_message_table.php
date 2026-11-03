<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 消息（msg_message）。
 *
 * 说明：本表已在业务库由外部建好，本迁移为版本管理补录（与现网结构一致），
 * 正常环境无需执行。现网无 updated_at 列。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('msg_message', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('receiver_id');
            $table->string('category', 16);
            $table->string('level', 8)->default('NONE');
            $table->string('title', 200);
            $table->string('description', 500)->nullable();
            $table->string('biz_type', 32)->nullable();
            $table->unsignedBigInteger('biz_id')->nullable();
            $table->string('target_path', 200)->nullable();
            $table->jsonb('target_query')->nullable();
            $table->timestampTz('read_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['receiver_id', 'created_at'], 'idx_msg_message_inbox');
            $table->index(['receiver_id', 'category'], 'idx_msg_message_unread');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('msg_message');
    }
};
