<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 把县域归属固化到接入消息主账上。
 *
 * 县域归属在接收那一刻就已确定（来自来源注册表），
 * 不应在后续读取时再关联查询——来源注册可能变更，
 * 但历史消息的归属不该跟着变。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inbox_message', function (Blueprint $table) {
            $table->string('county_id')->nullable()->after('source_system_id');
        });
    }

    public function down(): void
    {
        Schema::table('inbox_message', function (Blueprint $table) {
            $table->dropColumn('county_id');
        });
    }
};
