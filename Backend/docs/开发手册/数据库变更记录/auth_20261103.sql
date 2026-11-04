-- ===========================================================================
-- 数据库变更记录 · 登录认证初始化数据
-- ---------------------------------------------------------------------------
-- 变更时间：2026-11-03
-- 变更人员：王威杰（后端）
-- 变更原因：接口文档 05 §4.1 登录认证三个接口（登录 / 退出登录 / 刷新访问令牌）
--           联调需要可登录账号；登录响应按文档 §4.1.1 返回 user.roles，
--           需要一条 ADMIN 角色供初始管理员绑定。
-- 影响范围：sys_user（新增初始管理员）、sys_role（新增 ADMIN 角色）、
--           sys_user_role（管理员与 ADMIN 角色绑定）。
-- 执行方式：由用户手工执行本脚本（agent.md 第四节，后端不得执行数据写入）。
-- 幂等性：全部语句带 WHERE NOT EXISTS，可重复执行。
-- 回滚方案：见文件末尾注释块（默认不回滚，保留账号）。
-- 说明：其余四类预置角色（调度员/急诊医生/接诊医生/护士）随接口文档 05 §4.4
--       角色管理接口落地时一并补齐，本轮不越界铺数据。
-- ===========================================================================

BEGIN;

-- ---------------------------------------------------------------------------
-- 1. ADMIN 角色（sys_role）
--    角色编码存 name 列（spatie 对齐），展示名存 display_name 列；
--    guard_name 全系统固定 api。
-- ---------------------------------------------------------------------------

INSERT INTO sys_role (name, display_name, description, sort_no, status, guard_name, created_at, updated_at)
SELECT 'ADMIN', '管理员', '系统管理员，拥有全部页面权限', 10, 'ENABLED', 'api', now(), now()
WHERE NOT EXISTS (SELECT 1 FROM sys_role WHERE name = 'ADMIN');

-- ---------------------------------------------------------------------------
-- 2. 初始管理员账号（sys_user）
--    登录名 admin；初始密码 Admin@123456（bcrypt 哈希，首次登录后须立即修改）。
--    gender 默认 UNKNOWN；机构/科室待人员管理接口建档后再补。
-- ---------------------------------------------------------------------------

INSERT INTO sys_user (login_name, password_hash, name, gender, occupation, status, employment_status, created_at, updated_at)
SELECT 'admin',
       '$2y$10$SrashLN9xY76hUxEgKmavOWRq20QJAdv0oWSOsdYmcyqR66AhdF/6',
       '系统管理员',
       'UNKNOWN',
       'ADMIN',
       'ENABLED',
       'ACTIVE',
       now(),
       now()
WHERE NOT EXISTS (SELECT 1 FROM sys_user WHERE login_name = 'admin');

-- ---------------------------------------------------------------------------
-- 3. 管理员绑定 ADMIN 角色（sys_user_role）
-- ---------------------------------------------------------------------------

INSERT INTO sys_user_role (user_id, model_type, role_id)
SELECT u.id, 'user', r.id
FROM sys_user u, sys_role r
WHERE u.login_name = 'admin'
  AND r.name = 'ADMIN'
  AND NOT EXISTS (
      SELECT 1 FROM sys_user_role ur
      WHERE ur.user_id = u.id AND ur.role_id = r.id AND ur.model_type = 'user'
  );

COMMIT;

-- ===========================================================================
-- 回滚方案（默认不回滚）
-- ---------------------------------------------------------------------------
-- 删除初始管理员（保留角色）：
--   DELETE FROM sys_user_role WHERE user_id = (SELECT id FROM sys_user WHERE login_name = 'admin');
--   DELETE FROM sys_user WHERE login_name = 'admin';
-- 删除 ADMIN 角色：
--   DELETE FROM sys_user_role WHERE role_id = (SELECT id FROM sys_role WHERE name = 'ADMIN');
--   DELETE FROM sys_role WHERE name = 'ADMIN';
-- ===========================================================================
