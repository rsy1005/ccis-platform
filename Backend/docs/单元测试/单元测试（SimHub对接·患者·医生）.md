# 单元测试用例：SimHub 患者与医生对接层

> **所属流程**：团队标准开发流程 · 阶段五 ｜ **生效日期**：2026-11-06 ｜ **适用范围**：主系统 → SimHub 模拟器**患者 / 医生**相关接口 ｜ **维护**：技术负责人 TL
>
> **核心目标**：用单元测试锁定接口逻辑正确性、明确报错内容；测试数据与真实业务数据 **100% 隔离**；每个接口开发完成后必须配套编写覆盖正常、异常、边界、权限等各类条件的测试用例。

---

## 目录

- [1. 阶段目标与价值定位](#1-阶段目标与价值定位)
- [2. 测试分层模型](#2-测试分层模型)
- [3. 患者与医生对接层测试规范（Laravel / PHP）](#3-患者与医生对接层测试规范laravel--php)
  - [3.1 全局错误码定义表](#31-全局错误码定义表)
  - [3.2 代码分层架构与组件定义](#32-代码分层架构与组件定义)
  - [3.3 接口测试用例明细](#33-接口测试用例明细)
    - [3.3.0 通用约定](#330-通用约定)
    - [3.3.1 API-04 患者档案](#331-api-04-患者档案)
    - [3.3.2 API-05 就诊记录](#332-api-05-就诊记录)
    - [3.3.3 C01 刷证读卡](#333-c01-刷证读卡)
    - [3.3.4 N01 院前病历](#334-n01-院前病历)
    - [3.3.5 T-01 车载换 token（前置）](#335-t-01-车载换-token前置)
    - [3.3.6 T-03 患者查重](#336-t-03-患者查重)
    - [3.3.7 API-01 职工目录（医生）](#337-api-01-职工目录医生)
    - [3.3.8 T-14 人员核验（医生）](#338-t-14-人员核验医生)
  - [3.4 测试代码分层映射与执行规范](#34-测试代码分层映射与执行规范)
- [4. 覆盖率门禁](#4-覆盖率门禁)
- [5. 回归用例纪律](#5-回归用例纪律)
- [6. 评审要求](#6-评审要求)
- [7. 常见问题与避坑指南](#7-常见问题与避坑指南)

---

## 1. 阶段目标与价值定位

单元测试是质量内建的第一道防线。本层是主系统与外部医院平台的**边界层**，缺陷一旦漏到联调或上线，定位成本远高于内部逻辑。

| 目标 | 说明 |
|------|------|
| **锁定接口逻辑正确性** | 患者 / 医生相关 7 个业务接口 + 1 个车载鉴权前置接口的路径、方法、鉴权、入参归一、分页语义全部按接口文档锁定 |
| **明确报错内容** | 上游 `code` 必须转成可读的主系统错误码与消息，不把模拟器原文或堆栈抛给用户 |
| **边界与异常提前暴露** | 四选一标识、空串、超长页大小、`status` 枚举、`长期` 证件、紧凑日期、非数字 `staffId` 等边界 |
| **回归安全网** | 修 bug 必须补一条回归用例，防止模拟器行为变化后再次踩坑 |
| **质量内建而非事后补救** | 上游字段变更在单测阶段即可暴露，不等联调 |

> **一句话原则**：AI 可以写代码，但判断代码"逻辑是否正确"必须由人通过单测来验证。

---

## 2. 测试分层模型

```
┌─────────────────────────────────────────────────┐
│  4 · E2E 测试（可选，主流程覆盖）                 │  ← 急救全链路，端到端验证
├─────────────────────────────────────────────────┤
│  3 · 自动化门禁（CI 自动跑，禁止合并）             │  ← 覆盖率、Pint、密钥扫描
├─────────────────────────────────────────────────┤
│  2 · 功能测试（接口全链路，后端必备）              │  ← 主系统对外 HTTP 接口
├─────────────────────────────────────────────────┤
│  1 · 单元测试（纯逻辑，最多，覆盖最广）            │  ← 本文档范围
└─────────────────────────────────────────────────┘
```

本文档只覆盖 **第 1 层**：`tests/Unit/Simhub`。该层不启动数据库、不发真实网络请求，全部通过 `Http::fake()` 与 array 缓存驱动。

| 层级 | 目录 | 本层被测对象 |
|---|---|---|
| **HTTP 层** | `app/Services/Simhub/Http/` | 双鉴权、信封解包、错误映射、重试、token 缓存 |
| **Client 层** | `app/Services/Simhub/Client/` | 医院侧 5 个 + 车载侧 3 个接口 |
| **Mapper 层** | `app/Services/Simhub/Mapper/` | 报文 → `hip_patient_profile` / `hip_encounter` / `hip_staff` / `pat_ocr_record` |
| **Feature 层** | `tests/Feature`（不在本文档） | 主系统对外接口全链路，另见各业务模块文档 |

---

## 3. 患者与医生对接层测试规范（Laravel / PHP）

> **适用框架**：Laravel + PHPUnit + `Http::fake()` + `Cache`（array 驱动）
> **接口来源**：《主系统调用模拟器接口文档_V1.0》§3 / §5.1 / §5.3 / §5.4 / §7 / §9
> **落库口径**：`public.sql` 中 `hip_patient_profile` / `hip_encounter` / `hip_staff` / `pat_ocr_record`

---

### 3.1 全局错误码定义表

> **所有失败用例的"预期错误类型"必须严格从下表引用，禁止自造非标准类型。**
>
> **具体定义看 `app/Enums/ResponseCode.php`**

#### 3.1.1 本层涉及的主系统错误码

| 业务码 (code) | 错误类型 (Error Type) | 含义说明 | 对应 HTTP 状态码 |
| :--- | :--- | :--- | :--- |
| `0` | `SUCCESS` | 请求处理成功，`data` 已解包 | 200 OK |
| `10001` | `PARAM_ERROR` | 必填缺失、枚举非法、取值越界（对接层入参校验） | 422 Unprocessable Entity |
| `30001` | `DATA_NOT_FOUND` | 上游明确返回资源不存在（如患者不存在） | 404 Not Found |
| `40001` | `BUSINESS_ERROR` | 上游业务规则拒绝（如结构版本不支持） | 400 Bad Request |
| `50008` | `THIRD_PARTY_TIMEOUT` | 上游不可用、超时、响应结构异常、未授权 | 503 Service Unavailable |
| `90006` | `CONFIG_ERROR` | 接入配置错误（未知鉴权侧等） | 500 Internal Server Error |

#### 3.1.2 模拟器错误码 → 主系统错误码映射（强制）

| 模拟器 code | 模拟器含义 | 主系统 code | 错误类型 | HTTP | 是否重试 |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `0` | 成功 | `0` | `SUCCESS` | 200 | - |
| `401` | 未授权 / token 失效 | `50008` | `THIRD_PARTY_TIMEOUT` | 503 | 换 token 后重放 1 次 |
| `404` | 资源不存在 | `30001` | `DATA_NOT_FOUND` | 404 | 否 |
| `415` | 报文结构版本不支持 | `40001` | `BUSINESS_ERROR` | 400 | 否 |
| `601` | 调用方参数错误 | `10001` | `PARAM_ERROR` | 422 | **绝不重试** |
| `602` | 调用方参数取值非法 | `10001` | `PARAM_ERROR` | 422 | **绝不重试** |
| `500` / 其他 | 服务内部错误 | `50008` | `THIRD_PARTY_TIMEOUT` | 503 | 最多 3 次 |

> **重试红线**：仅 `5xx` 与连接超时重试，最多 3 次；`401` 由 `TerminalTokenService` 换 token 后重放一次；`601/602/415/404` 一律不重试，避免放大下游压力。

---

### 3.2 代码分层架构与组件定义

#### 3.2.1 主代码分层骨架（项目结构）

```text
Backend/
├── config/
│   └── services.php                              # 【配置】simhub 段：双地址、双凭据、超时、重试
│
├── app/
│   ├── Services/Simhub/                          # 【适配层】吸收模拟器的全部差异
│   │   ├── SimhubConfig.php                      # 配置读取（base_url / path / 凭据 / TTL）
│   │   ├── Http/                                 # 【HTTP 层】
│   │   │   ├── SimhubHttpClient.php              # 双鉴权、解包、错误映射、重试、日志
│   │   │   ├── TerminalTokenService.php          # T-01 token 换取与缓存
│   │   │   └── SimhubErrorMapper.php             # 模拟器码 → 主系统码
│   │   ├── Client/                               # 【接口客户端层】
│   │   │   ├── HospitalSimhubClient.php          # 医院侧 5 个接口（患者 4 + 医生 1）
│   │   │   └── TerminalSimhubClient.php          # 车载侧 3 个接口（T-01 / T-03 / T-14）
│   │   ├── Mapper/                               # 【映射层】报文 → 落库行
│   │   │   ├── PatientProfileMapper.php          # 患者档案
│   │   │   ├── EncounterMapper.php               # 就诊记录
│   │   │   ├── IdCardReadMapper.php              # 刷证读卡
│   │   │   └── StaffMapper.php                   # 医生 / 职工
│   │   └── Support/                              # 【工具层】无状态纯函数
│   │       ├── SimhubValue.php                   # 时间 / 日期 / 年龄 / 分页归一
│   │       └── ExternalGender.php                # 四种性别写法统一
│   │
│   ├── Models/                                   # 【数据实体层】hip_* 镜像表
│   │   ├── HipPatientProfile.php                 # 患者档案镜像
│   │   ├── HipEncounter.php                      # 就诊记录镜像
│   │   └── HipStaff.php                          # 医生 / 职工镜像
│   │
│   └── Enums/ResponseCode.php                    # 【通用组件】统一错误码
│
└── tests/Unit/Simhub/                            # 【测试】与主代码一一对应
    ├── SimhubTestCase.php                        # 测试基类（配置 / 缓存 / 桩数据）
    ├── SimhubHttpClientTest.php
    ├── TerminalTokenServiceTest.php
    ├── SimhubErrorMapperTest.php
    ├── HospitalSimhubClientTest.php
    ├── TerminalSimhubClientTest.php
    └── SimhubMapperTest.php
```

#### 3.2.2 组件写法与规范速查表

| 组件类型 | 存放路径 | 典型写法 | 核心职责与约束 |
| :--- | :--- | :--- | :--- |
| **配置读取** | `SimhubConfig.php` | 只读 `config()`，无状态 | 禁止在业务类里散落 `env()`；密钥不得写入日志 |
| **HTTP 客户端** | `Http/SimhubHttpClient.php` | `Http::withHeaders()->retry()` | 唯一出口；所有上游调用必须经过本类，禁止在 Client 里直接 `Http::` |
| **Token 服务** | `Http/TerminalTokenService.php` | `Cache::get/put` | 缓存键 `eccis:ext:simhub:token:{deviceCode}`；提前 300s 失效 |
| **错误映射** | `Http/SimhubErrorMapper.php` | `static` 纯函数 | 码表唯一来源，禁止各处 `match` 重复实现 |
| **接口客户端** | `Client/*` | 依赖注入 `SimhubHttpClient` | 只做"路径 + 入参归一 + 分页归一"，不含业务判断 |
| **映射器** | `Mapper/*` | 纯函数，无 IO | 只做字段转换，禁止写库、禁止 `save()` |
| **取值工具** | `Support/*` | `static`，无状态 | 时间/日期/性别/空值口径唯一来源 |

#### 3.2.3 分层调用依赖规则（强制单向依赖）

```text
[ Controller ]  →  [ Service ]  →  [ Simhub Client ]  →  [ SimhubHttpClient ]  →  上游模拟器
                                        ↓
                                   [ Mapper ]  →  [ Model ]  →  hip_* 表
```

- **Controller 层**：不得直接依赖 `App\Services\Simhub\*`，必须经业务 Service 中转
- **Service 层**：只调用 `Client` 与 `Mapper`，不得自行拼 URL 或处理 `Http::`
- **Client 层**：只依赖 `SimhubHttpClient` 与 `Support`，禁止依赖 `Model`
- **Mapper 层**：只依赖 `Support`，禁止依赖 `Client` 与 `Model`（返回数组，由 Service 落库）

---

### 3.3 接口测试用例明细

> 本章按 **患者 / 医生** 组织接口。**每个接口必须包含**：接口信息、请求参数、请求示例、返回字段、测试用例明细。
> **测试环境 Base URL**：`http://127.0.0.1:18790`（`SIMHUB_BASE_URL`，单测中指向 `http://simhub.test`）
> **全局请求头**：医院侧 `X-App-Id` / `X-App-Secret` / `X-Request-Id`；车载侧 `Authorization: Bearer <token>` / `X-Request-Id`

| # | 编号 | 归属 | 侧 | 方法 | 路径 |
|---|---|---|---|---|---|
| 1 | API-04 | 患者 | 医院 | GET | `/api/v1/patient/profile` |
| 2 | API-05 | 患者 | 医院 | GET | `/api/v1/encounter/list` |
| 3 | C01 | 患者 | 医院 | GET | `/api/v1/idcard/read` |
| 4 | N01 | 患者 | 医院 | GET | `/api/v1/prehospital/record/list` |
| 5 | T-01 | 前置 | 车载 | POST | `/internal/v1/terminal/token` |
| 6 | T-03 | 患者 | 车载 | POST | `/internal/v1/terminal/patients/match` |
| 7 | API-01 | 医生 | 医院 | GET | `/api/v1/staff/list` |
| 8 | T-14 | 医生 | 车载 | POST | `/internal/v1/terminal/verify`（实际 `/terminal/staff/verify`） |

---

#### 3.3.0 通用约定

##### (1) 预期返回码填写口径

本项目统一响应用 `code=0` 表示成功，失败用 §3.1 的分码字典：

| 场景 | 预期 code | 错误类型 | HTTP |
|---|---|---|---|
| 调用成功 | `0` | `SUCCESS` | 200 |
| 入参校验失败 | `10001` | `PARAM_ERROR` | 422 |
| 上游 404 | `30001` | `DATA_NOT_FOUND` | 404 |
| 上游 415 | `40001` | `BUSINESS_ERROR` | 400 |
| 上游 5xx / 超时 / 结构异常 / 401 | `50008` | `THIRD_PARTY_TIMEOUT` | 503 |

##### (2) 前端传参规范

> **强制规则**：枚举类字段必须传**数字 ID 或约定字符串枚举**，禁止传中文。

| 字段类型 | 传参示例 | 错误示例（禁止） |
| :--- | :--- | :--- |
| 下拉枚举字段（`status`） | `status: 1` | `status: "启用"` |
| Boolean 字段 | `true` | `"true"` |
| Integer 字段（ID、分页） | `page: 1`、`deptId: 1001` | `page: "1"` |
| String 字段（姓名、编码） | `name: "张三"` | — |
| 四选一标识 | 只传其中一个 | 四个全传或全不传 |

##### (3) 共享 HTTP 层用例（`TC-SIM-H-001` ~ `012`）

| 用例编号 | 测试场景 | 预期返回码 (code) | 预期错误类型 | 断言要点 |
| :--- | :--- | :--- | :--- | :--- |
| `TC-SIM-H-001` | 医院侧凭据与请求头（成功） | `0` | 无 | `X-App-Id`、`X-App-Secret`、`X-Request-Id` 均存在；`data` 已解包 |
| `TC-SIM-H-002` | 车载侧 Bearer 鉴权（成功） | `0` | 无 | `Authorization: Bearer <token>`（在 T-14 上执行） |
| `TC-SIM-H-003` | 患者档案不存在（404） | `0`（返回 `null`） | 无 | 404 视为业务正常结果，不告警 |
| `TC-SIM-H-004` | 不可空接口 404 | `30001` | `DATA_NOT_FOUND` / HTTP 404 | 消息透传上游原文（C01） |
| `TC-SIM-H-005` | 上游 `601` | `10001` | `PARAM_ERROR` / HTTP 422 | **仅请求 1 次，不重试**（API-04） |
| `TC-SIM-H-006` | 上游 `602` | `10001` | `PARAM_ERROR` / HTTP 422 | 取值非法场景（API-01） |
| `TC-SIM-H-007` | 上游 `415` | `40001` | `BUSINESS_ERROR` / HTTP 400 | 报文结构版本不支持（API-05） |
| `TC-SIM-H-008` | 上游 `500` | `50008` | `THIRD_PARTY_TIMEOUT` / HTTP 503 | **请求 3 次后失败**（在 `/staff/list` 上执行） |
| `TC-SIM-H-009` | 连接超时 | `50008` | `THIRD_PARTY_TIMEOUT` / HTTP 503 | `ConnectionException` |
| `TC-SIM-H-010` | 响应缺 `code` 字段 | `50008` | `THIRD_PARTY_TIMEOUT` / HTTP 503 | 结构异常 |
| `TC-SIM-H-011` | 车载未传 `deviceCode` | `10001` | `PARAM_ERROR` / HTTP 422 | `Http::assertNothingSent()`（在 T-14 上执行） |
| `TC-SIM-H-012` | 车载 `401` 换 token 重放 | `0` | 无 | 共 4 次请求，重放使用新 token（在 T-14 上执行） |

> 各接口表格中的"共享用例"列引用上表编号，避免在 8 个接口上重复同一失败路径。

##### (4) 落库映射与工具层用例（`TC-SIM-M-001` ~ `011`、`TC-SIM-E-001` ~ `003`）

| 用例编号 | 测试场景 | 断言要点 |
| :--- | :--- | :--- |
| `TC-SIM-M-001` | 性别四类写法统一 | `1/M/male/男 → MALE`，`2/F/FEMALE/女 → FEMALE`，非法值 `null` |
| `TC-SIM-M-002` | 时间/日期/年龄解析 | 标准时间、日期、`yyyyMMdd`、非法日期、`33岁`、`2岁5月` |
| `TC-SIM-M-003` | 患者档案 → `hip_patient_profile` | `gender_code/gender_name`、两个 jsonb、`raw_payload` |
| `TC-SIM-M-004` | 患者档案 → `pat_patient` 预填 | `FORMAL`/`HIS`/`WEIYUAN_HIP`、`id_card_last4`、联系人 |
| `TC-SIM-M-005` | 缺失字段不使用假值 | 性别 `UNKNOWN`，年龄/生日/后四位 `null` |
| `TC-SIM-M-006` | 就诊 → `hip_encounter` | 主诊断提取、诊断名 `、` 连接、编码 `,` 连接 |
| `TC-SIM-M-007` | 无诊断列表回退扁平字段 | `diagnosisName` 生效，`diagnosis_list=null` |
| `TC-SIM-M-008` | 医生 → `hip_staff` | 性别中文、生日日期、三组 JSON |
| `TC-SIM-M-009` | `staffId` bigint 兼容 | `S0001→0`、`123→123`、`' 045 '→45` |
| `TC-SIM-M-010` | 读卡预填 | `19930907→1993-09-07`、`长期` 原样、空照片 `null` |
| `TC-SIM-M-011` | 读卡 → `pat_ocr_record` | `ocr_type`、`image_url`、`confidence`、`ocr_result.raw` |
| `TC-SIM-E-001` | 全码表映射 | 401/404/601/602/415/500/999 七组 |
| `TC-SIM-E-002` | 消息为空 + 有接口号 | 补全为 `API-05 第三方接口超时` |
| `TC-SIM-E-003` | 消息为空 + 无接口号 | 使用枚举文案 |

##### (5) 测试数据隔离

| 项 | 要求 |
|---|---|
| 数据库 | 本层**不连接**数据库，仅断言映射数组，无需 `RefreshDatabase` |
| 上游 | `Http::fake()` / `Http::sequence()`，**禁止真实网络请求** |
| 缓存 | `array` 驱动，`setUp()` 中 `Cache::flush()`，用例间无 token 残留 |
| 时间 | 断言中使用固定时间字符串，不依赖 `now()` |
| 断言顺序 | 用例相互独立，禁止依赖执行顺序 |

---

#### 3.3.1 API-04 患者档案

**1. 接口信息**

| 项 | 内容 |
|---|---|
| **接口位置** | `患者管理 -> 登记建档 -> 患者档案查询` |
| **接口路径** | `GET /api/v1/patient/profile` |
| **接口概述** | 按患者标识四选一查询上游患者主索引，返回姓名、性别、证件、联系方式、健康卡等 |
| **数据流转** | 上游档案 → `hip_patient_profile` 镜像；首次建档时作为 `pat_patient` 预填值 |
| **权限** | 系统内部调用（`X-App-Id` / `X-App-Secret`），不暴露给前端 |

**2. 请求参数 (Query Params)**

| 字段名称 | 字段类型 | 必填 | 备注 / 取值 | 前端传参示例 |
| :--- | :--- | :--- | :--- | :--- |
| `patientId` | String | 四选一 | 平台患者 ID | `patientId=P000001` |
| `medicalRecordNo` | String | 四选一 | 病历号 | `medicalRecordNo=ZY000001` |
| `idCardNo` | String | 四选一 | 身份证号 | `idCardNo=517733199309070510` |
| `residentCardNo` | String | 四选一 | 居民健康卡号 | `residentCardNo=C001` |

> 四个字段至少传一个；全部不传或全为空白 → 主系统侧直接拦截为 `PARAM_ERROR`，不发出请求。

**3. 请求示例**

```
GET /api/v1/patient/profile?patientId=P000001
X-App-Id: sim-hospital-app
X-App-Secret: ******
X-Request-Id: <uuid>
```

**4. 返回字段 (Response Body - JSON)**

| 字段名称 | 字段类型 | 备注 |
| :--- | :--- | :--- |
| `code` / `message` / `data` | - | 模拟器包络，`code=0` 时取 `data` |
| `data.orgId` / `data.org` | Integer / String | 机构 ID / 名称 |
| `data.patientId` / `data.medicalRecordNo` | String | 平台患者 ID / 病历号 |
| `data.name` / `data.namePinyin` | String | 姓名 / 拼音 |
| `data.genderCode` | String | `1` 男 / `2` 女 → 同时落 `gender_code` 与 `gender_name` |
| `data.birthDate` / `data.age` | String | 生日截断为 `Y-m-d`；年龄保留原文（如 `33岁`） |
| `data.idCardNo` / `data.telecom` | String | 证件号 / 电话 |
| `data.livingStatus` / `data.dataVersion` | Integer | 在册状态 / 数据版本 |
| `data.residentContactInfos` | Array | 联系人，预填时取第一条 |
| `data.residentCardInfos` | Array | 健康卡信息 → `resident_medical_card_infos` |

**5. 测试用例明细**

| 用例编号 | 测试场景 | 预期返回码 (code) | 预期错误类型（明确指出） | 前置条件 / 输入数据 |
| :--- | :--- | :--- | :--- | :--- |
| **TC-SIM-HP-001** | **按 `patientId` 查询（成功）** | `0` | 无 | `patientId=P000001`；断言 `data.patientId` |
| **TC-SIM-HP-002** | **按 `medicalRecordNo` 查询（成功）** | `0` | 无 | `medicalRecordNo=V001` |
| **TC-SIM-HP-003** | **按 `idCardNo` 查询（成功）** | `0` | 无 | `idCardNo=V001` |
| **TC-SIM-HP-004** | **按 `residentCardNo` 查询（成功）** | `0` | 无 | `residentCardNo=V001` |
| **TC-SIM-HP-005** | **四个标识均未传（失败）** | `10001` | **错误类型：`PARAM_ERROR`**（四选一必填） | 空数组 `[]`；断言不发送 HTTP 请求 |
| **TC-SIM-HP-006** | **标识传空字符串（失败）** | `10001` | **错误类型：`PARAM_ERROR`** | `patientId=''` |
| **TC-SIM-HP-007** | **标识传纯空白（失败）** | `10001` | **错误类型：`PARAM_ERROR`** | `idCardNo='  '` |
| **TC-SIM-HP-008** | **上游无此患者（业务正常）** | `0`（返回 `null`） | 无（不告警） | 共享用例 `TC-SIM-H-003`；页面走"未找到"分支 |
| **TC-SIM-HP-009** | **上游 `601` 参数错误（失败）** | `10001` | **错误类型：`PARAM_ERROR`** | 共享用例 `TC-SIM-H-005`；断言仅请求 1 次 |
| **TC-SIM-HP-010** | **上游 `500`（失败）** | `50008` | **错误类型：`THIRD_PARTY_TIMEOUT`** | 共享用例 `TC-SIM-H-008`；断言重试 3 次 |
| **TC-SIM-HP-011** | **响应结构异常（失败）** | `50008` | **错误类型：`THIRD_PARTY_TIMEOUT`** | 共享用例 `TC-SIM-H-010` |
| **TC-SIM-HP-012** | **带医院侧凭据请求（成功）** | `0` | 无 | 共享用例 `TC-SIM-H-001` |
| **TC-SIM-HP-013** | **档案映射到 `hip_patient_profile`** | - | 无 | `TC-SIM-M-003`；断言 `gender_name=男`、`birth_date=1993-09-07`、两个 jsonb、`raw_payload` |
| **TC-SIM-HP-014** | **档案映射到 `pat_patient` 预填** | - | 无 | `TC-SIM-M-004`；断言 `FORMAL` / `HIS` / `WEIYUAN_HIP` / `id_card_last4` |
| **TC-SIM-HP-015** | **缺字段不使用假值** | - | 无 | `TC-SIM-M-005`；性别 `UNKNOWN`，年龄 / 生日 / 证件后四位 `null` |

---

#### 3.3.2 API-05 就诊记录

**1. 接口信息**

| 项 | 内容 |
|---|---|
| **接口位置** | `患者管理 -> 患者 360 -> 就诊记录` |
| **接口路径** | `GET /api/v1/encounter/list` |
| **接口概述** | 分页查询患者就诊记录，含科室、医生、床位、诊断列表 |
| **数据流转** | 上游就诊 → `hip_encounter` 镜像（幂等键 `healthcare_record_no`） |
| **权限** | 系统内部调用（医院侧凭据） |

**2. 请求参数 (Query Params)**

| 字段名称 | 字段类型 | 必填 | 备注 / 取值 | 前端传参示例 |
| :--- | :--- | :--- | :--- | :--- |
| `patientId` | String | 否 | 患者 ID（上游 Long，落库按字符串） | `patientId=100001` |
| `healthcareRecordNo` | String | 否 | 就诊号 | `healthcareRecordNo=ZY000001` |
| `medicalRecordNo` | String | 否 | 病历号 | `medicalRecordNo=ZY000001` |
| `deptId` | Integer | 否 | 科室 ID | `deptId=1001` |
| `startTime` / `endTime` | String | 否 | 时间范围 `Y-m-d H:i:s` | `startTime=2026-11-01 00:00:00` |
| `page` | Integer | 否 | 默认 1 | `page=2` |
| `pageSize` | Integer | 否 | 默认 20，**上限 200** | `pageSize=200` |

**3. 请求示例**

```
GET /api/v1/encounter/list?patientId=100001&page=1&pageSize=200
X-App-Id: sim-hospital-app
X-App-Secret: ******
X-Request-Id: <uuid>
```

**4. 返回字段 (Response Body - JSON)**

| 字段名称 | 字段类型 | 备注 |
| :--- | :--- | :--- |
| `data.list` / `data.total` | Array / Integer | 列表 / 总数（越界翻页时 list 空但 total 真实） |
| `data.page` / `data.pageSize` | Integer | 归一为 `pageNum` / `pageSize` |
| `list[].healthcareRecordNo` | String | 就诊号，幂等键 |
| `list[].patientId` | Long | 患者 ID，落库转字符串 |
| `list[].genderCode` / `gender` | String | 性别，兼容数字码与中文 |
| `list[].diagnosisList` | Array | 诊断列表，含 `isMainDiagnosis` |
| `list[].deptId` / `deptName` | Integer / String | 科室 |
| `list[].doctorId` / `doctorName` | Integer / String | 医生 |

**5. 测试用例明细**

| 用例编号 | 测试场景 | 预期返回码 (code) | 预期错误类型（明确指出） | 前置条件 / 输入数据 |
| :--- | :--- | :--- | :--- | :--- |
| **TC-SIM-HE-001** | **分页查询成功** | `0` | 无 | `patientId=100001`；断言 `pageNum=1`、`pageSize=200`、`total=52` |
| **TC-SIM-HE-002** | **`pageSize` 超限自动收敛** | `0` | 无 | 传 `pageSize=500` → 实际请求 `pageSize=200` |
| **TC-SIM-HE-003** | **机构参数与未知参数被丢弃** | `0` | 无 | 传 `orgId=1`、`unknown=x`；断言查询串不含二者 |
| **TC-SIM-HE-004** | **越界翻页 total 保留真实值** | `0` | 无 | `page=3`、list 为空、`total=52`（同步任务据此判断拉完） |
| **TC-SIM-HE-005** | **上游 `601` 参数错误（失败）** | `10001` | **错误类型：`PARAM_ERROR`** | 共享用例 `TC-SIM-H-005` |
| **TC-SIM-HE-006** | **上游 `602` 取值非法（失败）** | `10001` | **错误类型：`PARAM_ERROR`** | 共享用例 `TC-SIM-H-006` |
| **TC-SIM-HE-007** | **上游 `415` 结构版本不支持（失败）** | `40001` | **错误类型：`BUSINESS_ERROR`** | `TC-SIM-H-007`；断言 HTTP 400 |
| **TC-SIM-HE-008** | **上游 `500`（失败）** | `50008` | **错误类型：`THIRD_PARTY_TIMEOUT`** | 共享用例 `TC-SIM-H-008` |
| **TC-SIM-HE-009** | **连接超时（失败）** | `50008` | **错误类型：`THIRD_PARTY_TIMEOUT`** | 共享用例 `TC-SIM-H-009` |
| **TC-SIM-HE-010** | **主诊断提取正确** | - | 无 | `TC-SIM-M-006`；`isMainDiagnosis=1` → `main_diagnosis_name` |
| **TC-SIM-HE-011** | **无诊断列表回退扁平字段** | - | 无 | `TC-SIM-M-007`；`diagnosisName` 生效，`diagnosis_list=null` |

---

#### 3.3.3 C01 刷证读卡

**1. 接口信息**

| 项 | 内容 |
|---|---|
| **接口位置** | `患者管理 -> 登记建档 -> 刷身份证` |
| **接口路径** | `GET /api/v1/idcard/read` |
| **接口概述** | 按身份证号读卡，返回姓名、性别、民族、生日、住址、签发机关、有效期、照片 |
| **数据流转** | 仅做表单预填；调用方可落 `pat_ocr_record`（`ocr_type=ID_CARD`） |
| **权限** | 系统内部调用（医院侧凭据） |

**2. 请求参数 (Query Params)**

| 字段名称 | 字段类型 | 必填 | 备注 / 取值 | 前端传参示例 |
| :--- | :--- | :--- | :--- | :--- |
| `idCardNo` | String | 是 | 身份证号，去空白后非空 | `idCardNo=517733199309070510` |

**3. 请求示例**

```
GET /api/v1/idcard/read?idCardNo=517733199309070510
X-App-Id: sim-hospital-app
X-App-Secret: ******
X-Request-Id: <uuid>
```

**4. 返回字段 (Response Body - JSON)**

| 字段名称 | 字段类型 | 备注 |
| :--- | :--- | :--- |
| `data.name` / `data.nation` | String | 姓名 / 民族 |
| `data.gender` | String | 中文 `男` / `女`，统一转 `MALE` / `FEMALE` |
| `data.birthDate` | String | **紧凑格式 `yyyyMMdd`** → `1993-09-07` |
| `data.validFrom` | String | 紧凑格式 → `2018-09-07` |
| `data.validTo` | String | 紧凑格式；可能为 `长期`，**不参与日期解析** |
| `data.address` / `data.issueAuthority` | String | 住址 / 签发机关 |
| `data.photo` | String | 证件照地址，空值转 `null` |

**5. 测试用例明细**

| 用例编号 | 测试场景 | 预期返回码 (code) | 预期错误类型（明确指出） | 前置条件 / 输入数据 |
| :--- | :--- | :--- | :--- | :--- |
| **TC-SIM-HI-001** | **读卡成功** | `0` | 无 | `idCardNo=517733199309070510`；断言返回原始卡信息 |
| **TC-SIM-HI-002** | **身份证号为空（失败）** | `10001` | **错误类型：`PARAM_ERROR`** | `idCardNo='  '`；断言不发送请求 |
| **TC-SIM-HI-003** | **证件号不存在（失败）** | `30001` | **错误类型：`DATA_NOT_FOUND`** | 共享用例 `TC-SIM-H-004`；断言 HTTP 404 |
| **TC-SIM-HI-004** | **上游 `601`（失败）** | `10001` | **错误类型：`PARAM_ERROR`** | 共享用例 `TC-SIM-H-005` |
| **TC-SIM-HI-005** | **上游 `500`（失败）** | `50008` | **错误类型：`THIRD_PARTY_TIMEOUT`** | 共享用例 `TC-SIM-H-008` |
| **TC-SIM-HI-006** | **响应结构异常（失败）** | `50008` | **错误类型：`THIRD_PARTY_TIMEOUT`** | 共享用例 `TC-SIM-H-010` |
| **TC-SIM-HI-007** | **紧凑日期与长期证件解析** | - | 无 | `TC-SIM-M-010`；`19930907→1993-09-07`、`长期` 原样、空照片 `null` |
| **TC-SIM-HI-008** | **生成 `pat_ocr_record` 行** | - | 无 | `TC-SIM-M-011`；断言 `ocr_type`、`image_url`、`confidence`、`operator_id` |

---

#### 3.3.4 N01 院前病历

**1. 接口信息**

| 项 | 内容 |
|---|---|
| **接口位置** | `患者管理 -> 患者 360 -> 院前病历（只读）` |
| **接口路径** | `GET /api/v1/prehospital/record/list` |
| **接口概述** | 分页查询院前病历（可选能力），仅展示不落库 |
| **数据流转** | 上游 → 前端展示，**不落库** |
| **权限** | 系统内部调用（医院侧凭据） |

**2. 请求参数 (Query Params)**

| 字段名称 | 字段类型 | 必填 | 备注 / 取值 | 前端传参示例 |
| :--- | :--- | :--- | :--- | :--- |
| `patientId` | String | 否 | 患者 ID | `patientId=P000001` |
| `eventNo` | String | 否 | 急救事件号 | `eventNo=EV20261106001` |
| `ambulanceCode` | String | 否 | 救护车编码 | `ambulanceCode=AMB001` |
| `startTime` / `endTime` | String | 否 | 时间范围 | `startTime=2026-11-06 00:00:00` |
| `page` / `pageSize` | Integer | 否 | 默认 1 / 20，上限 200 | `pageSize=20` |

**3. 请求示例**

```
GET /api/v1/prehospital/record/list?eventNo=EV20261106001&page=1&pageSize=20
X-App-Id: sim-hospital-app
X-App-Secret: ******
X-Request-Id: <uuid>
```

**4. 返回字段 (Response Body - JSON)**

| 字段名称 | 字段类型 | 备注 |
| :--- | :--- | :--- |
| `data.total` / `data.list` | Integer / Array | 归一为 `pageNum/pageSize/total/list` |
| `list[].eventNo` | String | 事件号，筛选回显 |

**5. 测试用例明细**

| 用例编号 | 测试场景 | 预期返回码 (code) | 预期错误类型（明确指出） | 前置条件 / 输入数据 |
| :--- | :--- | :--- | :--- | :--- |
| **TC-SIM-HN-001** | **按事件号查询成功** | `0` | 无 | `eventNo=EV20261106001`；断言 `total=0`、`list=[]` |
| **TC-SIM-HN-002** | **默认分页生效** | `0` | 无 | 不传分页 → `page=1`、`pageSize=20` |
| **TC-SIM-HN-003** | **上游 `601`（失败）** | `10001` | **错误类型：`PARAM_ERROR`** | 共享用例 `TC-SIM-H-005` |
| **TC-SIM-HN-004** | **上游 `500`（失败）** | `50008` | **错误类型：`THIRD_PARTY_TIMEOUT`** | 共享用例 `TC-SIM-H-008` |
| **TC-SIM-HN-005** | **连接超时（失败）** | `50008` | **错误类型：`THIRD_PARTY_TIMEOUT`** | 共享用例 `TC-SIM-H-009` |

---

#### 3.3.5 T-01 车载换 token（前置）

**1. 接口信息**

| 项 | 内容 |
|---|---|
| **接口位置** | `车载终端 -> 接入鉴权 -> 换取 token` |
| **接口路径** | `POST /internal/v1/terminal/token` |
| **接口概述** | 车载设备用一机一密换取 Bearer token，T-03 / T-14 依赖此 token |
| **数据流转** | token 写入缓存 `eccis:ext:simhub:token:{deviceCode}`，不落库 |
| **权限** | 一机一密（`deviceCode` + `secret`） |

**2. 请求参数 (Request Body - JSON)**

| 字段名称 | 字段类型 | 必填 | 备注 / 取值 | 前端传参示例 |
| :--- | :--- | :--- | :--- | :--- |
| `deviceCode` | String | 是 | 车载设备编码，去空白后非空 | `"deviceCode": "DEV001"` |
| `secret` | String | 是 | 一机一密；未配置时按 `sim-` + `md5("simhub-terminal|"+deviceCode)[:16]` 派生 | `"secret": "sim-xxxx"` |

**3. 请求示例**

```json
POST /internal/v1/terminal/token
Content-Type: application/json
X-Request-Id: <uuid>

{
    "deviceCode": "DEV001",
    "secret": "sim-5d41402abc4b2a76"
}
```

**4. 返回字段 (Response Body - JSON)**

| 字段名称 | 字段类型 | 备注 |
| :--- | :--- | :--- |
| `data.token` | String | 兼容 `accessToken` / `access_token` |
| `data.expiresIn` | Integer | 兼容 `expires_in`，缺省取 `SIMHUB_TOKEN_TTL`（7200） |
| `data.raw` | Object | 原始 `data`，用于排障 |

> **缓存策略**：TTL = `expiresIn - 300s`，下限 60s，避免临界期 401。

**5. 测试用例明细**

| 用例编号 | 测试场景 | 预期返回码 (code) | 预期错误类型（明确指出） | 前置条件 / 输入数据 |
| :--- | :--- | :--- | :--- | :--- |
| **TC-SIM-K-001** | **换取成功并写入缓存** | `0` | 无 | 连续两次 `token()` → 同一值；断言仅 1 次 HTTP、缓存键存在 |
| **TC-SIM-K-002** | **`refresh()` 强制重换** | `0` | 无 | 第二次返回新 token；断言 2 次 HTTP、缓存被覆盖 |
| **TC-SIM-K-003** | **`accessToken` 别名兼容** | `0` | 无 | 上游返回 `accessToken` + `expires_in=3600` |
| **TC-SIM-K-004** | **`expiresIn` 小于安全窗** | `0` | 无 | `expiresIn=120` → 按 60s 下限缓存 |
| **TC-SIM-K-005** | **一机一密派生正确** | `0` | 无 | `secret = sim-{md5 前 16 位}`；断言请求体一致 |
| **TC-SIM-K-006** | **设备编码为空（失败）** | `10001` | **错误类型：`PARAM_ERROR`** | `deviceCode='  '`；断言不发送请求 |
| **TC-SIM-K-007** | **上游 `601`（失败）** | `10001` | **错误类型：`PARAM_ERROR`** | 上游返回 `601`；断言 HTTP 422 |
| **TC-SIM-K-008** | **返回缺 token 字段（失败）** | `50008` | **错误类型：`THIRD_PARTY_TIMEOUT`** | `data={}`；断言 HTTP 503 |

---

#### 3.3.6 T-03 患者查重

**1. 接口信息**

| 项 | 内容 |
|---|---|
| **接口位置** | `车载终端 -> 现场建档 -> 患者查重` |
| **接口路径** | `POST /internal/v1/terminal/patients/match` |
| **接口概述** | 有证件号按证件号精确匹配，否则姓名 + 电话模糊匹配，返回候选患者 |
| **数据流转** | 不落库，仅提示登记人员选择 |
| **权限** | 车载 Bearer token（见 T-01） |

**2. 请求参数 (Request Body - JSON)**

| 字段名称 | 字段类型 | 必填 | 备注 / 取值 | 前端传参示例 |
| :--- | :--- | :--- | :--- | :--- |
| `idCardNo` | String | 二选一 | 优先精确匹配 | `"idCardNo": "517733199309070510"` |
| `name` | String | 二选一 | 证件号缺失时的姓名匹配 | `"name": "张三"` |
| `birthDate` | String | 否 | `yyyy-MM-dd` | `"birthDate": "1993-09-07"` |
| `phone` | String | 否 | 联系电话，空值丢弃 | `"phone": "13800001111"` |

**3. 请求示例**

```json
POST /internal/v1/terminal/patients/match
Authorization: Bearer <TOKEN>
Content-Type: application/json

{
    "idCardNo": "517733199309070510",
    "name": "张三",
    "birthDate": "1993-09-07"
}
```

**4. 返回字段 (Response Body - JSON)**

| 字段名称 | 字段类型 | 备注 |
| :--- | :--- | :--- |
| `data.matchType` | String | 匹配类型（如 `EXACT`） |
| `data.candidates` | Array | 候选患者列表 |

**5. 测试用例明细**

| 用例编号 | 测试场景 | 预期返回码 (code) | 预期错误类型（明确指出） | 前置条件 / 输入数据 |
| :--- | :--- | :--- | :--- | :--- |
| **TC-SIM-TM-001** | **按证件号查重成功** | `0` | 无 | 断言 `matchType=EXACT` |
| **TC-SIM-TM-002** | **空值与机构参数被丢弃** | `0` | 无 | `phone=''`、`orgId=1` 不出现在请求体 |
| **TC-SIM-TM-003** | **既无证件号也无姓名（失败）** | `10001` | **错误类型：`PARAM_ERROR`** | 仅传 `phone` → 断言不发送请求 |
| **TC-SIM-TM-004** | **未传 `deviceCode`（失败）** | `10001` | **错误类型：`PARAM_ERROR`** | 共享用例 `TC-SIM-H-011`（同构校验） |
| **TC-SIM-TM-005** | **token 失效自动恢复（成功）** | `0` | 无 | 共享用例 `TC-SIM-H-012`（同构校验） |
| **TC-SIM-TM-006** | **上游 `500`（失败）** | `50008` | **错误类型：`THIRD_PARTY_TIMEOUT`** | 共享用例 `TC-SIM-H-008` |

---

#### 3.3.7 API-01 职工目录（医生）

**1. 接口信息**

| 项 | 内容 |
|---|---|
| **接口位置** | `系统管理 -> 基础主数据 -> 职工目录（医生）` |
| **接口路径** | `GET /api/v1/staff/list` |
| **接口概述** | 分页查询医院职工目录，用于会诊专家下拉、医生检索与人员核验 |
| **数据流转** | 上游职工 → `hip_staff` 镜像（15 分钟全量） |
| **权限** | 系统内部调用（医院侧凭据） |

**2. 请求参数 (Query Params)**

| 字段名称 | 字段类型 | 必填 | 备注 / 取值 | 前端传参示例 |
| :--- | :--- | :--- | :--- | :--- |
| `deptId` | Integer | 否 | 科室 ID | `deptId=1001` |
| `status` | Integer | 否 | **下拉枚举**：`0` 停用 / `1` 启用 | `status=1`（传数字，不传 `"启用"`） |
| `keyword` | String | 否 | 姓名 / 工号 / 拼音模糊匹配 | `keyword=D0001` |
| `page` / `pageSize` | Integer | 否 | 默认 1 / 20，上限 200 | `pageSize=20` |

**3. 请求示例**

```
GET /api/v1/staff/list?status=0&page=1&pageSize=20
X-App-Id: sim-hospital-app
X-App-Secret: ******
X-Request-Id: <uuid>
```

**4. 返回字段 (Response Body - JSON)**

| 字段名称 | 字段类型 | 备注 |
| :--- | :--- | :--- |
| `data.total` / `data.list` | Integer / Array | 分页 |
| `list[].staffId` | String | **可能是 `S0001` 字符串**，落库见 `TC-SIM-HS-008` |
| `list[].jobNumber` / `accountNo` | String | 工号 / 账号，`job_number` 为业务主键 |
| `list[].name` / `pinyin` | String | 姓名 / 拼音 |
| `list[].genderCode` | String | `1` 男 / `2` 女 → `gender_name` |
| `list[].birthDay` | String | 截断为 `Y-m-d` |
| `list[].personnelDepts` / `businessDepts` / `qualifications` | Array | 科室 / 资质 JSON |

**5. 测试用例明细**

| 用例编号 | 测试场景 | 预期返回码 (code) | 预期错误类型（明确指出） | 前置条件 / 输入数据 |
| :--- | :--- | :--- | :--- | :--- |
| **TC-SIM-HS-001** | **`status=0` + 默认分页（成功）** | `0` | 无 | `status=0`；断言 `0` 未被空值丢弃，`page=1&pageSize=20` |
| **TC-SIM-HS-002** | **`status` 传非法值（失败）** | `10001` | **错误类型：`PARAM_ERROR`**（仅 0/1） | `status=2`；断言不发送请求 |
| **TC-SIM-HS-003** | **上游 `500` 重试 3 次（失败）** | `50008` | **错误类型：`THIRD_PARTY_TIMEOUT`** | `TC-SIM-H-008`；断言 `Http::assertSentCount(3)` |
| **TC-SIM-HS-004** | **上游 `601` 不重试（失败）** | `10001` | **错误类型：`PARAM_ERROR`** | `TC-SIM-H-005`；断言仅 1 次请求 |
| **TC-SIM-HS-005** | **连接超时（失败）** | `50008` | **错误类型：`THIRD_PARTY_TIMEOUT`** | `TC-SIM-H-009` |
| **TC-SIM-HS-006** | **响应结构异常（失败）** | `50008` | **错误类型：`THIRD_PARTY_TIMEOUT`** | `TC-SIM-H-010` |
| **TC-SIM-HS-007** | **上游 `602` 取值非法（失败）** | `10001` | **错误类型：`PARAM_ERROR`** | `TC-SIM-H-006`；断言 HTTP 422 |
| **TC-SIM-HS-008** | **医生映射到 `hip_staff`** | - | 无 | `TC-SIM-M-008`；断言性别中文、生日日期、三组 JSON |
| **TC-SIM-HS-009** | **`staffId` bigint 兼容** | - | 无 | `TC-SIM-M-009`；`S0001→0`、`123→123`、`' 045 '→45` |

---

#### 3.3.8 T-14 人员核验（医生）

**1. 接口信息**

| 项 | 内容 |
|---|---|
| **接口位置** | `车载终端 -> 现场建档 -> 随车人员核验` |
| **接口路径** | `POST /internal/v1/terminal/staff/verify` |
| **接口概述** | 判断工号是否存在于职工目录，**仅提示不阻断**，不作为登录鉴权 |
| **数据流转** | 不落库 |
| **权限** | 车载 Bearer token（见 T-01） |

**2. 请求参数 (Request Body - JSON)**

| 字段名称 | 字段类型 | 必填 | 备注 / 取值 | 前端传参示例 |
| :--- | :--- | :--- | :--- | :--- |
| `jobNumber` | String | 是 | 职工工号，去空白后非空 | `"jobNumber": "D0001"` |

**3. 请求示例**

```json
POST /internal/v1/terminal/staff/verify
Authorization: Bearer <TOKEN>
Content-Type: application/json

{
    "jobNumber": "D0001"
}
```

**4. 返回字段 (Response Body - JSON)**

| 字段名称 | 字段类型 | 备注 |
| :--- | :--- | :--- |
| `data.exists` | Boolean | 工号是否存在 |

**5. 测试用例明细**

| 用例编号 | 测试场景 | 预期返回码 (code) | 预期错误类型（明确指出） | 前置条件 / 输入数据 |
| :--- | :--- | :--- | :--- | :--- |
| **TC-SIM-TV-001** | **工号核验成功** | `0` | 无 | `jobNumber=D0001` → `exists=true`；断言请求体仅含工号 |
| **TC-SIM-TV-002** | **工号为空（失败）** | `10001` | **错误类型：`PARAM_ERROR`** | `jobNumber='  '`；不发送请求 |
| **TC-SIM-TV-003** | **未传 `deviceCode`（失败）** | `10001` | **错误类型：`PARAM_ERROR`** | `TC-SIM-H-011`；断言不发送请求 |
| **TC-SIM-TV-004** | **Bearer 鉴权头正确** | `0` | 无 | `TC-SIM-H-002`；断言 `Authorization: Bearer <token>` |
| **TC-SIM-TV-005** | **token 失效自动恢复（成功）** | `0` | 无 | `TC-SIM-H-012`；401 → 换 token → 重放成功 |
| **TC-SIM-TV-006** | **上游 `500`（失败）** | `50008` | **错误类型：`THIRD_PARTY_TIMEOUT`** | 共享用例 `TC-SIM-H-008` |
| **TC-SIM-TV-007** | **响应结构异常（失败）** | `50008` | **错误类型：`THIRD_PARTY_TIMEOUT`** | 共享用例 `TC-SIM-H-010` |

---

### 3.4 测试代码分层映射与执行规范

为保证单元测试与业务代码同步维护，`tests/Unit/Simhub` 的类结构必须与 `app/Services/Simhub` 保持**一一对应**。

#### 3.4.1 测试目录结构（强制规范）

```text
tests/Unit/Simhub
├── SimhubTestCase.php                  # 基类：配置覆盖 + 缓存清理 + 桩报文（不直接含用例）
├── SimhubHttpClientTest.php            # 对应 Http/SimhubHttpClient.php      → TC-SIM-H-001 ~ 012
├── TerminalTokenServiceTest.php        # 对应 Http/TerminalTokenService.php  → TC-SIM-K-001 ~ 008
├── SimhubErrorMapperTest.php           # 对应 Http/SimhubErrorMapper.php     → TC-SIM-E-001 ~ 003
├── HospitalSimhubClientTest.php        # 对应 Client/HospitalSimhubClient.php → TC-SIM-HP/HE/HI/HN/HS
├── TerminalSimhubClientTest.php        # 对应 Client/TerminalSimhubClient.php → TC-SIM-TM/TV
└── SimhubMapperTest.php                # 对应 Mapper/* + Support/*           → TC-SIM-M-001 ~ 011
```

#### 3.4.2 各层测试重点

| 测试层级 | 测试类位置 | 核心手段 | 测试重点 |
| :--- | :--- | :--- | :--- |
| **HTTP 层** | `tests/Unit/Simhub/SimhubHttpClientTest.php` | `Http::fake()` + `assertSent/assertSentCount` | 鉴权头、信封解包、错误映射、重试次数、401 重放 |
| **Token 层** | `tests/Unit/Simhub/TerminalTokenServiceTest.php` | `Http::sequence()` + `Cache::get` | 缓存命中、强制刷新、TTL 下限、别名兼容 |
| **Client 层** | `tests/Unit/Simhub/Hospital*` / `Terminal*` | `Http::fake()` + 查询串断言 | 路径、必填校验、枚举校验、分页归一、参数剔除 |
| **Mapper / 工具层** | `tests/Unit/Simhub/SimhubMapperTest.php` | 纯 PHPUnit，无容器 | 字段转换、空值口径、主诊断提取、bigint 兼容 |

#### 3.4.3 测试代码样例（对应 TC-SIM-K-001）

```php
<?php

namespace Tests\Unit\Simhub;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * 车载 token 生命周期
 * 用例编号对应：TC-SIM-K-001 ~ TC-SIM-K-008
 */
class TerminalTokenServiceTest extends SimhubTestCase
{
    public function test_token_is_issued_once_and_cached(): void
    {
        Http::fake([
            self::TERMINAL_URL.'/terminal/token' => Http::sequence()
                ->push($this->tokenEnvelope('token-1'))
                ->push($this->tokenEnvelope('token-2')),
        ]);

        $service = $this->tokenService();

        // TC-SIM-K-001：首次换取写入缓存，第二次直接命中缓存
        $this->assertSame('token-1', $service->token('DEV001'));
        $this->assertSame('token-1', $service->token('DEV001'));
        $this->assertSame('token-1', Cache::get('eccis:ext:simhub:token:DEV001'));
        Http::assertSentCount(1);
    }
}
```

#### 3.4.4 执行约定

| 规则 | 说明 |
|------|------|
| **数据隔离** | 本层不连数据库；上游一律 `Http::fake()`；缓存用 array 驱动并在 `setUp()` 清空 |
| **用例覆盖** | 测试方法注释必须标注对应用例编号（如 `TC-SIM-K-001`），与本文档一一对应 |
| **持续集成** | `php artisan test tests/Unit/Simhub` 必须全绿，失败率归零方可合并 |
| **新增接口** | 新增 Client 方法后，必须参照 §3.3 补充接口信息、请求/返回字段表及用例（成功 + 参数 + 业务 + 上游异常） |
| **变更接口** | 若上游字段或路径变更，须同步更新字段表与受影响用例的预期结果 |

---

## 4. 覆盖率门禁

| 端 | 指标 | 门禁值 | 说明 |
|----|------|--------|------|
| **后端 Laravel** | 行覆盖率 | ≥ **80%** | 全局门禁 |
| 本对接层（`app/Services/Simhub`） | 行覆盖率 | ≥ **85%** | 边界层加严，避免上游差异漏判 |
| 错误映射（`SimhubErrorMapper`） | 行覆盖率 | **100%**（强制） | 码表分支必须全命中 |
| 取值归一（`SimhubValue` / `ExternalGender`） | 行覆盖率 | **100%**（强制） | 时间/日期/性别口径唯一来源 |

**触发机制**：
- 覆盖率不达标 → CI 红灯 → **禁止合并**
- 覆盖率是**下限**，不是目标；核心分支必须覆盖，不能靠堆无关用例凑数

> **覆盖率统计工具**：PHPUnit Coverage + Cobertura XML（`php artisan test --coverage`）。

---

## 5. 回归用例纪律

| 规则 | 说明 |
|------|------|
| **修 bug 必须补回归用例** | 每个联调缺陷或评审缺陷，修复代码同时补一条回归用例 |
| **回归用例命名** | `test_reg_simhub_{接口}_{场景}`，用例编号 `TC-SIM-REG-{编号}` |
| **回归用例进 CI** | 随 PR 提交，通过 CI 后才算 bug 关闭 |
| **不得删除成功路径用例** | 修复 bug 时禁止删掉原有正常用例 |

**本层已登记回归用例**

| 回归编号 | 原缺陷 | 回归用例 | 验证点 |
|---|---|---|---|
| **TC-SIM-REG-001** | Laravel `retry()` 默认重试所有非 2xx，导致 `601` 被重试 3 次 | `test_code_601_maps_to_param_error_without_retry` | `Http::assertSentCount(1)` |
| **TC-SIM-REG-002** | `401` 被默认重试消费，未走换 token 分支 | `test_terminal_401_refreshes_token_once_and_retries` | 共 4 次请求，第二次 `Bearer token-new` |

---

## 6. 评审要求

| 检查项 | 要求 |
|---|---|
| 用例完整性 | 每个接口至少覆盖：成功 1 条、参数校验 ≥1 条、上游异常 ≥1 条；共享异常由 `TC-SIM-H-*` 引用 |
| 编号一致性 | 测试方法注释中的用例编号必须存在于本文档，反向亦然 |
| 断言质量 | 必须断言业务码（`codeEnum`）与 HTTP 状态码，不接受只断言"抛出异常" |
| 数据隔离 | 检查 `Http::fake()` 覆盖是否完整，不得出现真实域名请求 |
| 可读性 | 测试方法名遵循 `test_场景_期望描述`，失败用例必须能从名字看出错误类型 |
| 覆盖率 | 对照 §4，核心类需 100% |

---

## 7. 常见问题与避坑指南

| # | 坑 | 现象 | 正确做法 |
|---|---|---|---|
| 1 | `retry()` 默认重试所有非 2xx | `601` 被放大 3 次、`401` 被吞 | 传入 `$when` 回调，仅 `ConnectionException` + 5xx 重试（`TC-SIM-REG-001`） |
| 2 | 用一个 `Cache::put` 无限期缓存 token | 上游重启后本地仍用旧 token，全站 401 | TTL = `expiresIn - 300s`，下限 60s；401 时 `refresh()` |
| 3 | 把 `birthDate` 当 `Y-m-d` 解析 | 读卡接口 `19930907` 全部解析失败 | 读卡走严格 `Ymd`；`validTo=长期` 不解析 |
| 4 | 用 `strtotime` 兜底解析时间 | `2026/11/06` 被静默接受，脏数据入库 | 白名单格式 + `getLastErrors()` 校验，非法返回 `null` |
| 5 | 缺测字段用 `0` 顶替 | 把"未采集"显示成正常值 | 缺测保持 `null`，前端展示"—" |
| 6 | 用中文性别做业务条件 | 三个接口三种写法（`1` / `男` / `MALE`）漏判 | 统一 `ExternalGender` 转 Canonical 枚举 |
| 7 | `pageSize` 直接透传给上游 | 上游按超大页返回，拖垮响应 | 上限 200，超出自动收敛（`TC-SIM-HE-002`） |
| 8 | 越界翻页按 list 长度判断拉完 | 同步任务提前结束，患者/医生数据漏拉 | 以 `total` 判断（`TC-SIM-HE-004`） |
| 9 | `status=0` 被 `empty()` 判为空丢弃 | 停用医生永远同步不到 | 用 `array_key_exists` + 仅剔除 `null` / 空白串 |
| 10 | `staffId` 当整数直接转 | `S0001` 静默变 0，医生关联错乱 | 显式 `normalizeStaffId` + 以 `job_number` 为业务键 |
| 11 | 断言数据库内容却没连库 | 测试报错或误连开发库 | 本层不写库；落库断言在 Feature 层做 |
| 12 | 单测里真实请求模拟器 | 上游未启动时全红、CI 不稳定 | 一律 `Http::fake()` |

---

## 附录：执行结果

### A.1 命令与统计

```bash
php artisan test tests/Unit/Simhub
```

| 项 | 结果 |
|---|---|
| 测试文件 | 6 |
| 用例数 | **48** |
| 断言数 | **225** |
| 通过 | **48** |
| 失败 | **0** |
| 耗时 | 6.43s（`SIMHUB_RETRY_SLEEP_MS=0`） |

### A.2 用例编号汇总

| 文件 | 编号段 | 用例数 |
|---|---|---|
| `SimhubHttpClientTest.php` | `TC-SIM-H-001` ~ `012` | 12 |
| `HospitalSimhubClientTest.php` | `TC-SIM-HP/HE/HI/HN/HS` | 9 |
| `TerminalSimhubClientTest.php` | `TC-SIM-TM/TV` | 5 |
| `TerminalTokenServiceTest.php` | `TC-SIM-K-001` ~ `008` | 8 |
| `SimhubMapperTest.php` | `TC-SIM-M-001` ~ `011` | 11 |
| `SimhubErrorMapperTest.php` | `TC-SIM-E-001` ~ `003` | 3 |
| **合计** | - | **48** |

### A.3 偏差与待办

| 编号 | 事项 | 现状 | 建议 |
|---|---|---|---|
| G-01 | 本次范围仅患者 / 医生 | 科室、车辆、监护、报警、视频、派车等接口未纳入 | 后续按模块补 Client 与文档 |
| G-02 | `hip_staff.staff_id` 为 bigint | 上游给 `S0001` | 非数字落 0，以 `job_number` 为业务键；建议 `staff_id` 改 `varchar(64)` |
| G-03 | `hip_api_call_log` 无 `response_server_time` 列 | 文档 §8.4 要求写入 | 当前仅记 `api` 日志；如需落库补列 |
| G-04 | 同步调度任务未实现 | 本次范围为接口与映射 | 按文档 §6 / §8.2 增加患者 60s、职工 15 分钟全量调度 |
| G-05 | 15 QPS 限流未实现 | 文档 §8.3 要求 | 接入层加 Redis 令牌桶 |
| G-06 | 生产密钥来源 | 当前读 `config/services.php` | 正式接入从 `sys_platform_integration`（`code=HIP_WEIYUAN`）解密下发 |
