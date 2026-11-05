-- =====================================================================
-- 变更脚本：床位/科室监控演示数据初始化（critical_care_test 远程测试库）
-- 变更时间：2026-11-04
-- 变更人员：gyz（后端）
-- 变更原因：远程测试库仅有 2 张床位/2 条在院记录，bed_alert、mon_icu_alert、
--           mon_intervention、wrn_warning 全为空，床位监控与科室监控页面无数据可看。
--           本脚本初始化一批可复跑（幂等）的演示数据。
-- 影响范围（均为 INSERT/DELETE 演示数据，不触碰表结构）：
--   pat_patient（新增 3 人，patient_no 前缀 PAT-SEED-2026-）
--   bed_bed（新增 7 张床，bed_no：A-02/A-03/A-04/ICU-02/ICU-03/ICU-04/ICU-05）
--   bed_admission（新增 3 条 ACTIVE，admission_no 前缀 SEED-ADM-2026-）
--   clin_vital / clin_news_score（新增 3 名患者的体征与 NEWS 历史）
--   bed_alert（3 条）/ mon_icu_alert（3 条）/ mon_intervention（2 条）
--   wrn_warning（3 条，warning_no 前缀 SEED-WARN-2026-）
-- 执行方式：由开发同学在数据库工具（Navicat / DBeaver / psql）中手动执行，
--   本脚本不随迁移/Seeder 执行。
-- 回滚方案：见脚本末尾【回滚】段（按本脚本专属前缀删除，先子后父）；
--   本脚本可重复执行（开头先清理同前缀旧数据）。
-- =====================================================================

BEGIN;

-- ---------------------------------------------------------------------
-- 0. 幂等清理：先删本脚本历史产物（子→父），保证可重复执行
-- ---------------------------------------------------------------------
DELETE FROM wrn_warning        WHERE warning_no LIKE 'SEED-WARN-2026-%';
DELETE FROM mon_intervention   WHERE org_id = 373 AND patient_id IN (SELECT id FROM pat_patient WHERE patient_no LIKE 'PAT-SEED-2026-%');
DELETE FROM mon_icu_alert      WHERE org_id = 373 AND patient_id IN (SELECT id FROM pat_patient WHERE patient_no LIKE 'PAT-SEED-2026-%');
DELETE FROM bed_alert          WHERE org_id = 373 AND bed_id IN (SELECT id FROM bed_bed WHERE bed_no IN ('A-02','A-03','A-04','ICU-02','ICU-03','ICU-04','ICU-05') AND org_id = 373);
DELETE FROM clin_news_score    WHERE patient_id IN (SELECT id FROM pat_patient WHERE patient_no LIKE 'PAT-SEED-2026-%');
DELETE FROM clin_vital         WHERE patient_id IN (SELECT id FROM pat_patient WHERE patient_no LIKE 'PAT-SEED-2026-%');
DELETE FROM bed_admission      WHERE admission_no LIKE 'SEED-ADM-2026-%';
DELETE FROM bed_bed            WHERE org_id = 373 AND bed_no IN ('A-02','A-03','A-04','ICU-02','ICU-03','ICU-04','ICU-05');
DELETE FROM pat_patient        WHERE patient_no LIKE 'PAT-SEED-2026-%';

-- ---------------------------------------------------------------------
-- 1. 患者（3 名）
--    既有参照：patient_type=FORMAL / identity_status=LINKED / stage=PENDING
-- ---------------------------------------------------------------------
INSERT INTO pat_patient (patient_no, name, patient_type, identity_status, gender, gender_code, age, age_unit, stage, org_id, dept_id, allergy_history, created_at, updated_at) VALUES
('PAT-SEED-2026-001', '王建国', 'FORMAL', 'LINKED', 'MALE',   '1', 72, 'YEAR', 'PENDING', 373, 234, '青霉素过敏', now(), now()),
('PAT-SEED-2026-002', '陈秀英', 'FORMAL', 'LINKED', 'FEMALE', '2', 55, 'YEAR', 'PENDING', 373, 234, NULL,         now(), now()),
('PAT-SEED-2026-003', '刘志强', 'FORMAL', 'LINKED', 'MALE',   '1', 49, 'YEAR', 'PENDING', 373, 233, NULL,         now(), now());

-- ---------------------------------------------------------------------
-- 2. 床位（急诊科 233 三张 + 重症医学科 234 四张）
--    状态与后续在院记录保持一致：OCCUPIED 的床配 ACTIVE 在院
-- ---------------------------------------------------------------------
INSERT INTO bed_bed (bed_no, org_id, dept_id, area_name, room_no, bed_type, bed_status, is_effective, sort_no, created_at, updated_at) VALUES
('A-02',   373, 233, '急诊留观区', 'A201', 'GENERAL',     'AVAILABLE',   1, 2, now(), now()),
('A-03',   373, 233, '急诊留观区', 'A202', 'GENERAL',     'OCCUPIED',    1, 3, now(), now()),
('A-04',   373, 233, '急诊留观区', 'A203', 'GENERAL',     'CLEANING',    1, 4, now(), now()),
('ICU-02', 373, 234, '重症监护区', 'ICU1', 'ICU',         'OCCUPIED',    1, 2, now(), now()),
('ICU-03', 373, 234, '重症监护区', 'ICU1', 'ICU',         'AVAILABLE',   1, 3, now(), now()),
('ICU-04', 373, 234, '重症监护区', 'ICU2', 'ICU',         'OCCUPIED',    1, 4, now(), now()),
('ICU-05', 373, 234, '重症监护区', 'ICU2', 'ICU',         'MAINTENANCE', 1, 5, now(), now());

-- 注意：床位统计/科室监控接口均按 is_effective=1 过滤（Bed::scopeEffective），
-- 任何来源写入 bed_bed 都必须带 is_effective=1，否则页面统计恒为 0。
-- 库内既有床（TEST-A-01 / TEST-ICU-01）若也为空，重跑本脚本前可手工补：
--   UPDATE bed_bed SET is_effective = 1 WHERE deleted_at IS NULL;

-- ---------------------------------------------------------------------
-- 3. 在院记录（3 条 ACTIVE；uk_bed_admission_active_bed 保证一床一 ACTIVE）
--    严重程度分布：CRITICAL(王建国) / ATTENTION(陈秀英) / STABLE(刘志强)
--    连同既有 TEST-ADM-001(STABLE)/TEST-ADM-002(CRITICAL)，
--    总览监控格 = 危重 2 / 关注 1 / 平稳 2
-- ---------------------------------------------------------------------
INSERT INTO bed_admission (admission_no, patient_id, org_id, dept_id, bed_id, bed_no, admission_type, status, admitted_at, diagnosis, severity, allergy_history, latest_news_score, latest_vital_at, latest_hr, latest_rr, latest_spo2, latest_temp, latest_nibp, source_system, version, created_at, updated_at) VALUES
('SEED-ADM-2026-001',
 (SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-001'), 373, 234,
 (SELECT id FROM bed_bed WHERE org_id = 373 AND bed_no = 'ICU-02'), 'ICU-02',
 'INPATIENT', 'ACTIVE', now() - interval '26 hour', '重症肺炎、I 型呼吸衰竭', 'CRITICAL', '青霉素过敏',
 9, now() - interval '10 minute', 132, 28, 88, 38.6, '98/56', 'LOCAL', 0, now(), now()),
('SEED-ADM-2026-002',
 (SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-002'), 373, 234,
 (SELECT id FROM bed_bed WHERE org_id = 373 AND bed_no = 'ICU-04'), 'ICU-04',
 'INPATIENT', 'ACTIVE', now() - interval '40 hour', '高血压 3 级（极高危）、糖尿病肾病', 'ATTENTION', NULL,
 5, now() - interval '15 minute', 96, 19, 95, 37.2, '168/94', 'LOCAL', 0, now(), now()),
('SEED-ADM-2026-003',
 (SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-003'), 373, 233,
 (SELECT id FROM bed_bed WHERE org_id = 373 AND bed_no = 'A-03'), 'A-03',
 'OBSERVATION', 'ACTIVE', now() - interval '8 hour', '急性胃肠炎，轻度脱水', 'STABLE', NULL,
 2, now() - interval '20 minute', 82, 16, 98, 36.8, '118/72', 'LOCAL', 0, now(), now());

-- ---------------------------------------------------------------------
-- 4. 体征走势（clin_vital，每人最近 4 个时点）与 NEWS 历史（clin_news_score）
-- ---------------------------------------------------------------------
INSERT INTO clin_vital (patient_id, measured_at, hr, rr, spo2, temp, sbp, dbp, source, source_system, created_at) VALUES
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-001'), now() - interval '3 hour', 118, 24, 92, 38.1, 105, 62, 'MONITOR', 'LOCAL', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-001'), now() - interval '2 hour', 124, 26, 90, 38.4, 101, 60, 'MONITOR', 'LOCAL', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-001'), now() - interval '1 hour', 128, 27, 89, 38.5, 99,  58, 'MONITOR', 'LOCAL', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-001'), now() - interval '10 minute', 132, 28, 88, 38.6, 98, 56, 'MONITOR', 'LOCAL', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-002'), now() - interval '3 hour', 102, 18, 96, 37.0, 175, 98, 'MONITOR', 'LOCAL', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-002'), now() - interval '2 hour', 100, 19, 95, 37.1, 172, 96, 'MONITOR', 'LOCAL', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-002'), now() - interval '1 hour', 98,  19, 95, 37.2, 170, 95, 'MONITOR', 'LOCAL', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-002'), now() - interval '15 minute', 96, 19, 95, 37.2, 168, 94, 'MONITOR', 'LOCAL', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-003'), now() - interval '3 hour', 88, 17, 97, 37.0, 122, 76, 'MONITOR', 'LOCAL', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-003'), now() - interval '2 hour', 86, 16, 98, 36.9, 120, 74, 'MONITOR', 'LOCAL', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-003'), now() - interval '1 hour', 84, 16, 98, 36.8, 119, 73, 'MONITOR', 'LOCAL', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-003'), now() - interval '20 minute', 82, 16, 98, 36.8, 118, 72, 'MONITOR', 'LOCAL', now());

INSERT INTO clin_news_score (patient_id, total_score, risk_level, rule_version, calculated_at, source, created_at) VALUES
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-001'), 7, 'HIGH',   'V1', now() - interval '3 hour',  'SYSTEM', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-001'), 8, 'HIGH',   'V1', now() - interval '2 hour',  'SYSTEM', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-001'), 9, 'HIGH',   'V1', now() - interval '10 minute', 'SYSTEM', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-002'), 6, 'MEDIUM', 'V1', now() - interval '3 hour',  'SYSTEM', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-002'), 5, 'MEDIUM', 'V1', now() - interval '15 minute', 'SYSTEM', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-003'), 3, 'LOW',    'V1', now() - interval '3 hour',  'SYSTEM', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-003'), 2, 'LOW',    'V1', now() - interval '20 minute', 'SYSTEM', now());

-- ---------------------------------------------------------------------
-- 5. 床位预警（bed_alert）
-- ---------------------------------------------------------------------
INSERT INTO bed_alert (admission_id, bed_id, patient_id, org_id, dept_id, alert_type, level, trigger_value, status, description, triggered_at, created_at) VALUES
((SELECT id FROM bed_admission WHERE admission_no = 'SEED-ADM-2026-001'),
 (SELECT id FROM bed_bed WHERE org_id = 373 AND bed_no = 'ICU-02'),
 (SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-001'),
 373, 234, 'VITAL_ABNORMAL', 'CRITICAL', 'SpO2 88%',
 'PENDING', '血氧饱和度持续低于 90%，呼吸频率 28 次/分', now() - interval '25 minute', now()),
((SELECT id FROM bed_admission WHERE admission_no = 'SEED-ADM-2026-002'),
 (SELECT id FROM bed_bed WHERE org_id = 373 AND bed_no = 'ICU-04'),
 (SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-002'),
 373, 234, 'VITAL_ABNORMAL', 'MAJOR', 'NIBP 168/94mmHg',
 'PENDING', '血压较基线明显升高，需评估降压方案', now() - interval '50 minute', now()),
((SELECT id FROM bed_admission WHERE admission_no = 'TEST-ADM-002'),
 8, 66,
 373, 234, 'NEWS_RISE', 'MAJOR', 'NEWS 11',
 'HANDLED', 'NEWS 评分较前次上升 4 分，已通知值班医师处理', now() - interval '5 hour', now()),
((SELECT id FROM bed_admission WHERE admission_no = 'SEED-ADM-2026-003'),
 (SELECT id FROM bed_bed WHERE org_id = 373 AND bed_no = 'A-03'),
 (SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-003'),
 373, 233, 'LONG_BED_OCCUPANCY', 'MINOR', '留观超 8 小时',
 'PENDING', '急诊留观时间超阈值，建议评估收住院或转诊', now() - interval '2 hour', now());

-- ---------------------------------------------------------------------
-- 6. ICU 预警筛查（mon_icu_alert）
--    状态枚举：PENDING 待复核 / REVIEWING 处置中 / HANDLED 已处置
-- ---------------------------------------------------------------------
INSERT INTO mon_icu_alert (patient_id, admission_id, org_id, dept_id, alert_item, score, status, description, occurred_at, handled_at, handled_by, ext_source, created_at) VALUES
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-001'),
 (SELECT id FROM bed_admission WHERE admission_no = 'SEED-ADM-2026-001'), 373, 234,
 'NEWS 评分≥7', 9, 'PENDING', 'NEWS 9 分（高危），建议即刻复核并升级监护等级', now() - interval '10 minute', NULL, NULL, 'LOCAL', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-001'),
 (SELECT id FROM bed_admission WHERE admission_no = 'SEED-ADM-2026-001'), 373, 234,
 '血气异常（PaO2/FiO2<200）', 6.5, 'REVIEWING', '氧合指数进行性下降，正联系呼吸科会诊', now() - interval '2 hour', NULL, NULL, 'LOCAL', now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-002'),
 (SELECT id FROM bed_admission WHERE admission_no = 'SEED-ADM-2026-002'), 373, 234,
 '血压异常升高', 5, 'HANDLED', '血压 168/94mmHg，已调整降压方案并持续观察', now() - interval '6 hour', now() - interval '5 hour', 726, 'LOCAL', now());

-- ---------------------------------------------------------------------
-- 7. 干预记录（mon_intervention）
--    状态枚举：PENDING 待处理 / REVIEWED 已处理 / ARCHIVED 已归档
-- ---------------------------------------------------------------------
INSERT INTO mon_intervention (patient_id, admission_id, org_id, dept_id, prediction, measure, status, doctor_id, predicted_at, version, created_at, updated_at) VALUES
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-001'),
 (SELECT id FROM bed_admission WHERE admission_no = 'SEED-ADM-2026-001'), 373, 234,
 '未来 2 小时内病情恶化风险 78%（模型 V3）',
 '建议：上调氧流量并复查血气；准备无创通气；通知二线医师到场',
 'PENDING', NULL, now() - interval '30 minute', 0, now(), now()),
((SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-002'),
 (SELECT id FROM bed_admission WHERE admission_no = 'SEED-ADM-2026-002'), 373, 234,
 '未来 24 小时内再发血压骤升风险 45%（模型 V3）',
 '建议：静脉泵入乌拉地尔，控制目标 <150/90mmHg；限盐监测出入量',
 'REVIEWED', 726, now() - interval '4 hour', 0, now(), now());

-- ---------------------------------------------------------------------
-- 8. 患者预警（wrn_warning，总览"未处理预警数"口径：PENDING+PROCESSING）
-- ---------------------------------------------------------------------
INSERT INTO wrn_warning (warning_no, severity, category, warning_name, patient_id, admission_id, org_id, dept_id, bed_no, status, description, triggered_at, source, version, created_at, updated_at) VALUES
('SEED-WARN-2026-001', 'CRITICAL', 'VITAL_NEWS', 'NEWS 评分高危',
 (SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-001'),
 (SELECT id FROM bed_admission WHERE admission_no = 'SEED-ADM-2026-001'), 373, 234, 'ICU-02',
 'PENDING', 'NEWS 9 分（≥7 为高危），血氧 88%，需立即处置', now() - interval '10 minute', 'RULE', 0, now(), now()),
('SEED-WARN-2026-002', 'MAJOR', 'VITAL_NEWS', '血压异常升高',
 (SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-002'),
 (SELECT id FROM bed_admission WHERE admission_no = 'SEED-ADM-2026-002'), 373, 234, 'ICU-04',
 'PROCESSING', '收缩压持续 >160mmHg，已通知值班医师', now() - interval '50 minute', 'RULE', 0, now(), now()),
('SEED-WARN-2026-003', 'CRITICAL', 'LAB_CRITICAL', '危急值：血钾 6.5mmol/L',
 (SELECT id FROM pat_patient WHERE patient_no = 'PAT-SEED-2026-001'),
 (SELECT id FROM bed_admission WHERE admission_no = 'SEED-ADM-2026-001'), 373, 234, 'ICU-02',
 'PENDING', '检验危急值未闭环，请核对并处理', now() - interval '3 hour', 'HIS', 0, now(), now());

COMMIT;

-- =====================================================================
-- 【回滚】单独执行以下语句即可完全撤销本次演示数据（先子后父）：
-- =====================================================================
-- BEGIN;
-- DELETE FROM wrn_warning        WHERE warning_no LIKE 'SEED-WARN-2026-%';
-- DELETE FROM mon_intervention   WHERE org_id = 373 AND patient_id IN (SELECT id FROM pat_patient WHERE patient_no LIKE 'PAT-SEED-2026-%');
-- DELETE FROM mon_icu_alert      WHERE org_id = 373 AND patient_id IN (SELECT id FROM pat_patient WHERE patient_no LIKE 'PAT-SEED-2026-%');
-- DELETE FROM bed_alert          WHERE org_id = 373 AND bed_id IN (SELECT id FROM bed_bed WHERE bed_no IN ('A-02','A-03','A-04','ICU-02','ICU-03','ICU-04','ICU-05') AND org_id = 373);
-- DELETE FROM clin_news_score    WHERE patient_id IN (SELECT id FROM pat_patient WHERE patient_no LIKE 'PAT-SEED-2026-%');
-- DELETE FROM clin_vital         WHERE patient_id IN (SELECT id FROM pat_patient WHERE patient_no LIKE 'PAT-SEED-2026-%');
-- DELETE FROM bed_admission      WHERE admission_no LIKE 'SEED-ADM-2026-%';
-- DELETE FROM bed_bed            WHERE org_id = 373 AND bed_no IN ('A-02','A-03','A-04','ICU-02','ICU-03','ICU-04','ICU-05');
-- DELETE FROM pat_patient        WHERE patient_no LIKE 'PAT-SEED-2026-%';
-- COMMIT;
-- =====================================================================
