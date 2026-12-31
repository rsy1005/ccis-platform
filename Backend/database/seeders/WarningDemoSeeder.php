<?php

namespace Database\Seeders;

use App\Enums\WarningCategory;
use App\Enums\WarningSeverity;
use App\Enums\WarningStatus;
use App\Models\OrgDepartment;
use App\Models\OrgOrganization;
use App\Models\PatPatient;
use App\Models\WrnWarning;
use Illuminate\Database\Seeder;

/**
 * 院内早期预警演示数据（接口文档 02 §4.1）。
 *
 * 20 条预警覆盖 4 种处理状态 × 多科室 × 3 档严重程度，
 * 其中部分患者带 focus 标记，供重点关注页演示。
 */
class WarningDemoSeeder extends Seeder
{
    public function run(): void
    {
        $org = OrgOrganization::factory()->create(['name' => '演示医院']);
        $deptNames = ['重症医学科', '急诊科', '心血管内科', '呼吸内科', '神经内科'];
        $depts = [];

        foreach ($deptNames as $name) {
            $depts[$name] = OrgDepartment::factory()->create(['org_id' => $org->id, 'name' => $name]);
        }

        $specs = [
            // [预警名称, 分类, 严重程度, 状态, 科室, 床号, 触发指标, 触发值, 阈值]
            ['血钾危急值', WarningCategory::LAB_CRITICAL, WarningSeverity::CRITICAL, WarningStatus::PENDING, '重症医学科', 'ICU-03', '血钾', '6.8 mmol/L', '>6.0 mmol/L'],
            ['NEWS 评分恶化', WarningCategory::VITAL_NEWS, WarningSeverity::CRITICAL, WarningStatus::PROCESSING, '重症医学科', 'ICU-05', 'NEWS', '8 分', '≥7 分'],
            ['去甲肾上腺素持续泵入', WarningCategory::VASOACTIVE, WarningSeverity::CRITICAL, WarningStatus::HANDLED, '重症医学科', 'ICU-07', '血管活性药物', '0.12 μg/kg/min', '血压 <90/60 mmHg'],
            ['乳酸持续升高', WarningCategory::LAB_CRITICAL, WarningSeverity::MAJOR, WarningStatus::PENDING, '重症医学科', 'ICU-09', '乳酸', '4.6 mmol/L', '>4.0 mmol/L'],
            ['呼吸频率异常', WarningCategory::VITAL_NEWS, WarningSeverity::MAJOR, WarningStatus::IGNORED, '重症医学科', 'ICU-11', '呼吸频率', '30 次/分', '>28 次/分'],
            ['血氧饱和度下降', WarningCategory::VITAL_NEWS, WarningSeverity::CRITICAL, WarningStatus::PROCESSING, '急诊科', '抢救 2', 'SpO2', '88%', '<90%'],
            ['肌钙蛋白 I 升高', WarningCategory::LAB_CRITICAL, WarningSeverity::CRITICAL, WarningStatus::PENDING, '急诊科', '抢救 5', '肌钙蛋白 I', '12.5 ng/mL', '>0.04 ng/mL'],
            ['GCS 评分下降', WarningCategory::VITAL_NEWS, WarningSeverity::CRITICAL, WarningStatus::HANDLED, '急诊科', '抢救 8', 'GCS', '7 分', '≤8 分'],
            ['心率持续偏快', WarningCategory::VITAL_NEWS, WarningSeverity::MINOR, WarningStatus::PENDING, '急诊科', '留观 3', '心率', '132 次/分', '>120 次/分'],
            ['血压进行性下降', WarningCategory::VITAL_NEWS, WarningSeverity::MAJOR, WarningStatus::PROCESSING, '心血管内科', '内一 12', '收缩压', '86 mmHg', '<90 mmHg'],
            ['血钾偏低', WarningCategory::LAB_CRITICAL, WarningSeverity::MINOR, WarningStatus::IGNORED, '心血管内科', '内一 15', '血钾', '3.1 mmol/L', '<3.5 mmol/L'],
            ['凝血功能异常', WarningCategory::LAB_CRITICAL, WarningSeverity::MAJOR, WarningStatus::HANDLED, '心血管内科', '内一 18', 'D-二聚体', '5.8 mg/L', '>0.5 mg/L'],
            ['体温异常升高', WarningCategory::VITAL_NEWS, WarningSeverity::MINOR, WarningStatus::PENDING, '呼吸内科', '内三 08', '体温', '39.6 ℃', '>38.5 ℃'],
            ['重症肺炎氧合恶化', WarningCategory::VITAL_NEWS, WarningSeverity::CRITICAL, WarningStatus::PROCESSING, '呼吸内科', '内三 11', 'SpO2', '89%', '<92%'],
            ['血气分析危急值', WarningCategory::LAB_CRITICAL, WarningSeverity::MAJOR, WarningStatus::HANDLED, '呼吸内科', '内三 14', '动脉血氧分压', '52 mmHg', '<60 mmHg'],
            ['意识状态波动', WarningCategory::VITAL_NEWS, WarningSeverity::MAJOR, WarningStatus::PENDING, '神经内科', '内四 02', 'GCS', '12 分', '<14 分'],
            ['NIHSS 评分升高', WarningCategory::VITAL_NEWS, WarningSeverity::CRITICAL, WarningStatus::PROCESSING, '神经内科', '内四 05', 'NIHSS', '12 分', '≥8 分'],
            ['夜间血压偏低', WarningCategory::VITAL_NEWS, WarningSeverity::MINOR, WarningStatus::IGNORED, '神经内科', '内四 08', '收缩压', '96 mmHg', '<100 mmHg'],
            ['术后疼痛评分偏高', WarningCategory::OTHER, WarningSeverity::MINOR, WarningStatus::HANDLED, '神经内科', '内四 11', '疼痛评分', '7 分', '≥7 分'],
            ['血糖异常波动', WarningCategory::OTHER, WarningSeverity::MINOR, WarningStatus::PENDING, '急诊科', '留观 6', '血糖', '2.9 mmol/L', '<3.9 mmol/L'],
        ];

        foreach ($specs as $index => [$name, $category, $severity, $status, $deptName, $bedNo, $metric, $value, $threshold]) {
            $patient = PatPatient::factory()->create([
                'org_id' => $org->id,
                'dept_id' => $depts[$deptName]->id,
                // 每种状态的前两条预警患者标记重点关注，供重点关注页演示
                'focus' => in_array($index, [0, 1, 5, 6, 10, 15], true),
            ]);

            WrnWarning::create([
                'warning_no' => 'WRN-DEMO-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'severity' => $severity,
                'category' => $category,
                'warning_name' => $name,
                'patient_id' => $patient->id,
                'org_id' => $org->id,
                'dept_id' => $depts[$deptName]->id,
                'bed_no' => $bedNo,
                'healthcare_record_no' => 'HRN-DEMO-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'trigger_metric' => $metric,
                'trigger_value' => $value,
                'threshold' => $threshold,
                'status' => $status,
                'description' => sprintf('%s患者「%s」%s 触发预警（%s %s，阈值 %s）。', $deptName, $patient->name, $name, $metric, $value, $threshold),
                'triggered_at' => now()->subHours(24 - $index),
                // 已闭环数据补处置人与闭环时间
                'handled_at' => $status === WarningStatus::HANDLED ? now()->subHours(23 - $index) : null,
                'handler_name' => $status === WarningStatus::PENDING ? null : '演示处置人',
                'source' => $index % 5 === 4 ? 'MANUAL' : 'RULE',
                'version' => $status === WarningStatus::PENDING ? 0 : 1,
            ]);
        }
    }
}
