<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 机构表（org_organization）。
 *
 * 说明：本表已在业务库由外部按《华西项目-数据库表结构 V0.2》建好，
 * 本迁移为版本管理补录（与现网结构逐项核对一致），正常环境无需执行。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('org_organization', function (Blueprint $table) {
            $table->id();
            $table->string('org_code', 32);
            $table->string('name', 128);
            $table->string('short_name', 32)->nullable();
            $table->string('type', 32);
            $table->string('level', 16);
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('province_code', 12)->nullable();
            $table->string('province_name', 64)->nullable();
            $table->string('city_code', 12)->nullable();
            $table->string('city_name', 64)->nullable();
            $table->string('district_code', 12)->nullable();
            $table->string('district_name', 64)->nullable();
            $table->string('township_code', 12)->nullable();
            $table->string('township_name', 64)->nullable();
            $table->string('region_code', 12)->nullable();
            $table->string('address', 255)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->string('contact_name', 64)->nullable();
            $table->string('contact_phone', 20)->nullable();
            $table->text('description')->nullable();
            $table->text('service_scope')->nullable();
            $table->string('online_status', 16)->default('UNKNOWN');
            $table->string('verify_status', 16)->default('UNVERIFIED');
            $table->unsignedBigInteger('verify_by')->nullable();
            $table->timestampTz('verify_at')->nullable();
            $table->string('verify_remark', 255)->nullable();
            $table->boolean('is_public')->default(true);
            $table->integer('dept_count')->default(0);
            $table->integer('member_count')->default(0);
            $table->integer('sort_no')->default(0);
            $table->integer('version')->default(0);
            $table->timestampTz('created_at')->useCurrent();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestampTz('updated_at')->useCurrent();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->softDeletesTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('org_organization');
    }
};
