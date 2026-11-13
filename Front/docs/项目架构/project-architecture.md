# ECCIS 平台前端架构文档

> 前端工程路径：`Front/`，包名 `huaxi`。Vue 3 管理后台框架，面向急诊急救、院内预警、县域重症、医疗质控、交班中心等医疗业务域。

## 1. 技术栈

| 类别 | 选型 | 说明 |
| --- | --- | --- |
| 框架 | Vue ^3.5 + TypeScript ^5.9 | Composition API + `<script setup>` |
| 构建 | Vite ^8 | 开发端口 5173，`/api` 代理至 `http://127.0.0.1:8000` |
| 路由 | Vue Router ^5 | `createWebHistory`，路由懒加载 |
| 状态 | Pinia ^4 | 按业务域拆分 store |
| UI | Element Plus ^2.14 + `@element-plus/icons-vue` | 全量引入，注册在启动流程 |
| 图表/可视化 | ECharts ^6、Three.js ^0.186 | GIS 监控大屏（three.js 场景）、统计图（echarts） |
| 请求 | Axios ^1.20 | 统一封装于 `src/utils/request.ts` |
| 样式 | Sass | 设计令牌 `design-tokens.scss` + 全局样式 |
| 质量 | ESLint（`@antfu/eslint-config`，0 警告）、Prettier、husky + lint-staged、vue-tsc | 提交前自动 lint + format |
| 测试 | Vitest ^5 | 纯函数/组合式函数单测，位于 `tests/` |
| 包管理 | pnpm ^10.20，Node ≥ 20.19 | |

## 2. 总体分层

```text
┌──────────────────────────────────────────────┐
│  main.ts 启动入口                              │
│  Pinia → 字典注入 → 401 处理 → 会话恢复         │
│  → 版本巡检 → Router → Element Plus → 挂载     │
└──────────────────────────────────────────────┘
        │
┌───────▼──────────────────────────────────────┐
│  app/     应用骨架层                          │
│  router / navigation / layouts / session /   │
│  bootstrap / version-watch / styles          │
└───────┬──────────────────────────────────────┘
        │ 路由渲染
┌───────▼──────────────────────────────────────┐
│  features/  按业务域划分的页面模块             │
│  emergency-dispatch / county-critical-care / │
│  hospital-warning / handover-center /        │
│  medical-quality / system-config / gis-map …  │
│  （features 之间不互相引用内部状态）           │
└───────┬──────────────────────────────────────┘
        │
┌───────▼──────────────────────────────────────┐
│  横向复用层                                   │
│  composables/  shared/composables  stores/   │
│  shared/ui（DataTable、SearchForm、PageBack） │
│  constants/  directives/  utils/             │
└───────┬──────────────────────────────────────┘
        │ 页面只经 shared/api 访问接口
┌───────▼──────────────────────────────────────┐
│  shared/api → utils/request → 后端 /api       │
│  mocks/（VITE_USE_MOCK=true 时在 api 层短路）  │
└──────────────────────────────────────────────┘
```

依赖方向单一：`features → (composables/stores/shared) → shared/api → utils/request`，禁止反向依赖与跨 feature 内部引用。

## 3. 目录结构

```text
Front/src/
├── main.ts              # 启动入口，编排启动顺序
├── App.vue              # 根组件
├── app/                 # 应用骨架
│   ├── bootstrap.ts     # 字典注入 + 会话恢复
│   ├── router.ts        # 全量路由表 + 全局守卫
│   ├── navigation.ts    # 一级/二级导航配置（navGroups）
│   ├── session.ts       # applySession / clearSession
│   ├── version-watch.ts # 生产环境版本巡检自动刷新
│   ├── layouts/         # AdminLayout / AppHeader / PrimaryNav / PageChrome / RouteGroup
│   └── styles/          # design-tokens.scss / colors.scss / global.scss
├── features/            # 业务模块（每个模块内自含 View + components/ + composables/ + types/ + constants/）
├── shared/
│   ├── api/             # 各业务域接口封装（20+ 个 *-api.ts）
│   ├── types/           # api-envelope / page-result / user-profile 等通用类型
│   ├── ui/              # DataTable / SearchForm / PageBack 通用组件
│   └── composables/     # use-echarts
├── composables/         # 通用组合式函数（useTable、usePagination、useRequest、useDict、usePolling 等 14 个）
├── stores/              # Pinia：user-store / permission-store / dict-store / message-center-store
├── utils/               # request / format-date / format-money / safe-redirect / field-errors / indexed-db 等
├── constants/           # app / dict（静态字典）/ permissions / validation
├── directives/          # v-permission 指令
├── mocks/               # 演示用模拟数据（不作为正式类型来源）
└── assets/              # 静态资源
```

命名约定：目录 kebab-case，组件 PascalCase，组合式函数 camelCase；同仓库不允许同名文件（`pnpm check:filenames` 强制校验）。

## 4. 启动流程（main.ts）

1. `createApp` + 安装 Pinia
2. `setupDictionaries()`：把 `constants/dict.ts` 的静态字典写入 `useDictStore`（19 类字典）
3. `setUnauthorizedHandler()`：注册 401 回调 → `clearSession()` 并跳转登录页
4. `restoreSession()`：本地有 token 时请求会话，成功 `applySession`（token/profile/权限码），失败按 HTTP 状态分类提示
5. `setupVersionWatch(router)`：生产环境版本巡检
6. 安装 Router、Element Plus，注册 `v-permission` 指令
7. 挂载 `#app`

## 5. 路由与导航

- 单一路由表集中在 `app/router.ts`，全部懒加载；根路由 `/` 挂 `AdminLayout`，重定向 `/dispatch`。
- 业务分组路由用 `RouteGroup.vue` 承载二级导航（如 `/dispatch`、`/handover`、`/warning`、`/critical`、`/medical-quality`、`/config`）。
- 详情页通过 `meta.back` / `meta.backLabel` 声明式返回（配合 `PageBack`）。
- 一级/二级导航数据来自 `app/navigation.ts` 的 `navGroups`，支持 `matchPrefixes` 让详情页沿用父导航高亮；页面标题由守卫写入 `document.title`。
- 全局守卫：
  - 已登录访问 `/login` → 重定向 `/dispatch`
  - `meta.public` 直接放行（登录页、404）
  - 无 token → 跳登录页并携带 `redirect` 参数（仅接受 `/` 开头的站内路径，见 `utils/safe-redirect.ts`）
  - `meta.permission` 命中权限码校验，失败跳 `/forbidden`
- 独立全屏页：`/gis-map` 监控大屏（three.js 场景 + GeoJSON 地图，`public/maps/`）。

## 6. 状态管理（Pinia）

| Store | 职责 |
| --- | --- |
| `user-store` | token（localStorage 持久化）、用户资料、logout |
| `permission-store` | 权限码集合、`loaded` 标记、`has()` 判断 |
| `dict-store` | 字典缓存，页面统一经 `useDict()` 读取 |
| `message-center-store` | 消息中心跨页面共享状态 |

Store 不操作路由；令牌失效由请求层回调 `clearSession()` 完成清理，路由跳转在 `main.ts` 的 unauthorized handler 中进行。

## 7. 网络请求层

`utils/request.ts` 基于 axios 封装：

- **信封协议**：后端统一返回 `{ code, msg, data }`，`code !== 0` 抛 `ApiError` 并按需 ElMessage 提示；成功直接返回 `data`。
- **令牌注入**：请求拦截器从 localStorage 取 token 设置 `Bearer` 头。
- **全局 loading**：计数器 + 订阅模式（`useRequestLoading()`），供布局层展示进度。
- **错误分级**：401 → unauthorizedHandler；403/404/429/5xx/无响应分别有固定文案；`config.silent` 可静默；`publicMessage` 屏蔽超长或含 sql/stack 的后端信息。
- **字段级错误**：422 响应经 `getFieldErrors()` → `mapFieldErrors` 映射到表单。
- **导出**：`httpGet/httpPost/httpPut/httpDelete/httpBlob`，blob/arraybuffer 响应直接透传。

## 8. Mock 机制

- `.env.development` 中 `VITE_USE_MOCK=true` 时，`shared/api/*-api.ts` 在函数体内直接调用 `mocks/*-mock.ts`，不发真实请求（如 `auth-api.ts` → `mocks/auth-mock.ts`）。
- mock 延迟统一由 `mocks/mock-delay.ts` 模拟。
- 关闭 mock 后走 Vite 代理 `/api → http://127.0.0.1:8000`。
- 约束：mock 字段是演示数据，禁止扩散为正式类型。

## 9. 权限体系

- 权限码定义在 `constants/permissions.ts`，会话/登录接口返回权限码数组存入 `permission-store`。
- 路由级：`meta.permission` 守卫校验。
- 元素级：`v-permission` 指令，监听权限码变化，权限消失时隐藏元素。
- 演示账号拥有 `example:view`、`example:create`。

## 10. 布局与样式体系

- `AdminLayout` = AppHeader（顶栏 56px）+ PrimaryNav（侧栏 220px，收起 64px）+ PageChrome（面包屑/页头）+ `<router-view>`。
- 设计令牌集中在 `app/styles/design-tokens.scss`（页面最小宽 1366px，内容区最大 1440px，页脚 48px；注：README 中「顶栏 64px/侧栏 240px」描述与当前令牌不一致，以 `design-tokens.scss` 为准）。
- 各业务模块可有独立 scss（如 `organizations-view.scss`）或模块内主题常量（如 `*-theme.ts`）。
- 表格在内容区内滚动、表头吸顶；统一使用 `shared/ui/DataTable.vue`。

## 11. 版本巡检（version-watch）

构建时注入 `__APP_VERSION__` 并输出 `version.json`；生产环境在路由切换、窗口聚焦、pageshow、visibilitychange 时比对远端版本，不一致则带 60s 防抖守卫地自动 `location.reload()`，解决部署后旧页面缓存问题。

## 12. 工程化

- **构建**：`pnpm build` = `vue-tsc -b` 类型检查 + `vite build`。
- **CI**：`.github/workflows/ci.yml`（lint/test/build），`deploy.yml` 负责部署。
- **Git hooks**：husky pre-commit → lint-staged（eslint --fix + prettier）。
- **测试**：`pnpm test` 运行 `tests/*.spec.ts`，覆盖字典选项、字段错误映射、日期/金额格式化、安全跳转、分页等纯逻辑。
- **文件名校验**：`pnpm check:filenames` 检查重名文件与命名规范。

## 13. 业务模块清单（features）

| 一级导航 | 业务域（features 子目录） | 主要页面 |
| --- | --- | --- |
| 监控大屏 | `gis-map` | GIS 监控大屏（three.js + GeoJSON） |
| 智慧急救调度 | `emergency-dispatch`（realtime-dispatch / dispatch-list / event-list / patient-list / patient-register / patient-detail / remote-consultation）、`mobile-demo` | 实时出警、救护车列表、事件列表、患者列表/登记/详情、远程会诊、会诊室 |
| 院内早期预警 | `hospital-warning`（warning-overview / department-monitor / focus-patients / message-center） | 预警总览、科室监控、视频监控、重点关注、消息中心 |
| 县域智慧重症 | `county-critical-care`（critical-care / grassroots-monitor / grassroots-consultation / hospital-transfer / bed-overview / bedside-devices / five-centers / organizations） | 重症监护、基层远程监护/床位监护/患者档案、医院转诊、床位全景、床旁设备、五大中心、协作机构 |
| 智能医疗质控 | `medical-quality`（quality-board / quality-statistics / quality-standards / quality-rules） | 质控看板、业务统计、标准管理、规则管理 |
| 基层医声 Dr. | `grassroots-dr/video-showcase` | 视频展示 |
| 交班中心 | `handover-center`（workbench / patient-ledger / shift-report / special-patient / export-center / settings） | 交班工作台、患者台账、交班填报、特殊患者、交班本导出、交班设置 |
| 系统配置 | `system-config`（dict-settings / user-management / role-permission / external-systems / audit-log / video-management） | 基础设置、用户管理、角色权限、外部系统接入、审计日志、视频管理 |
| 异常页 | `exception` | 403 / 404 |
| 框架示例 | `example-table`、`auth` | 列表示例、登录页 |

每个 feature 内部统一结构：`XxxView.vue` + `components/`（子组件）+ `composables/`（模块逻辑）+ `types/` + `constants/`，与 `shared/api` 中对应的 `*-api.ts` 一一配套。

## 14. 关键约束（来自 AGENTS.md / CONTRIBUTING.md）

- 页面通过 `shared/api` 访问接口、`useDict()` 读字典、`formatDate`/`formatMoney` 做格式化。
- 禁止 `as any`、`@ts-ignore`；不引入未说明的新依赖。
- 不把结构化业务数据写入 localStorage/sessionStorage（白名单：`token`、`sider-collapsed`、`remembered-account`、`app:version-reload-at`）。
- 单文件 ≤ 600 行（不含注释空行可放宽至 650），Pinia Store ≤ 200 行。
- Vue SFC 按固定顺序组织：依赖 → 类型 → Props → Store → 状态 → 计算 → 侦听 → 生命周期 → 方法。
- 每个 `.vue` 文件第一行必须是职责注释，说明路由/模块/功能。
- features 之间不互相引用内部状态；跨页面通信走 Pinia。

---

## 15. 项目定位

**项目名称**：ECCIS（Emergency Command & Critical-care Information System）智慧急救指挥与重症信息系统。

**前端工程**：`Front/`，包名 `huaxi`。为**医院急诊指挥中心、县域重症中心、急救指挥调度平台**提供统一操作界面，支撑以下核心业务域：

| 业务域 | 场景 | 核心价值 |
| --- | --- | --- |
| **监控大屏** | GIS 三维地图 + 实时事件流 | 全局态势感知 |
| **智慧急救调度** | 实时出警、救护车跟踪、事件处置、远程会诊 | 院前急救调度中枢 |
| **院内早期预警** | 科室监护、重点患者、消息中心 | 院内病情恶化早发现 |
| **县域智慧重症** | 基层床位监护、远程会诊、医院转诊、五大中心协作 | 县乡-市级重症联动 |
| **交班中心** | 工作台、患者台账、交班填报、特殊患者、导出 | 跨科跨班交接零遗漏 |
| **智能医疗质控** | 质控看板、标准/规则管理、业务统计 | 诊疗质量量化 |
| **系统配置** | 用户/角色/部门/外部系统/审计 | 平台运维底座 |

**后端**：`code/Backend/`（Laravel/PHP），HTTP 端点统一挂 `/api/v1/*`，接口契约见 `docs/01-*`、`docs/01B-*`、`docs/01C-*`。

## 16. 开发与调试指南

### 16.1 环境准备

```bash
# 1. Node ≥ 20.19.0（package.json engines 强制）
node -v

# 2. 启用 pnpm 10
corepack enable
corepack prepare pnpm@10.20.0 --activate

# 3. 安装依赖
cd Front
pnpm install
```

### 16.2 启动开发服务器

```bash
pnpm dev       # http://localhost:5173，/api 代理至 http://127.0.0.1:8000
```

后端未启动时页面仍能加载（`VITE_USE_MOCK=true`），但 Network 里不会出现真实请求。

### 16.3 Mock / 真实后端切换

由 `.env.development` 的 `VITE_USE_MOCK` 控制：

```bash
# .env.development
VITE_USE_MOCK=true    # mock 模式：api 层短路，不发 HTTP
VITE_USE_MOCK=false   # 真实模式：api 层走 axios + Vite 代理
```

**切换后必须重启 dev server**（Vite 只在启动时读取 env）。

api 层统一写法（以会诊接单为例）：

```ts
// src/shared/api/consultation-api.ts
export async function acceptConsultation(id: string, payload = {}) {
  const version = await resolveVersion(id, payload.version)
  if (!isMockEnabled()) {
    return httpPost<ConsultationActionResult>(
      `/v1/consultations/${id}/accept`,
      { version, ...payload },
    )
  }
  return mockAcceptConsultationResult(id, { ...payload, version })
}
```

**兜底策略**：`resolveVersion(id, version?)` 当调用方漏传 version 时自动拉一次详情补齐，避免后端因乐观锁必填而报 `10001`。所有修改/转交/接单/接受/拒绝 5 个动作都已接入该兜底。

### 16.4 质量门禁（每次提交前必跑）

```bash
# 门禁 1：TypeScript 类型检查
pnpm exec vue-tsc -b        # 必须 exit code 0

# 门禁 2：ESLint 零警告零错误（硬门禁）
pnpm exec eslint --max-warnings 0 src/

# 门禁 3：文件名校验（全仓库禁止同名文件）
pnpm check:filenames

# 一键跑全量
pnpm build                  # = vue-tsc -b && vite build
```

**提交时自动门禁**：husky pre-commit → lint-staged（eslint --fix + prettier write）。手动 `git commit` 时如果 eslint 发现问题会被阻断。

### 16.5 调试技巧

| 问题 | 排查方式 |
| --- | --- |
| Network 里看不到请求 | 检查 `.env.development` 的 `VITE_USE_MOCK`，或直接看 `api/*-api.ts` 是否无条件 return mock |
| 列表点不开详情 | 先看 Network 有没有 `GET /api/v1/consultations/{id}`；再看 mock 内存库 `findConsultation` 能不能命中（真实 id 需要 `fetchConsultationWorkspace` 已切真实） |
| 10001 参数校验失败 | 动作接口（接单/转交/修改）请求体里 `version` 缺失；api 层的 `resolveVersion` 应该能兜底，若仍报说明详情接口也没返回 version |
| 路由守卫跳转异常 | 看 `meta.permission` 是否命中、token 是否过期（401 已在请求层统一拦截） |
| Mock 数据陈旧 | 直接改 `src/mocks/*-mock.ts` 的内存 store；真实模式下 mock 不生效 |

## 17. 类型安全与 Adaptor 模式

### 17.1 为什么需要 Adaptor

后端返回的 DTO 与前端组件期望的 ViewModel 经常不一致：

| 差异点 | 后端 DTO（文档口径） | 前端 ViewModel（组件期望） |
| --- | --- | --- |
| 患者字段 | `patient: { id, name, gender, age, ... }` 嵌套 | `patientName/patientNo/gender/age` 扁平（早期设计） |
| 状态枚举 | `WAITING/ACCEPTED/IN_PROGRESS/FINISHED/CANCELLED`（列表） | 详情旧枚举 `PENDING/WAITING_ACCEPT/ONGOING/FINISHED/CANCELED` |
| 意见时间字段 | `recorderName/recordedAt` | 旧组件用 `authorName/createdAt` |
| ID 类型 | 字符串（防 JS 整数溢出） | 部分组件仍按 number 解析 |

直接把后端 DTO 塞给组件会导致模板报错、字段空、甚至运行时崩溃。

### 17.2 Adaptor 写法

在 `shared/api` 层**每个复杂接口配一个 adapt 函数**，组件只拿到 ViewModel，不感知 DTO：

```ts
// consultation-api.ts
function adaptConsultationDetail(dto: ConsultationDetailDto): ConsultationRequest {
  return {
    id: Number(dto.id),
    consultationNo: dto.consultNo,
    patientName: dto.patient.name,
    gender: dto.patient.gender,
    // ... 扁平化为组件熟悉的结构
  }
}

function adaptWorkspaceDto(dto: ConsultationWorkspaceDto): ConsultationWorkspace {
  const detail = adaptConsultationDetail(dto.consultation)
  const roomDetail: ConsultationRoomDetail = {
    ...detail,
    bedNo: '',            // 后端不返回的演示字段留空，禁止伪造
    riskLevel: 'low',
    // ...
  }
  return { detail, room: dto.room ? roomDetail : null, ... }
}
```

**规则**：
- 后端不返回的字段 → 留空字符串 / null / 安全默认值，**禁止伪造占位数据**
- 适配在 api 层完成，组件层禁止再做字段二次加工
- Adaptor 函数私有（不 export），仅在 api 层内部使用

### 17.3 双枚举并存

远程会诊模块目前存在两套状态枚举：

| 枚举 | 来源 | 适用 |
| --- | --- | --- |
| `ConsultationListItemStatus` | 01B §2.1 列表接口 | 卡片 / 列表 / 筛选器 |
| `ConsultationStatus` | 旧详情枚举 | 详情 / 房间 / 工作区（adapt 函数内会映射） |

`mapStatusToListItem()` 在 mock 层做双向转换，api 层 adaptor 里也各自处理。**新增组件统一用列表枚举**，旧组件逐步迁移。

## 18. 已知设计债务

下列问题是历史形成的，标记出来方便后续重构时识别：

| # | 债务 | 影响范围 | 建议 |
| --- | --- | --- | --- |
| 1 | 详情 `patient` 字段尚未全量嵌套重构 | 会诊详情弹窗、房间面板、患者台账 | 随组件重写逐个切 |
| 2 | `ConsultationRoomView` 仍依赖旧枚举 `ConsultationStatus` 做 `STATUS_LABEL/STATUS_TAG` | 会诊室页面 | adapt 函数里统一映射 |
| 3 | mock 层的 `mockConsultationAction` / `mockConsultationRoomDetail` 仍被基层转诊老组件 `TransferDetailView.vue` 直接引用 | 基层转诊模块 | 基层切真实接口后清掉 |
| 4 | `ConsultationRequest`（旧详情类型）与 `ConsultationListItem`（新列表类型）并存，部分组件需要 union type | 会诊模块跨 4 个组件 | 后续统一为 ViewModel + adapt |
| 5 | 值班队列管理页 `DutyQueueManagementView` 班次（shifts）无录入 UI | 交班中心 | 按 01B §3.15 补 |
| 6 | 远程会诊模块已全部切真实接口，但 `consultationAction()` 和 `fetchConsultationRoomDetail()` 两个废函数还在 mock 层内部互相调用 | mock 层 | 等基层模块也切真实后再清理 |

## 19. 附录

### 19.1 文件结构速查

```
src/
├── main.ts                 # 启动入口（Pinia → 字典 → 401 → 会话 → 版本巡检 → Router → EP → 挂载）
├── App.vue                 # 根组件
├── app/                    # 应用骨架
│   ├── router.ts           # 全量路由表 + 守卫
│   ├── navigation.ts       # navGroups（一级/二级导航）
│   ├── bootstrap.ts        # 启动编排
│   ├── session.ts          # applySession / clearSession
│   ├── version-watch.ts    # 生产版本巡检
│   ├── layouts/            # AdminLayout + 5 个子布局组件
│   └── styles/             # design-tokens.scss + colors.scss + global.scss
├── features/               # 业务模块（每个含 View + components/ + composables/ + types/ + constants/）
├── shared/
│   ├── api/                # 各业务域接口（*-api.ts），唯一允许 import mocks 的层
│   ├── types/              # api-envelope / page-result / user-profile 等通用类型
│   ├── ui/                 # DataTable / SearchForm / PageBack
│   └── composables/        # use-echarts
├── composables/            # 通用组合式函数（14 个：useTable / usePagination / useRequest / useDict / usePolling / useFormValidate / useDebounce / usePermission / useExport / useImport / useUpload / useAutoDraft / useBackNavigation / useShiftWindow）
├── stores/                 # Pinia：user-store / permission-store / dict-store / message-center-store
├── utils/                  # request.ts（axios 封装）/ format-date / format-money / safe-redirect / field-errors / indexed-db
├── constants/              # app（本地存储 key）/ dict（19 类静态字典）/ permissions / validation
├── directives/             # v-permission
├── mocks/                  # 44 个 *-mock.ts + duty-data.ts
└── assets/                 # 静态资源
```

### 19.2 API 层 → Mock 层映射表

| shared/api/*-api.ts | mocks/*-mock.ts | 切真实状态 |
| --- | --- | --- |
| auth-api | auth-mock | ✓ 真实 |
| consultation-api | remote-consultation-mock | ✓ 会诊列表/统计/接单/开始/结束/转交/协调/过程意见/参与人/值班队列/入会链接/工作区 已切真实；详情/修改 适配中 |
| grassroots-consultation-api | grassroots-consultation-mock | ✗ 纯 mock |
| event-api / event-list-api | event-mock | ✓ 真实 |
| patient-mock / patient-detail-mock | patient-api / patient-detail-api | ✓ 真实 |
| dispatch-task-api / realtime-dispatch-mock | realtime-dispatch-api | ✓ 真实 |
| ambulance-api | ambulance-mock | ✓ 真实 |
| handover-mock | handover-api | ✓ 真实 |
| warning-* | warning-*-mock | ✗ 多数纯 mock |
| quality-* | quality-*-mock | ✗ 纯 mock |
| 其余 20+ *-api | 对应 *-mock | 依各业务域进度 |

### 19.3 本地存储白名单

仅以下 key 允许写入 localStorage / sessionStorage（见 `constants/app.ts`）：

| Key | 存储 | 用途 |
| --- | --- | --- |
| `token` | localStorage | JWT 令牌 |
| `sider-collapsed` | localStorage | 侧栏收起状态 |
| `remembered-account` | localStorage | 登录页「记住我」账号密码（JSON） |
| `app:version-reload-at` | sessionStorage | 版本巡检自动刷新防重入 |

**业务数据禁止落盘**（患者列表、会诊列表、事件列表等）。

### 19.4 命名规范

| 对象 | 规范 | 示例 |
| --- | --- | --- |
| 目录 | kebab-case | `emergency-dispatch/remote-consultation/` |
| Vue 组件文件 | PascalCase | `RemoteConsultationView.vue` |
| TS 工具文件 | kebab-case | `use-request.ts`、`format-date.ts` |
| composable 函数 | camelCase + use 前缀 | `useRequest`、`useDict` |
| Store | camelCase + Store 后缀 | `useUserStore` |
| Pinia Store 文件 | kebab-case + -store 后缀 | `user-store.ts` |
| 常量 | SCREAMING_SNAKE_CASE | `TOKEN_STORAGE_KEY` |

仓库内**禁止同名文件**（`pnpm check:filenames` 强制校验）。

### 19.5 跨层依赖规则

```
features（业务页面）
  │
  ├──→ composables/（通用组合式函数）
  ├──→ stores/（Pinia）
  ├──→ shared/ui（通用组件）
  ├──→ shared/types（通用类型）
  └──→ shared/api（唯一接口入口，组件禁止直连 mocks）
          │
          └──→ utils/request（axios 封装）
          └──→ mocks/*（仅 api 层可 import）
                    │
                    └──→ mock-delay.ts（统一延迟）
```

**禁止**：features 之间互相引用内部状态；组件直接 import `mocks/*`；反向依赖（utils → api → features）。跨页面通信走 Pinia Store。
