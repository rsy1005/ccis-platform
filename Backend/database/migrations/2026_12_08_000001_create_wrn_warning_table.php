<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 院内早期预警 · 预警台账主表（接口文档 02 §4.1）。
 *
 * 字段口径对齐 App\Models\WrnWarning 与 WarningStatus/WarningSeverity/WarningCategory 枚举：
 * 状态机 PENDING(待处置) → PROCESSING(处理中) → HANDLED(已闭环) / IGNORED(已忽略)。
 *
 * 处置日志不单独建表：WarningActionService 的多表写入落在共享平台表
 * biz_timeline（会诊/急救事件共用，只追加）与 sys_attachment，由平台建表脚本维护。
 * 线上/测试库已有该表时跳过创建（与 quality 系列迁移同口径，可重复执行）。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('wrn_warning')) {
            return;
        }

        Schema::create('wrn_warning', function (Blueprint $table) {
            $table->id();
            $table->string('warning_no', 32)->comment('预警编号 WRN-xxx，全局唯一');
            $table->string('severity', 16)->comment('严重程度 CRITICAL/MAJOR/MINOR');
            $table->string('category', 32)->comment('预警分类 LAB_CRITICAL/VASOACTIVE/VITAL_NEWS/OTHER');
            $table->string('warning_name', 100)->comment('预警名称');
            $table->unsignedBigInteger('patient_id')->nullable()->comment('患者 ID（pat_patient）');
            $table->unsignedBigInteger('admission_id')->nullable()->comment('在院记录 ID（bed_admission）');
            $table->unsignedBigInteger('event_id')->nullable()->comment('关联急救事件 ID（ems_event）');
            $table->unsignedBigInteger('org_id')->nullable()->comment('机构 ID（org_organization）');
            $table->unsignedBigInteger('dept_id')->nullable()->comment('科室 ID（org_department）');
            $table->string('bed_no', 32)->nullable()->comment('床号');
            $table->string('healthcare_record_no', 64)->nullable()->comment('就诊卡号 / 病案号');
            $table->string('trigger_metric', 64)->nullable()->comment('触发指标，如 血钾 / NEWS');
            $table->string('trigger_value', 64)->nullable()->comment('触发值，如 6.8 mmol/L');
            $table->string('threshold', 64)->nullable()->comment('阈值说明，如 >6.0 mmol/L');
            $table->string('status', 16)->default('PENDING')->comment('状态 PENDING/PROCESSING/HANDLED/IGNORED');
            $table->unsignedBigInteger('handler_id')->nullable()->comment('当前处置人 ID');
            $table->string('handler_name', 64)->nullable()->comment('当前处置人姓名');
            $table->string('description', 1000)->nullable()->comment('预警描述');
            $table->timestampTz('triggered_at')->comment('触发时间');
            $table->timestampTz('handled_at')->nullable()->comment('闭环时间');
            $table->string('source', 16)->default('RULE')->comment('来源 RULE 规则触发 / MANUAL 人工上报');
            $table->unsignedInteger('version')->default(0)->comment('乐观锁版本号，处置动作需回传');
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->unique('warning_no');
            $table->index('status');
            $table->index('severity');
            $table->index('category');
            $table->index('dept_id');
            $table->index('org_id');
            $table->index('patient_id');
            $table->index('triggered_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wrn_warning');
    }
};
