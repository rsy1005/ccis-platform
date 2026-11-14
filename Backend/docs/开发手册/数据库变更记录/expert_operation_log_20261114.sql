-- ===========================================================================
-- 数据库变更记录 · 专家操作日志表（expert_operation_log）
-- ---------------------------------------------------------------------------
-- 变更时间：2026-11-14
-- 变更人员：王威杰（后端）
-- 变更原因：GET /api/v1/experts/operation-logs 返回 60001「数据库连接失败」。
--           实际根因不是连接故障，而是 public.sql 未预置本表、迁移也未在库上
--           执行过（目标库无 migrations 表，85 张业务表均由 public.sql 建立），
--           查询抛 SQLSTATE 42P01 relation "expert_operation_log" does not exist，
--           被 Handler 统一归为 QueryException → 60001。
-- 影响范围：新增 expert_operation_log 一张表 + 一个联合索引，不改动既有表。
-- 结构依据：database/migrations/2026_11_13_000001_create_expert_tables.php
--           （ExpertOperationLogger 写入字段、ExpertOperationLogQueryService
--            查询/排序/筛选字段严格对齐）。
-- 执行方式：由用户手工执行本脚本（agent.md 第四节，后端不得执行建表/改库）。
-- 幂等性：CREATE TABLE / INDEX 均带 IF NOT EXISTS，可重复执行。
-- 回滚方案：见文件末尾注释块。
-- 注意：本表不存在时，专家新增 / 编辑 / 删除 / 启停 / 重置密码等所有写操作
--       也会在 ExpertOperationLogger::record() 处失败并返回 60001（日志写入未
--       做异常吞掉），因此本脚本需与查询接口一同修复。
-- ===========================================================================

BEGIN;

-- ---------------------------------------------------------------------------
-- 1. 专家操作日志表
--    expert_name 冗余存储：专家删除后仍可追溯。
--    action 存操作类型枚举值（CREATE / UPDATE / DELETE / STATUS / PASSWORD 等）。
--    operator / operator_id 为操作人快照，不建外键（人员可能变动或被删）。
--    operator 在 PG 中为 unreserved，可直接作列名。
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS expert_operation_log (
    id          bigserial                PRIMARY KEY,
    expert_id   bigint                   NOT NULL,
    expert_name varchar(64)              NOT NULL,
    action      varchar(32)              NOT NULL,
    detail      varchar(500),
    operator    varchar(64),
    operator_id bigint,
    created_at  timestamp with time zone NOT NULL DEFAULT now()
);

COMMENT ON TABLE  expert_operation_log             IS '专家管理操作日志（只写不改）';
COMMENT ON COLUMN expert_operation_log.expert_id   IS '专家ID（冗余，不建外键）';
COMMENT ON COLUMN expert_operation_log.expert_name IS '专家姓名快照，便于删除后追溯';
COMMENT ON COLUMN expert_operation_log.action      IS '操作类型：CREATE/UPDATE/DELETE/STATUS/PASSWORD';
COMMENT ON COLUMN expert_operation_log.operator    IS '操作人姓名快照';
COMMENT ON COLUMN expert_operation_log.operator_id IS '操作人 sys_user.id';

-- ---------------------------------------------------------------------------
-- 2. 索引
--    联合索引服务「按专家追溯」；列表页整体排序（created_at DESC, id DESC）
--    由主键倒序 + 该索引辅助，量级小，不再额外建单独 created_at 索引。
-- ---------------------------------------------------------------------------

CREATE INDEX IF NOT EXISTS expert_operation_log_expert_id_created_at_index
    ON expert_operation_log (expert_id, created_at);

COMMIT;

-- ===========================================================================
-- 回滚方案（默认不回滚）
-- ---------------------------------------------------------------------------
-- DROP TABLE IF EXISTS expert_operation_log;
-- ===========================================================================
