<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 业务附件（sys_attachment）。
 *
 * 说明：本表已在业务库由外部建好，本迁移为版本管理补录（与现网结构一致），
 * 正常环境无需执行。现网 (biz_type, biz_id, url) 唯一索引为部分索引，此处从略。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_attachment', function (Blueprint $table) {
            $table->id();
            $table->string('biz_type', 32);
            $table->unsignedBigInteger('biz_id');
            $table->unsignedBigInteger('file_id')->nullable();
            $table->string('url', 500);
            $table->string('name', 200)->nullable();
            $table->string('file_type', 32)->nullable();
            $table->bigInteger('size_bytes')->nullable();
            $table->string('remark', 500)->nullable();
            $table->unsignedBigInteger('uploader_id')->nullable();
            $table->string('uploader_name', 64)->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->softDeletesTz();

            $table->index(['biz_type', 'biz_id', 'created_at'], 'idx_sys_attachment_biz');
            $table->index(['file_id'], 'idx_sys_attachment_file');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sys_attachment');
    }
};
