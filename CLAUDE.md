# CLAUDE.md

项目规范见 `agent.md` 与 `docs/开发手册/`,冲突时以 `agent.md` 为第一顺位。

## 数据库红线

- **任何对数据库的修改操作（建表、删表、加字段、改字段、加/删索引、数据迁移、数据订正等）必须交由用户执行。**
- 后端可以产出可执行的变更脚本（SQL 或迁移文件）并放入版本管理，但只交付脚本与说明，不执行。
- 变更脚本必须包含变更时间、变更人员、变更原因、影响范围、回滚方案，并按 `docs/开发手册/数据库变更记录` 规范记录。
- 允许编写**只读探查脚本**查看库中的表结构与数据（如 `SHOW TABLES`、`DESC`、`SHOW CREATE TABLE`、只读 `SELECT`），用于理解现状；**严禁任何写操作**（`INSERT/UPDATE/DELETE/ALTER/CREATE/DROP/TRUNCATE/RENAME` 等）。
- 测试禁止连接 `.env` 指向的真实业务库，必须使用独立的 `test` 库（见单元测试规范）。

## Agent skills

### Issue tracker

GitHub Issues(yds-medical/eccis-platform,gh CLI 读写)。See `docs/agents/issue-tracker.md`.

### Triage labels

五个默认角色标签,标签名与角色名相同。See `docs/agents/triage-labels.md`.

### Domain docs

单上下文:根目录 GLOSSARY.md + docs/adr/。See `docs/agents/domain.md`.
