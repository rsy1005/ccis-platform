-- =====================================================================
-- 变更时间：2026-11-03
-- 变更人员：后端（AI 辅助）
-- 变更原因：本地测试库 eccis_test 与远程 critical_care_test 做过 80 表
--           权威 DDL 同步，但远程缺 ingest 基础设施 3 表
--           （source_registry / inbox_message / source_observation），
--           导致 IngestEndpointTest 20 个用例报"关系不存在"。
--           本脚本按仓库既有迁移文件（2026_09_21_000001~000004，
--           提交 eb67c5c「后端层级更新」）翻译为 SQL，仅在本地测试库执行。
-- 影响范围：仅本地 127.0.0.1:5432/eccis_test，新增 3 表 + 1 列 + 索引，
--           不触碰远程库，不改动任何既有表。
-- 回滚方案：DROP TABLE source_observation; DROP TABLE inbox_message;
--           DROP TABLE source_registry;（无数据依赖，直接删表即可）
-- =====================================================================

-- 1. 来源注册表（迁移 2026_09_21_000001）
CREATE TABLE source_registry (
    id bigserial PRIMARY KEY,
    source_system_id varchar(255) NOT NULL,
    county_id varchar(255) NOT NULL,
    org_id varchar(255),
    source_type varchar(255) NOT NULL,
    contract_id varchar(255) NOT NULL,
    credential varchar(255) NOT NULL,
    adapter_type varchar(255) NOT NULL DEFAULT 'MOCK',
    schema_version varchar(255) NOT NULL DEFAULT '1.0',
    enabled boolean NOT NULL DEFAULT true,
    created_at timestamp(0),
    updated_at timestamp(0),
    CONSTRAINT source_registry_source_system_id_unique UNIQUE (source_system_id)
);

-- 2. 接入消息主账（迁移 2026_09_21_000002 + 000004 已合并 county_id 列）
CREATE TABLE inbox_message (
    id bigserial PRIMARY KEY,
    envelope_id varchar(255) NOT NULL,
    source_system_id varchar(255) NOT NULL,
    county_id varchar(255),
    source_message_id varchar(255),
    contract_id varchar(255) NOT NULL,
    event_type varchar(255) NOT NULL,
    payload_schema_version varchar(255) NOT NULL,
    payload_digest varchar(64) NOT NULL,
    payload jsonb NOT NULL,
    stage varchar(255) NOT NULL DEFAULT 'RECEIVED',
    occurred_at timestamp(0),
    collected_at timestamp(0),
    received_at timestamp(0) NOT NULL,
    recorded_at timestamp(0),
    created_at timestamp(0),
    updated_at timestamp(0),
    CONSTRAINT inbox_message_source_system_id_envelope_id_unique UNIQUE (source_system_id, envelope_id)
);
CREATE INDEX inbox_message_source_system_id_source_message_id_index ON inbox_message (source_system_id, source_message_id);
CREATE INDEX inbox_message_contract_id_event_type_index ON inbox_message (contract_id, event_type);

-- 3. 来源观察事实（迁移 2026_09_21_000003）
CREATE TABLE source_observation (
    id bigserial PRIMARY KEY,
    county_id varchar(255) NOT NULL,
    source_system_id varchar(255) NOT NULL,
    inbox_id bigint NOT NULL,
    patient_ref varchar(255),
    device_ref varchar(255),
    object_type varchar(255) NOT NULL,
    code varchar(255) NOT NULL,
    name varchar(255),
    value numeric(14, 4),
    unit varchar(255),
    ref_range varchar(255),
    critical boolean NOT NULL DEFAULT false,
    missing_reason varchar(255),
    stale boolean NOT NULL DEFAULT false,
    collected_at timestamp(0),
    created_at timestamp(0),
    updated_at timestamp(0)
);
CREATE INDEX source_observation_patient_ref_code_index ON source_observation (patient_ref, code);
CREATE INDEX source_observation_inbox_id_index ON source_observation (inbox_id);
