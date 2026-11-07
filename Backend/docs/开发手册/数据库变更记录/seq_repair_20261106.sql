-- ===========================================================================
-- 数据库变更记录 · 共享测试库序列修复（2026-11-06 清空事故遗留）
-- ---------------------------------------------------------------------------
-- 变更时间：2026-11-06
-- 变更人员：gyz（脚本由后端生成，交由有权限者手工执行）
-- 变更原因：2026-11-06 下午 critical_care_test 共享测试库疑似被整库清空重置，
--           各表数据由团队陆续回补，但 PostgreSQL 序列计数器未随之恢复——
--           实测 ems_dispatch_task 新插入行获得 id=253，而该表存量 id 已到 7101+，
--           后续插入将撞主键（duplicate key）。
-- 影响范围：critical_care_test 库 public 下所有「序列当前值 < 存量 max(id)」的
--           序列（典型：ems_dispatch_task、ems_dispatch_node、wrn_warning 等）。
--           仅重置序列计数器，不改表结构、不读写任何业务行。
-- 执行方式：由用户手工执行本脚本（数据库红线：后端不执行任何数据库变更）。
-- 幂等性：可重复执行——仅当 last_value < max(id) 时 setval，已修复的表自动跳过。
-- 回滚方案：无需回滚（序列只增不减，setval 向前对齐不影响已存在行）；
--           执行前可先跑文末「只读探查」确认将被修复的序列清单。
-- ===========================================================================

-- ---------------------------------------------------------------------------
-- 0. 只读探查（执行修复前先跑这段，确认影响面；不做任何修改）
--    列出所有绑定在表首列（id）上、且序列落后于存量 max(id) 的序列。
-- ---------------------------------------------------------------------------
-- SELECT s.schemaname, s.sequencename, s.last_value, d.refobjid::regclass AS table_name
-- FROM pg_sequences s
-- JOIN pg_class c ON c.relname = s.sequencename AND c.relnamespace = 'public'::regnamespace
-- JOIN pg_depend d ON d.objid = c.oid AND d.deptype = 'a' AND d.refobjsubid = 1;
-- （对每张表再核对 SELECT max(id) FROM <table> 与 last_value 的差）

-- ---------------------------------------------------------------------------
-- 1. 修复语句：重置所有「序列落后于存量 max(id)」的序列
--    逐表比对序列 last_value 与 max(id)，落后才 setval 到 max(id)
--    （setval 默认 is_called=true，下一次 nextval = max(id)+1）。
-- ---------------------------------------------------------------------------
DO $$
DECLARE
    r        RECORD;
    seq_val  BIGINT;
    max_id   BIGINT;
BEGIN
    FOR r IN
        SELECT DISTINCT
               s.schemaname          AS sch,
               s.sequencename        AS seq_name,
               d.refobjid::regclass  AS tbl
        FROM pg_sequences s
        JOIN pg_class c
          ON c.relname = s.sequencename
         AND c.relnamespace = 'public'::regnamespace
        JOIN pg_depend d
          ON d.objid = c.oid
         AND d.deptype = 'a'
         AND d.refobjsubid = 1   -- 绑定在表第一列（各表均为 id 主键）
    LOOP
        BEGIN
            EXECUTE format('SELECT last_value FROM %I.%I', r.sch, r.seq_name) INTO seq_val;
            EXECUTE format('SELECT max(id) FROM %I', r.tbl) INTO max_id;

            IF max_id IS NOT NULL AND seq_val IS NOT NULL AND seq_val < max_id THEN
                EXECUTE format('SELECT setval(%L, %s)', r.sch || '.' || r.seq_name, max_id);
                RAISE NOTICE '已修复序列 %.%：last_value % -> %（表 %）',
                    r.sch, r.seq_name, seq_val, max_id, r.tbl;
            END IF;
        EXCEPTION WHEN OTHERS THEN
            -- 个别序列绑定的列不是 id（无 id 列的表）则跳过，不影响其余表
            RAISE NOTICE '跳过 %.%（表 %）：%', r.sch, r.seq_name, r.tbl, SQLERRM;
        END;
    END LOOP;
END $$;

-- ---------------------------------------------------------------------------
-- 2. 执行后复核（只读）：确认不存在仍落后的序列
--    逐表执行 SELECT max(id) FROM <table> 并与 pg_sequences.last_value 对比，
--    或重跑本业务 5.10 同步冒烟：新建 120 镜像行不再报 duplicate key。
-- ===========================================================================
