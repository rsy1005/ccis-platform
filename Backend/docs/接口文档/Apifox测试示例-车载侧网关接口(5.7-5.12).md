# Apifox 测试示例 · 车载侧网关接口（主系统调用模拟器接口文档 §5.7–5.12）

> 六个接口在**主系统** `/internal/v1`（服务间调用）与**模拟器**（106.53.9.56:18790）上路径相同，
> 但**鉴权完全不同**，Apifox 里按测试目标二选一：
>
> | 模式 | base_url | 鉴权 | Apifox 配置位置 |
> |---|---|---|---|
> | A · 直连模拟器 | `http://106.53.9.56:18790` | `Authorization: Bearer <T-01 token>` | 集合 Auth = **Bearer Token** `{{simhub_token}}`（T-01 自动刷新，见下） |
> | B · 主系统网关 | 本地 `http://127.0.0.1:8000` 或服务器地址 | `X-Service-Token` 请求头 | 集合 Auth = **API Key**，Header `X-Service-Token`，值 `dev-internal-9f4c2b7a` |
>
> **注意**：`X-Service-Token` 只用于主系统网关，直连模拟器时不需要也不能用它。
> 文档中响应样例均为 2026-11-07 实测真实数据。

## 一、环境配置（Apifox → 环境管理）

| 变量 | 值 | 说明 |
|---|---|---|
| `base_url` | 按上表二选一 | 模拟器直连 / 主系统网关 |
| `simhub_token` | 留空 | 仅模式 A 需要，由 T-01 请求的后置脚本自动写入 |

**模式 A 追加配置**：
1. 集合中建请求「T-01 换token」：`POST {{base_url}}/internal/v1/terminal/token`，
   Body `{"deviceCode":"TERM-120-01","secret":"sim-5af14a6495db5792"}`；
2. 该请求「后置操作 → 自定义脚本」填：
   `pm.environment.set("simhub_token", pm.response.json().data.token)`——
   token 有效期 2 小时，每次跑集合自动刷新；
3. 集合设置 → Auth = Bearer Token，值 `{{simhub_token}}`。
   密钥推导：`sim-` + `md5("simhub-terminal|{deviceCode}")` 前 16 位。

**模式 B 追加配置**：集合设置 → Auth = API Key，Header 名 `X-Service-Token`，
值 `dev-internal-9f4c2b7a`（与服务器 `.env` 的 `INTERNAL_SERVICE_TOKEN` 一致）。

**统一响应外壳**（模式 B 主系统）：`{code, msg, data, success, trace_id}`，`code=0` 成功；
模式 A 直连模拟器时外壳为 `{code, message, data, serverTime}`。
常用错误码：`10001` 参数错误(422)、`30001` 数据不存在(404)、`401` 凭据无效(401)、`503` 内部服务未开通。

---

## 二、接口示例

### 5.7 车载设备报警（M-07）

```
GET {{base_url}}/internal/v1/devices/alarms?vehicleCode=120-01
```

| Query 参数 | 必填 | 示例 | 说明 |
|---|---|---|---|
| vehicleCode | 是 | `120-01` | 车辆编号 |

**正常响应**（模拟器无报警时 list 为空，属正常）：

```json
{
  "code": 0, "msg": "获取成功", "success": true,
  "data": { "list": [], "degraded": false },
  "trace_id": "..."
}
```

有报警时 list 元素结构（映射自模拟器报文，同步落 wrn_warning）：

```json
{
  "alarmCode": "SPO2_LOW",
  "alarmLevel": "HIGH",
  "alarmMessage": "血氧饱和度低于 90%",
  "alarmAt": "2026-11-07 17:46:41",
  "persisted": true
}
```

**断言建议**：`code=0`；`data.degraded=false`；有数据时每项含 alarmCode/alarmAt（幂等键）。

**异常用例**：

| 场景 | 请求 | 预期 |
|---|---|---|
| 缺 vehicleCode | 去掉 query | 422，`code=10001` |
| 车辆不存在 | `vehicleCode=NO-SUCH` | 404，`code=30001` |
| 令牌错误 | `X-Service-Token: wrong` | 401，`code=401` |
| 模拟器宕机（降级） | 停掉模拟器后调用 | 200，`data.degraded=true` + 已落库旧数据 |

---

### 5.8 摄像头台账（V-01）

```
GET {{base_url}}/internal/v1/videos/cameras?vehicleCode=120-01
```

| Query 参数 | 必填 | 示例 | 说明 |
|---|---|---|---|
| vehicleCode | 否 | `120-01` | 不传 = 全部车辆 |

**正常响应**（实测 120-01 共 2 路）：

```json
{
  "code": 0, "msg": "获取成功", "success": true,
  "data": {
    "list": [
      { "deviceCode": "CAM-120-01-1", "deviceType": "CAMERA_PTZ", "installPosition": "医疗舱顶部", "resolution": "1080P", "online": true, "lastOnlineAt": "2026-11-06 10:23:02" },
      { "deviceCode": "CAM-120-01-2", "deviceType": "CAMERA_IP", "installPosition": "驾驶室", "resolution": "1080P", "online": true, "lastOnlineAt": "2026-11-06 10:23:02" }
    ]
  },
  "trace_id": "..."
}
```

**断言建议**：`data.list` 非空时每项含 deviceCode/deviceType/online；调用后落 `ems_vehicle_device`（device_type=CAMERA）。

---

### 5.9 实时取流（V-02）

```
GET {{base_url}}/internal/v1/videos/stream?deviceCode=CAM-120-01-1
```

| Query 参数 | 必填 | 示例 |
|---|---|---|
| deviceCode | 是 | `CAM-120-01-1` |

**正常响应**（实测）：

```json
{
  "code": 0, "msg": "获取成功", "success": true,
  "data": {
    "deviceCode": "CAM-120-01-1",
    "protocol": "WebRTC",
    "streamUrl": "webrtc://127.0.0.1:18790/sim/live/CAM-120-01-1?token=1794044923",
    "streamExpireAt": "2026-11-07 17:48:43",
    "bitrate": 2048,
    "frameRate": 25,
    "networkType": "5G"
  },
  "trace_id": "..."
}
```

**断言建议**：
- `streamUrl` 与 `streamExpireAt` **成对**存在（§5.9 硬约束）；
- `streamExpireAt` ≈ 当前时间 +10 分钟；
- 再次调用 streamUrl 中的 token 会变（每次现取）；
- 地址不落库：调用前后 `ems_vehicle_device.stream_url` 均为 NULL。

**异常用例**：缺 deviceCode → 422 `code=10001`。

---

### 5.10 派车任务（T-02）

```
GET {{base_url}}/internal/v1/terminal/tasks?taskStatus=TRANSPORTING&page=1&pageSize=20
```

| Query 参数 | 必填 | 示例 | 说明 |
|---|---|---|---|
| taskStatus | 否 | `PENDING` / `DISPATCHED` / `ON_SCENE` / `TRANSPORTING` / `ARRIVED` / `COMPLETED` | 不传 = 全部 |
| page | 否 | `1` | 默认 1 |
| pageSize | 否 | `20` | 默认 100，上限 200 |

**正常响应**（实测）：

```json
{
  "code": 0, "msg": "获取成功", "success": true,
  "data": {
    "list": [
      {
        "taskNo": "TSK20261106001",
        "serialNo": "12026114203",
        "callTime": "2026-11-06 09:38:00",
        "caller": "王先生",
        "callerPhone": "17335685910",
        "address": "城关镇人民路 128 号 3 栋 2 单元 501",
        "condition": "胸痛",
        "conditionDetail": "患者突发压榨性胸痛 2 小时，伴大汗、恶心，含服硝酸甘油未缓解",
        "taskStatus": "TRANSPORTING"
      }
    ],
    "total": 1, "page": 1, "pageSize": 20
  },
  "trace_id": "..."
}
```

**断言建议**：返回分页外壳 `{list,total,page,pageSize}`；调用后 `ems_dispatch_task` 出现 `ext_task_no=taskNo`、`source=EXT_120` 的只读镜像行；重复调用不产生第二行（幂等）。

---

### 5.11 任务节点查询/对账（T-12）

```
GET {{base_url}}/internal/v1/terminal/tasks/TSK20261106001/nodes
```

| 路径参数 | 示例 | 说明 |
|---|---|---|
| taskNo | `TSK20261106001` | 模拟器任务号 |

**响应形态 A —— 本地有该任务（走对账）**：

```json
{
  "code": 0, "msg": "对账完成", "success": true,
  "data": {
    "taskNo": "DT20261106001",
    "extTaskNo": "TSK20261106001",
    "items": [
      { "node": "DISPATCH", "localAt": "2026-11-06 09:40:10", "remoteAt": "2026-11-06 09:40:00", "verdict": "MATCHED", "skewSeconds": 10 },
      { "node": "START_TRANSPORT", "localAt": "2026-11-06 10:02:00", "remoteAt": "2026-11-06 10:02:00", "verdict": "MATCHED", "skewSeconds": 0 },
      { "node": "ARRIVE_SCENE", "localAt": null, "remoteAt": "2026-11-06 09:55:00", "verdict": "MISSING_LOCAL", "skewSeconds": null }
    ],
    "consistent": false
  },
  "trace_id": "..."
}
```

- node 映射：`PATIENT_ONBOARD → START_TRANSPORT`，其余 1:1；
- verdict 取值：`MATCHED / TIME_SKEW / MISSING_LOCAL / UNKNOWN_REMOTE / LOCAL_ONLY`；
- 只核对不覆盖：对账不写 ems_dispatch_node，差异写审计日志。

**响应形态 B —— 本地无该任务（透传终端视角）**：

```json
{
  "code": 0, "msg": "获取成功", "success": true,
  "data": {
    "list": [
      { "node": "DISPATCH", "occurredAt": "2026-11-06 09:40:00", "operator": "E1201" },
      { "node": "PATIENT_ONBOARD", "occurredAt": "2026-11-06 10:02:00", "operator": "E1202" }
    ]
  },
  "trace_id": "..."
}
```

> 实测备注：`TSK20261106001` 已有 2 条真实上报节点（DISPATCH 09:40:00 / PATIENT_ONBOARD 10:02:00）。
> operator 建议用工号（ASCII）：模拟器对中文 operator 存储回读有乱码缺陷（差异#8）。

---

### 5.12 终端台账（C-04）

```
GET {{base_url}}/internal/v1/terminal/devices
```

无参数。

**正常响应**（实测 4 台）：

```json
{
  "code": 0, "msg": "获取成功", "success": true,
  "data": {
    "list": [
      { "deviceCode": "TERM-120-01", "model": "福特全顺 V348", "firmware": "V2.3.1", "simNo": "89860100001000001", "installDate": "2024-06-02" },
      { "deviceCode": "TERM-120-02", "model": "福特全顺 V348", "firmware": "V2.3.1", "simNo": "89860100001000002", "installDate": "2024-06-03" },
      { "deviceCode": "TERM-120-03", "model": "依维柯 NJ5045XJH", "firmware": "V2.3.1", "simNo": "89860100001000003", "installDate": "2024-06-04" },
      { "deviceCode": "TERM-120-04", "model": "奔驰 Sprinter 315", "firmware": "V2.3.1", "simNo": "89860100001000004", "installDate": "2024-06-05" }
    ]
  },
  "trace_id": "..."
}
```

**断言建议**：调用后 `ems_vehicle_device` 出现 `device_type=TERMINAL`、`ext_source=SIMHUB`、`ext_id=deviceCode`、`online=true` 的行；firmware/simNo/installDate 不落库（本地无列）。

---

## 三、异常用例汇总（全接口通用）

| 场景 | 请求方式 | 预期 |
|---|---|---|
| 未带令牌 | 删除 X-Service-Token 头 | 401，`code=401` |
| 令牌错误 | `X-Service-Token: wrong` | 401，`code=401` |
| 服务未开通 | 服务器 `.env` 令牌留空 | 503，`code=503` |
| 必填参数缺失 | 5.7 缺 vehicleCode / 5.9 缺 deviceCode | 422，`code=10001` |
| 资源不存在 | 5.7 `vehicleCode=NO-SUCH` | 404，`code=30001` |
| pageSize 越界 | 5.10 `pageSize=500` | 按 200 截断，正常返回 |
