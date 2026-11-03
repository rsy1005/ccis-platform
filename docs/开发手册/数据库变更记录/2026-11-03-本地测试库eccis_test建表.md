# 数据库变更记录：本地测试库 eccis_test 建表

- **变更时间**：2026-11-03
- **变更人员**：ASUS-gyz（脚本产出）；执行人见「执行方式」
- **变更原因**：测试套件需要独立测试库（CLAUDE.md 数据库红线：测试禁止连接 `.env` 指向的真实业务库）。本地 127.0.0.1 新建 PostgreSQL 16 实例与空库 `eccis_test`（经用户确认，由代理代为创建实例与库本身），本脚本为该库提供建表结构。
- **影响范围**：仅本地 `127.0.0.1:5432/eccis_test`，共 17 张表：
  `sys_user`、`org_organization`、`org_department`、`pat_patient`、`bed_bed`、`bed_admission`、`bed_alert`、`dev_device`、`ems_event`、`ems_ambulance`、`cst_consultation`、`cst_consultation_handover`、`sys_duty_queue`、`sys_duty_shift`、`source_registry`、`inbox_message`、`source_observation`
- **DDL 依据**：仓库既有 migration（`2026_09_21_*` source/inbox 系列）+ 各模型 `fillable`/`casts` + 测试夹具（`ConsultationFixtures` 等）实际写入列。除 `bed_*` 的 CHECK 值域与 partial unique 索引外，业务列一律可空——测试仅写入/查询所列字段，宽松约束不影响用例。`docs/数据库设计/建表脚本V0.2` 恢复进仓库后，应以权威 DDL 重做本库。
- **脚本**：`2026-11-03-本地测试库eccis_test建表.sql`（已含表内注释与回滚段）
- **执行方式**：按数据库红线交由用户执行：

  ```bash
  D:/pgsql/pgsql/bin/psql.exe -U eccis -h 127.0.0.1 -d eccis_test -f "docs/开发手册/数据库变更记录/2026-11-03-本地测试库eccis_test建表.sql"
  ```

- **回滚方案**：脚本末尾附 `DROP TABLE ... CASCADE` 段；或整库放弃重建（`DROP DATABASE eccis_test` 后重建于用户）。
- **验证**：脚本已在本地实例的临时校验库 `eccis_schema_check` 上完整执行通过（19 个 CREATE 语句、17 张表落库），校验库验证后即删除；未对 `eccis_test` 本身及任何远程库执行。
