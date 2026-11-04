<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 患者表补充临时编号与正式档案关联列（接口文档 01 §4.4 差异清单 04/05）。
 *
 * temp_no：临时患者编号（TMP 前缀），正式患者为 null；
 * linked_patient_id：临时患者关联到正式档案后指向的本地正式患者 ID。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pat_patient', function (Blueprint $table) {
            if (! Schema::hasColumn('pat_patient', 'temp_no')) {
                $table->string('temp_no', 32)->nullable()->unique()->comment('临时编号，TMP 前缀');
            }

            if (! Schema::hasColumn('pat_patient', 'linked_patient_id')) {
                $table->unsignedBigInteger('linked_patient_id')->nullable()->index()->comment('关联的正式患者 ID');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pat_patient', function (Blueprint $table) {
            if (Schema::hasColumn('pat_patient', 'temp_no')) {
                $table->dropUnique(['temp_no']);
                $table->dropColumn('temp_no');
            }

            if (Schema::hasColumn('pat_patient', 'linked_patient_id')) {
                $table->dropIndex(['linked_patient_id']);
                $table->dropColumn('linked_patient_id');
            }
        });
    }
};
