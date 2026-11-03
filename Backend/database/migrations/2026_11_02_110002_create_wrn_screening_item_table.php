<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 筛查项定义（wrn_screening_item）。
 *
 * 说明：本表已在业务库由外部建好，本迁移为版本管理补录（与现网结构一致），
 * 正常环境无需执行。本表为纯字典，无触发记录。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wrn_screening_item', function (Blueprint $table) {
            $table->id();
            $table->string('item_code', 64)->unique('uk_wrn_screening_item_code');
            $table->string('name', 128);
            $table->string('category', 32)->nullable();
            $table->string('description', 500)->nullable();
            $table->boolean('enabled')->default(true);
            $table->integer('sort_no')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wrn_screening_item');
    }
};
