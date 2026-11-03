# 数据库变更记录：本地测试库 eccis_test 补建 ingest 三表

- **变更时间**：2026-11-03
- **变更人员**：ASUS-gyz（脚本产出）；经用户确认由代理代为执行
- **变更原因**：按用户指令将远程 `critical_care_test` 的 80 张表权威 DDL 同步进本地 `eccis_test` 后，发现远程缺 ingest 基础设施 3 表（`source_registry` / `inbox_message` / `source_observation`），`IngestEndpointTest` 20 个用例报「关系 "source_registry" 不存在」。这 3 张表在仓库既有迁移文件 `2026_09_21_000001~000004`（提交 `eb67c5c`「后端层级更新」）中定义，属仓库基线，远程测试库未曾部署。
- **影响范围**：仅本地 `127.0.0.1:5432/eccis_test`，新增 3 张表 + 3 个索引 + 2 个唯一约束（`source_registry.source_system_id`、`inbox_message.(source_system_id, envelope_id)`）；不触碰远程库，不改动任何既有表。
- **DDL 依据**：仓库迁移文件 `2026_09_21_000001_create_source_registry_table` / `000002_create_inbox_message_table` / `000003_create_source_observation_table` / `000004_add_county_id_to_inbox_message`（000004 的 `county_id` 列已并入 000002 的建表语句）。
- **脚本**：`2026-11-03-本地测试库eccis_test补建ingest三表.sql`
- **执行方式**：经用户在 AskUserQuestion 中确认「你代跑」，已由代理在本机执行，7 条语句全部成功（3 CREATE TABLE + 4 CREATE INDEX/CONSTRAINT 由表内联建立）。
- **回滚方案**：

  ```sql
  DROP TABLE IF EXISTS source_observation;
  DROP TABLE IF EXISTS inbox_message;
  DROP TABLE IF EXISTS source_registry;
  ```

  （三表为新建，无数据依赖，直接删表即可。）
- **验证**：执行后 `php artisan test` 全量 183 测试 / 702 断言全部通过。
