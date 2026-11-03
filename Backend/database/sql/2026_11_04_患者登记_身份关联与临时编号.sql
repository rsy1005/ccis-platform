-- ============================================================
-- 患者登记模块身份关联/临时编号建表脚本（接口文档 01 §4.4）
-- 目标库：测试库 critical_care_test（PostgreSQL）
-- 幂等：可重复执行
-- ============================================================

-- 1) pat_patient 补列：临时编号 + 正式档案关联
alter table pat_patient add column if not exists temp_no varchar(32);
alter table pat_patient add column if not exists linked_patient_id bigint;
create unique index if not exists uk_pat_patient_temp_no on pat_patient (temp_no);
create index if not exists idx_pat_patient_linked_patient_id on pat_patient (linked_patient_id);
comment on column pat_patient.temp_no is '临时编号，TMP 前缀';
comment on column pat_patient.linked_patient_id is '关联的正式患者 ID';

-- 2) 临时身份与正式档案关联记录（接口文档 01 §4.4.19~4.4.21）
create table if not exists pat_identity_link (
    id                   bigserial primary key,
    direction            varchar(32)  not null default 'TEMP_TO_FORMAL',
    temp_patient_id      bigint       not null,
    temp_no              varchar(32)  null,
    temp_name            varchar(64)  null,
    formal_patient_id    bigint       null,
    formal_patient_no    varchar(32)  null,
    formal_name          varchar(64)  null,
    hip_patient_id       varchar(64)  not null,
    medical_record_no    varchar(64)  null,
    healthcare_record_no varchar(64)  null,
    status               varchar(16)  not null default 'ACTIVE',
    confirm_note         varchar(255) null,
    reason               varchar(255) null,
    corrected_at         timestamptz  null,
    linked_at            timestamptz  not null default now(),
    linked_by            bigint       null,
    linked_by_name       varchar(64)  null,
    created_at           timestamptz  not null default now(),
    updated_at           timestamptz  not null default now()
);
create index if not exists idx_pat_identity_link_formal on pat_identity_link (formal_patient_id);
create index if not exists idx_pat_identity_link_hip on pat_identity_link (hip_patient_id);
-- 同一临时患者同时只允许一条 ACTIVE 关联
create unique index if not exists uk_pat_identity_link_active
    on pat_identity_link (temp_patient_id) where status = 'ACTIVE';
comment on table pat_identity_link is '临时身份与正式档案的关联记录';

-- 3) 临时编号序列与预留（接口文档 01 §4.4.16）
create table if not exists pat_temp_no_seq (
    id                 bigserial primary key,
    temp_no            varchar(32) not null,
    temp_date          date        not null,
    seq                integer     not null,
    client_request_id  varchar(64) null,
    reserved_token     varchar(32) not null,
    status             varchar(16) not null default 'RESERVED',
    reserved_at        timestamptz not null default now(),
    reserved_until     timestamptz not null,
    used_at            timestamptz null,
    patient_id         bigint      null,
    created_at         timestamptz not null default now()
);
create unique index if not exists uk_pat_temp_no_seq_no on pat_temp_no_seq (temp_no);
create index if not exists idx_pat_temp_no_seq_date on pat_temp_no_seq (temp_date, seq);
create index if not exists idx_pat_temp_no_seq_client on pat_temp_no_seq (client_request_id);
comment on table pat_temp_no_seq is '临时编号序列与预留';
