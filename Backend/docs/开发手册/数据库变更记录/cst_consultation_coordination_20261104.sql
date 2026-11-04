-- =====================================================================
-- 变更脚本：新建会诊协调请求表 cst_consultation_coordination
-- 变更时间：2026-11-04
-- 变更人员：gyz（代学长补录——ConsultationCoordinationTest 头注引用的
--           cst_consultation_coordination_20261104.sql 从未提交到仓库）
-- 变更原因：main 合入的会诊协调接口（POST /api/v1/consultations/{id}/coordination）
--           及其 Feature 测试依赖本表，本地测试库缺表导致 11 个用例 500
-- 影响范围：本地测试库 eccis_test 新增 1 张表；不改任何既有表
-- 回滚方案：DROP TABLE IF EXISTS cst_consultation_coordination;
--           （表为纯新增留痕表，无既有数据依赖）
-- =====================================================================

CREATE TABLE IF NOT EXISTS cst_consultation_coordination (
    id                bigserial PRIMARY KEY,
    consultation_id   bigint       NOT NULL,
    reason            varchar(500) NULL,
    channel           varchar(100) NOT NULL,
    notified_count    integer      NOT NULL DEFAULT 0,
    notified_user_ids jsonb        NOT NULL DEFAULT '[]'::jsonb,
    status            varchar(20)  NOT NULL,
    created_by        bigint       NOT NULL,
    created_at        timestamp    NOT NULL,
    CONSTRAINT fk_coordination_consultation
        FOREIGN KEY (consultation_id) REFERENCES cst_consultation (id)
);

CREATE INDEX IF NOT EXISTS idx_coordination_consultation
    ON cst_consultation_coordination (consultation_id, created_at DESC);
