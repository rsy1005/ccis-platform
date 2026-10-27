<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 来源注册表（基线详细设计 §7.1）。
 *
 * 来源身份的唯一入口：来源的县域、机构、契约、凭据与适配器类型都在这里。
 * 来源的 county_id 是可信注册信息，不接受入站载荷指定。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('source_registry', function (Blueprint $table) {
            $table->id();
            $table->string('source_system_id')->unique();
            $table->string('county_id');
            $table->string('org_id')->nullable();
            $table->string('source_type');
            $table->string('contract_id');
            // 演示用明文凭据。生产中应存哈希并配合密钥管理，不得明文落库。
            $table->string('credential');
            $table->string('adapter_type')->default('MOCK');
            $table->string('schema_version')->default('1.0');
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('source_registry');
    }
};
