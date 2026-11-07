# Frontend Agent Handbook

> AI 编码助手在 `Front/` 目录下编写或修改任何代码前必读。
> 本文件是 `CLAUDE.md` 的详版手册，与 `CONTRIBUTING.md`、`docs/项目架构/10-业务模块结构与编码约束详细设计.md` 一并生效。
> 当与参考文件 `frontend-standards.md`（JavaScript 项目）冲突时，以本文件为准（本项目为 **Vue 3 + TypeScript**）。

---

## 1. 项目速览

| 项 | 值 |
|---|---|
| 技术栈 | Vue 3.5 + TypeScript 5.9 + Vite 8 + Element Plus 2 + Pinia 4 + ECharts 6 + Axios 1 + Three.js 0.186 |
| 包管理器 | pnpm 10（`packageManager` 字段强制） |
| Node 要求 | ≥ 20.19.0 |
| 类型检查 | `vue-tsc -b`（`build` 前置） |
| Lint 门禁 | `eslint --max-warnings 0`（**0 警告 0 错误，硬门禁**） |
| 提交前钩子 | husky + lint-staged（fix 后 prettier） |
| 文件名检查 | `pnpm check:filenames`（**全仓库禁止同名文件**） |
| 代码行数硬约束 | **单文件 ≤ 600 行**（不含注释空行可放宽至 650）；Pinia Store ≤ 200 行 |
| SCSS 约束 | 必须 `scoped`；覆写 Element Plus 用 `:deep()` 并注释理由 |

```bash
pnpm dev          # http://localhost:5173
pnpm check:filenames && pnpm lint:fix && pnpm build   # 提交前跑一次
```

---

## 2. Vue 单文件骨架（TypeScript · 顺序固定）

**硬约束：每个 `.vue` 文件第一行必须是职责注释**，说明这个文件干什么、属于哪个路由/模块，禁止空文件或无注释直接开 `<script>`。

```vue
<!-- 路由 /consultations · 远程会诊列表主页面 · tab 切换（待会诊 / 我的会诊 / 全部）+ 搜索筛选 + 表格操作 -->
<script setup lang="ts">
// ── 1. 外部依赖（Vue API 优先，第三方其次） ──
import { ref, computed, watch, onMounted } from 'vue'
import { ElMessage } from 'element-plus'

// ── 2. 类型（优先从 types/ 或 shared/types 导入，本文件私有类型放此处） ──
interface Props {
  id: string
  title?: string
}
type Emits = {
  (e: 'update', value: string): void
  (e: 'submit', payload: FormData): void
}

// ── 3. Props & Emits（defineProps 泛型接口，禁止运行时对象式声明） ──
const props = withDefaults(defineProps<Props>(), { title: '' })
const emit = defineEmits<Emits>()

// ── 4. Store / Composable（全局 Pinia Store → useXxxStore；公共 composable → @/composables） ──
// const userStore = useUserStore()
// const { loading, execute } = useRequest(fetchXxx)

// ── 5. 响应式数据 ──
const loading = ref(false)
const formData = ref({ name: '', age: 0 })

// ── 6. Computed ──
const isDisabled = computed(() => !formData.value.name || loading.value)

// ── 7. Watch ──
watch(() => props.id, (newVal) => {
  // ...
})

// ── 8. 生命周期 ──
onMounted(() => {
  // ...
})

// ── 9. 方法函数 ──
async function handleSubmit() {
  if (isDisabled.value) return
  loading.value = true
  try {
    emit('submit', formData.value)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <!-- 禁止复杂表达式（三元嵌套、??、链式兜底），一律抽为 computed -->
  <!-- 禁止在模板里硬编码字典映射（{1: '启用', 0: '禁用'}），走 useDict -->
</template>

<style scoped lang="scss">
/* 必须 scoped；确需全局用 :global() 并注释原因 */
/* 覆写 Element Plus 内部样式必须 :deep() 并注释理由 */
/* 颜色/字号/间距一律走 --color-* / --font-size-* / --spacing-*，禁止硬编码 */
</style>
```

### 模板禁忌

- ❌ `:disabled="!formData.name && !isEdit"`（复杂布尔） → ✅ 抽 computed
- ❌ `{{ record.status === 1 ? '启用' : record.status === 0 ? '禁用' : '未知' }}` → ✅ 字典 + computed
- ❌ 内联样式 `:style="{ color: record.amount > 0 ? '#22c55e' : '#ef4444' }"` → ✅ 语义色变量 + 类
- ✅ 内联样式仅限**脚本动态计算值**（如地图 marker 位置、动画参数），且必须注释原因

### 文件头注释格式

第一行必须是 `<!-- ... -->` 形式的 HTML 注释（Vue SFC 不支持文件级 JS doc），内容至少包含两项：

```
<!-- 路由 /consultations · 远程会诊列表主页面 · 顶部 tab 切换 + 搜索筛选 + 表格操作 -->
<!-- 模块 事件列表 · 只读详情弹窗 · 打开时自调 GET /events/{id} -->
<!-- 子组件 会诊专家追加弹窗 · 父组件 RemoteConsultationView.vue 调用 · Props: consultationId -->
```

| 项目 | 格式 | 必须 |
|---|---|---|
| 路由 | `路由 /xxx` 或 `模块 xxx` | ✅ |
| 职责 | 一句话说清干什么 | ✅ |
| 备注 | 子组件注明父组件、弹窗注明模式、页面注明入口 | 可选但推荐 |

---

## 3. 代码量与拆分策略

### 3.1 何时拆

| 单文件行数 | 处置 |
|---|---|
| ≤ 450 | 无需拆，但注意模块边界 |
| 450 – 600 | 评估拆分点；若为纯展示可保留 |
| > 600 | **必须拆**，提交前先处理 |

### 3.2 拆分优先级

1. **弹窗 → `components/XxxDialog.vue`**：一个页面同时含 ≥2 个弹窗，或 ≥1 弹窗 + ≥1 复杂表单 → **开发前**先定拆分方案
2. **查询表单 → `components/SearchForm.vue`**：搜索条件超过 4 个或含联动
3. **复杂表格 → `components/DataTable.vue`**：表格列 ≥6 或含 slot 定制
4. **重复 template 片段** → 子组件（数据同）或 `<slot>` 布局组件（骨架同内容不同）
5. **业务常量/字典/主题** → `constants/xxx-theme.ts` 或 `constants/xxx-options.ts`

### 3.3 slot 决策树

```
重复 HTML 的数据来源完全一样 → 拆普通子组件（封装死）
骨架一样但内容不一样         → 拆带 <slot> 的布局组件
只有局部不同（头/底/侧）     → 具名插槽 #footer 等
子组件数据要给父组件用       → 作用域插槽 <slot :row="data">
```

---

## 4. 目录模板与依赖方向（全项目最高约束）

### 4.1 统一目录模板

```
src/
├── app/                  # 框架层（启动、路由、布局、全局样式、版本巡检）
├── features/<业务域>/    # 业务模块，每个模块一套模板
│   └── <子模块>/
│       ├── XxxView.vue          # 页面入口（路由 component 唯一指向）
│       ├── components/          # 页面子组件（PascalCase.vue）
│       ├── composables/         # 模块私有逻辑（camelCase，use-xxx.ts 或 useXxx.ts）
│       ├── types/               # 模块类型定义
│       ├── constants/           # 模块静态配置/主题
│       └── utils/               # 模块纯函数（可选）
├── composables/          # 公共 composables（被 ≥2 个 feature 使用才准入）
├── constants/            # 全局常量（app / dict / permissions / validation）
├── directives/           # 全局指令（v-permission）
├── mocks/                # 演示数据（VITE_USE_MOCK=true 时走 mock）
├── shared/
│   ├── api/              # API 层（25 个 *-api.ts）
│   ├── ui/               # 跨 feature UI 组件
│   ├── types/            # 全局协议类型（PageResult / ApiEnvelope / DictOption...）
│   └── composables/      # 公共 composables（echarts 等）
├── stores/               # Pinia Store（4 个全局）
└── utils/                # 纯函数（request / format-date / format-money / indexed-db / field-errors...）
```

### 4.2 依赖方向（禁止反向）

```
features ──→ composables / stores / shared / constants / directives / utils
   │
   └──→ shared/api ──→ utils/request ──→ 后端 /api

禁止：
× shared / composables / stores 反向 import 任何 features
× feature A import feature B 的内部文件（跨 feature 只可经 shared 层或 Pinia）
× 页面绕过 shared/api 直接 import utils/request 发请求
```

### 4.3 命名规则

| 类型 | 格式 | 示例 |
|---|---|---|
| 目录 | kebab-case，统一复数 | `components/`, `realtime-dispatch/` |
| Vue 组件 | PascalCase.vue | `BedCard.vue`, `EventDetailDrawer.vue` |
| Composable | camelCase.ts，use 前缀 | `usePagination.ts`, `useRegisterForm.ts` |
| Store | camelCase.ts，后缀 `-store` | `dict-store.ts`, `permission-store.ts` |
| API | kebab-case.ts，后缀 `-api` | `event-api.ts`, `consultation-api.ts` |
| Mock | kebab-case.ts，后缀 `-mock` | `icu-mock.ts`, `warning-overview-mock.ts` |
| Constants | kebab-case.ts，功能描述 | `grassroots-consultation-theme.ts`, `register-options.ts` |
| Utils / Types | 对应目录下 kebab-case | `register-draft-storage.ts`, `five-centers.ts` |

全仓库**禁止同名文件**（跨目录也不行）。目录深度不超过 4 层。引用一律 `@/` 别名，不写连续 `../`。

---

## 5. AI 编码红线

| # | 禁止行为 | 说明 |
|---|---|---|
| 1 | 大范围重构无关代码 | 只改当前需求涉及的文件；修改范围超过 3 个 feature 时先停下说明 |
| 2 | 改动已有业务逻辑 | 不"顺手优化"关键判断；不改状态机流转；不改已通过 vue-tsc 的类型 |
| 3 | 删除业务注释 | 注释是知识载体；补注释优先于删注释 |
| 4 | 未经确认引入新依赖 | 新 npm 包必须先停下问用户；框架暂未 mitt，不要自行安装事件总线 |
| 5 | 伪造接口字段 | 字段只来自接口文档、后端实际返回，或 `shared/types` 已定义的协议 |
| 6 | Mock 字段当真实字段 | `src/mocks/` 里的字段不得扩散为 `shared/types` 正式类型；类型定义以接口文档为准 |
| 7 | 使用 `as any` / `@ts-ignore` | 类型错误要修类型定义或数据结构，不绕过检查 |
| 8 | 弹窗/Toast 堆叠 | 大屏（gis-map）禁 ElDialog/ElMessageBox/ElMessage 全局提示，改用面板内局部反馈 |
| 9 | 裸 setInterval | 轮询页面必须用 `usePolling`（统一管理间隔与页面隐藏暂停），禁止自己写 setInterval |
| 10 | localStorage 存结构化数据 | 白名单仅限：令牌、用户界面偏好（如侧栏展开状态）；业务数据用 IndexedDB |
| 11 | echarts 实例不 dispose | 经 `shared/composables/use-echarts.ts` 创建的实例必须在组件卸载 dispose |
| 12 | 接口返回失败不保留旧数据 | 请求失败时列表保留上一次数据，loading 态解除，表单按钮复位 |
| 13 | 全局注册组件未满足三条件 | 需 ≥5 页面使用、无硬编码业务字段、只通过 props/slots 通信，才进 main.ts |
| 14 | 事件总线（mitt） | 跨组件通信只走 props/emit → Pinia → provide/inject；provide 必须注释下游消费者 |

---

## 6. 接口层规范

### 6.1 唯一入口

所有页面**只经 `src/shared/api/*.ts`** 访问后端接口。禁止在组件内直接 `import { request } from '@/utils/request'` 发请求。

25 个 API 文件（与 feature 一一配套），具名导出：

```ts
// fetchXxx / createXxx / updateXxx / deleteXxx
export async function fetchEventListPage(params: PageQuery): Promise<ApiEnvelope<PageResult<EventItem>>> {
  // Mock 短路逻辑集中在此文件内部，后端就绪后只换这里
}
```

### 6.2 Mock 机制

- `VITE_USE_MOCK=true`（默认）时，API 函数内部调用 `src/mocks/*-mock.ts` 返回模拟数据
- 对接真实接口时，只改 API 文件内部实现，页面代码不动
- Mock 文件中**不得定义正式类型**；正式类型统一在 `features/<域>/types/` 或 `shared/types/`
- Mock 时间要动态化（如 `new Date(Date.now() - N * 60_000).toISOString()`），避免页面永远显示同一时间戳

#### 6.2.1 Mock 位置硬约束

| 阶段 | 允许的 mock 位置 | 禁止 |
|---|---|---|
| **开发中、接口未就绪** | `src/mocks/*-mock.ts` + 组件临时 mock（仅调试） | — |
| **接口已接入、shared/api 已有正式函数** | 只保留 `src/mocks/*-mock.ts`（api 层短路调用） | ❌ 组件内继续保留 `import { mockXxx } from '@/mocks/xxx'`、❌ 组件内自造假数组 `const list = [{...}, {...}]` |

**执行规则**：当某个接口已接入 `shared/api/*.ts`（不管此时 VITE_USE_MOCK 是 true 还是 false），**当前 .vue 文件内所有调用该接口的 mock 必须立即清除**：

- 删 `import { mockXxx } from '@/mocks/xxx'` 这类 import 行
- 删调 mock 的代码块（`const data = mockConsultationList()` → 换成 `const { execute } = useRequest(fetchConsultationList)`）
- 删组件里自己造的假数据常量
- 重新跑 `vue-tsc -b` 确认无残留

**为什么**：组件内 mock 与 api 层 mock 会造成数据口径不一致（一个返回数组、一个返回 ApiEnvelope），后端切换真实接口时组件还在吃 mock，用户会看到"列表加载不出来"。mock 只允许存在于 api 层和 `src/mocks/`，不能下沉到组件。

### 6.3 协议标准

```ts
// shared/types 已定义，直接 import
interface PageQuery { pageNum: number; pageSize: number }
interface PageResult<T> { list: T[]; total: number }
interface ApiEnvelope<T> { code: number; message: string; data: T }  // code=0 成功
```

### 6.4 响应错误处理（请求层已封装）

| 错误码 | 页面侧表现 |
|---|---|
| 422 | 不弹全局提示，`getFieldErrors(error)` 映射到 el-form 字段提示 |
| 401 | 令牌失效 → 自动清除会话 → 跳转登录 |
| 403 | `ElMessage` 提示"暂无该功能权限" |
| 404 | 详情页面引导返回列表 |
| 429 / 5xx / 网络失败 | 请求层统一 `showActionError` 兜底，列表保留旧数据 |

---

## 7. 状态管理

### 7.1 全局 Store（4 个 Pinia Store，`src/stores/`）

| Store | 职责 |
|---|---|
| `user-store` | 当前会话用户、令牌、退出登录 |
| `permission-store` | 权限码集合、路由守卫判断 |
| `dict-store` | 字典选项缓存（页面启动时写入） |
| `message-center-store` | 消息未读数（实时更新） |

### 7.2 Pinia 使用规范

- Store 文件 ≤ 200 行；按业务域拆分，禁止单一巨型 Store
- Actions 禁止直接操作 DOM 或路由跳转（组件层处理）
- 跨模块只通过公共 Store / 统一服务层通信，**禁止直接 import 另一模块的响应式变量去改**

### 7.3 跨组件通信决策树

```
父子  → props 向下，emit 向上（子组件不直接改 props）
兄弟同页 → Pinia Store
跨页面 → Pinia Store
跨层级、只服务一棵组件树 → provide / inject（必须在 provide 处注释下游消费者文件）
全局会话/权限/字典 → Pinia
事件总线 mitt → 禁止（未装且不需要）
```

provide 注释范例：

```ts
// ── 跨层级通信 Provide ──
// ⚠️ 下游消费者（Injector）：
// 1. features/county-critical-care/bed-overview/components/BedMonitorDetailDialog.vue
// 2. features/county-critical-care/critical-care/components/BedCard.vue
// 删除或重命名前必须同步更新上述文件！
provide('userInfo', userInfo)
```

---

## 8. 样式与设计 Token

### 8.1 两套设计体系

本项目**同时存在两套独立的设计令牌体系**，按页面场景选用：

| 场景 | 令牌来源 | 入口文件 | 主题 |
|---|---|---|---|
| 常规后台页面（除 GIS 大屏） | `src/app/styles/colors.scss` + `design-tokens.scss` | 自动全局注入 | 医疗青绿 + Slate 灰 |
| GIS 监控大屏（`/gis-map`） | `GisMapView.vue` `.gis-page` 作用域内 CSS 变量 | 页面局部覆盖 | 深海军蓝暗色 + 青蓝发光 + 玻璃拟态 |

### 8.2 常规后台 Token 使用

**只用语义变量，禁止硬编码色值**：

```scss
// ✅ 正确使用
.btn-primary {
  background-color: var(--color-primary);
  border-radius: var(--border-radius-base);
  padding: var(--spacing-sm) var(--spacing-md);
  font-size: var(--font-size-base);
}

// ❌ 禁止
.btn-primary {
  background: #14b8a6;
  border-radius: 6px;
  padding: 8px 12px;
}
```

常用 Token 速查：

| 类别 | 常用变量 |
|---|---|
| 品牌色 | `--color-primary`（青绿主色）、`--color-primary-hover`、`--color-primary-soft` |
| 状态色 | `--color-success` / `--color-success-bg`、`--color-warning` / `--color-warning-bg`、`--color-danger` / `--color-danger-bg` |
| 文字 | `--color-text`、`--color-text-secondary`、`--color-text-placeholder` |
| 背景 | `--color-bg-page`、`--color-bg-container`、`--color-bg-muted` |
| 边框 | `--color-border`、`--color-border-strong` |
| 尺寸 | `--font-size-xs/sm/base/lg/xl`、`--spacing-xs/sm/md/lg/xl` |
| 阴影 | `--shadow-sm`、`--shadow-base`、`--shadow-lg` |

### 8.3 Element Plus 主题覆盖

Element Plus 主色/圆角已在 `colors.scss` 末尾统一映射（`--el-color-primary`、`--el-border-radius-base` 等），**禁止在业务组件里局部覆盖 EP 内部变量**。

### 8.4 GIS 大屏特殊 Token

监控大屏页面（`features/gis-map/`）在根节点 `.gis-page` 下自行声明作用域 CSS 变量（如 `--gis-bg-mid`、`--gis-cyan`、`--gis-side-w`），**不与全局体系混用**。新增大屏组件的样式必须在这个作用域内。

### 8.5 布局与视口高度策略

```scss
// 页面容器：顶栏 56px + main 上下留白 16×2
.page {
  display: flex;
  flex-direction: column;
  min-height: calc(100vh - 56px - 32px);
}

// 纵向堆叠容器的剩余区
.layout {
  display: flex;
  flex: 1;
  min-height: 0;  // 关键：让 flex 子项正确收缩
}

// 表格/列表区域：定高滚动，禁止整页滚动
.table-wrap {
  flex: 1;
  min-height: 0;
  overflow: auto;
}
```

### 8.6 样式禁忌

- ❌ 内联样式 `style="background: red"` —— 仅限脚本动态值 + 注释原因
- ❌ 硬编码 `#fff`、`14px`、`1rem` —— 必须走 Token
- ❌ 组件里写 `:deep(.el-table__header)` 但不注释覆盖理由
- ❌ 全局样式无 `scoped`
- ❌ `!important` —— 评估后必须加注释说明优先级理由

---

## 9. 字典与格式化

### 9.1 字典集中维护

全项目字典**唯一来源**是 `src/constants/dict.ts`：

```ts
// 禁止在组件里重复定义 {1: '启用', 0: '禁用'}
export const AMBULANCE_STATUS = {
  DISPATCHED: { label: '已派车', tone: 'info' },
  ON_WAY: { label: '前往中', tone: 'primary' },
  ON_SCENE: { label: '现场', tone: 'warning' },
  COMPLETED: { label: '已完成', tone: 'success' },
} as const
```

### 9.2 字典显示只经 useDict

```ts
import { useDict } from '@/composables/useDict'
const { label, tone } = useDict(AMBULANCE_STATUS, record.status)
```

### 9.3 格式化只经统一函数

```ts
import { formatDate, formatMoney } from '@/utils'
// 禁止手写 record.createdAt.substring(0, 10)
// 禁止手写 Number(record.amount).toFixed(2)
```

---

## 10. 公共 Composables 速查

`src/composables/` 提供了 14 个通用逻辑钩子，优先使用：

| Composable | 职责 |
|---|---|
| `usePagination()` | 只管页码/条数（currentPage / pageSize / total） |
| `useTable()` | 列表页完整状态机（loading + list + pagination + searchForm + reset） |
| `useRequest()` | 通用 loading/data/error 管理 |
| `usePolling()` | 轮询（统一间隔、页面隐藏自动暂停） |
| `useDict()` | 字典标签/色调转换 |
| `useDebounce()` | 防抖 300ms（输入类搜索） |
| `useFormValidate()` | 表单校验 + 422 字段错误映射 |
| `usePermission()` + `v-permission` 指令 | 权限判断 |
| `useUpload()` / `useImport()` / `useExport()` | 文件传输（注意 onUnmounted 清理 URL 对象） |
| `useAutoDraft()` | 草稿自动保存（IndexedDB） |
| `useBackNavigation()` | 详情页返回列表（配合 meta.back） |
| `useShiftWindow()` | 交班周期切换 |

**准入规则**：被 ≥2 个 feature 使用才进全局 `composables/`；单 feature 私有逻辑放模块内 `composables/` 目录。

---

## 11. 轮询与大屏特殊处理

### 11.1 轮询规范

- 必须用 `usePolling(fn, interval)` —— 统一管理 `visibilitychange` 暂停/恢复
- 禁止裸 `setInterval`
- 轮询函数**失败时保留上一次数据**，不整页清空
- 多接口并发轮询建议 `Promise.allSettled`（而非 `Promise.all`），避免一个失败全部停

### 11.2 大屏（监控大屏 / GIS / 实时调度）约束

| 约束 | 理由 |
|---|---|
| **禁弹窗** `ElDialog` / `ElMessageBox` / `ElMessage` | 全屏展示模式下弹窗打断沉浸感 |
| **禁全局 Toast** | 改用面板内局部反馈、状态条、闪烁提示 |
| **轮询间隔统一 5s** | 大屏数据密度高，避免每帧都抖 |
| **地图/图表组件懒加载** | `defineAsyncComponent` + `defineAsyncComponent` 只在大屏路由内加载 |
| **GIS 大屏 overflow 裁切陷阱** | 栏容器 `overflow-y: auto` 会强制 `overflow-x: auto`，导致位移出的面板被裁切；聚焦时必须临时加 `overflow: visible` 类 |
| **reduced-motion 降级** | 动效/过渡必须包 `@media (prefers-reduced-motion: reduce)` |

---

## 12. Mock 说明

`src/mocks/*-mock.ts` 提供 Vite dev 阶段演示数据。接入真实后端时：

1. **不改 Mock 文件**，只改 `src/shared/api/*.ts` 内部实现
2. Mock 文件中的类型定义**不能扩散**到 `shared/types/`；正式类型以接口文档为准
3. Mock 时间戳要动态化：`new Date(Date.now() - offset).toISOString()`
4. Mock 中引用的辅助函数（如 `minutesAgoText`）需保证在 mock 文件内自包含

---

## 13. 调试与验证命令

```bash
# 启动 dev server
pnpm dev

# 检查类型（构建门禁）
pnpm build
# 等价于：vue-tsc -b && vite build

# Lint 全量检查（0 警告 0 错误）
pnpm lint

# Lint 自动修复 + Prettier
pnpm lint:fix && pnpm format

# 文件名重复检查
pnpm check:filenames

# 跑单元测试
pnpm test
```

**提交前必须跑**：`pnpm check:filenames && pnpm lint:fix && pnpm build`

---

## 14. 关键文档索引

| 文档 | 路径 | 用途 |
|---|---|---|
| 极简编码约束 | `CLAUDE.md` | AI/开发者快速读取的 14 条硬约束 |
| 协作约定 | `CONTRIBUTING.md` | 命名、SFC 顺序、接口规范、提交格式 |
| 架构总览 | `docs/architecture.md` | 模块关系、通信方案、启动顺序 |
| 业务模块详细设计 | `docs/项目架构/10-业务模块结构与编码约束详细设计.md` | feature 模板、依赖方向、CRUD 流程、异常处理 |
| 样式指南 | `docs/style-guide.md` | 布局尺寸、设计 Token、视口高度策略 |
| API 约定 | `docs/api.md` | 响应结构、错误码处理、分页参数 |
| 组件指南 | `docs/components.md` | 可复用组件清单、升级条件 |
| Composables 指南 | `docs/COMPOSABLES_GUIDE.md` | 14 个 composable 的 API 说明 |
| 详细设计全集 | `docs/项目架构/00-详细设计总览.md` → `11-*` | 11 篇系统化设计文档 |
| 配色系统 | `src/app/styles/colors.scss` | 所有语义色 Token（注释详尽） |
| 尺寸 Token | `src/app/styles/design-tokens.scss` | 字号/间距/圆角/阴影/布局 |

---

## 15. AI 工作流建议（推荐阅读顺序）

**接到需求后，写代码前**：

1. ✅ 读本 `AGENTS.md`（当前文件）
2. ✅ 读 `CLAUDE.md` 极简版，记住 14 条红线
3. ✅ 读 `docs/项目架构/10-业务模块结构与编码约束详细设计.md` 了解 feature 模板
4. ✅ 定位对应 feature 的 `types/` 和 `shared/api/` 文件，**以现有类型定义为准**
5. ✅ 如果是新模块，先建目录 + types + api 文件 + mock + 路由 + 导航，再写 View 组件
6. ✅ 写组件时先搭骨架（9 段顺序），再填逻辑，再填模板
7. ✅ 完成后先跑 `pnpm build` 过类型检查，再 `pnpm lint` 过风格检查
8. ✅ 超过 600 行立即评估拆分点

---

## 16. 每日前端变更记录 · 自动生成

### 16.1 概述

系统在每个自然日自动生成一份「前端开发变更与复盘记录」，输出到 `docs/每日检查/`，作为团队开发过程沉淀。

### 16.2 文件清单

| 文件 | 路径 | 职责 |
|---|---|---|
| 配置 | `scripts/daily-log.config.json` | 触发时间/输出路径/重试策略/仓库标识 |
| 核心脚本 | `scripts/generate-daily-log.mjs` | 扫描 git 变更 → 填充模板 → 写文件 + 日志 |
| 模板 | `docs/每日检查/TEMPLATE.md` | 统一结构骨架 |
| 每日记录 | `docs/每日检查/YYYY-MM-DD 前端开发变更与复盘记录.md` | 实际产出（每日一个，不覆盖） |
| 日志 | `scripts/logs/daily-log-YYYY-MM-DD.log` | 每次生成的执行日志（含重试/异常详情） |
| 注册脚本 | `scripts/register-daily-schedule.ps1` | 注册 Windows 任务计划 |
| 取消脚本 | `scripts/unregister-daily-schedule.ps1` | 取消注册 |

### 16.3 手动触发

```bash
# 生成今日
pnpm daily-log
node scripts/generate-daily-log.mjs

# 生成指定日期（用于补漏）
node scripts/generate-daily-log.mjs --date 2026-11-04
```

### 16.4 自动触发配置

```powershell
# 预览注册配置（不实际创建）
pnpm daily-log:schedule -- -Preview

# 按配置文件中的时间（默认 08:30）注册
pnpm daily-log:schedule

# 覆盖触发时间
pnpm daily-log:schedule -- -Time "09:00"

# 取消注册
pnpm daily-log:unschedule

# 立即手动跑一次任务计划（测试用）
schtasks /run /TN "ECCIS-Frontend-Daily-Log"
```

> **注意**：注册任务需要**管理员权限**（Windows 任务计划要求）。以管理员身份打开 PowerShell 后执行上述命令。

### 16.5 配置项详解

编辑 `scripts/daily-log.config.json`：

| 配置项 | 默认值 | 说明 |
|---|---|---|
| `enabled` | `true` | 开关（脚本级） |
| `schedule.triggerTime` | `"08:30"` | 每日触发时间（24h 制 HH:mm） |
| `output.dir` | `"docs/每日检查"` | 输出目录（相对仓库根） |
| `output.fileNamePattern` | `"YYYY-MM-DD 前端开发变更与复盘记录.md"` | 文件名模板（YYYY-MM-DD 自动替换） |
| `output.templatePath` | `"docs/每日检查/TEMPLATE.md"` | 模板路径 |
| `repo.owner` / `repo.name` | `yds-medical` / `eccis-platform` | 写入文档头部的仓库标识 |
| `repo.path` | `"Front/"` | 子路径标识 |
| `retry.maxAttempts` | `3` | 失败重试次数 |
| `retry.intervalMs` | `3000` | 重试间隔（毫秒） |
| `logs.dir` | `"scripts/logs"` | 执行日志目录 |
| `contentRules.gitSinceDays` | `1` | Git 变更扫描范围（N 天内 commit） |
| `contentRules.includeUncommitted` | `true` | 是否包含未提交变更 |

### 16.6 可靠性保障

| 机制 | 说明 |
|---|---|
| **重试 3 次** | 扫描/填充/写入各步骤独立重试，间隔 3 秒 |
| **完整执行日志** | 每次生成的 `scripts/logs/daily-log-*.log` 记录 INFO/WARN/ERROR 时间线 |
| **日期命名不覆盖** | `YYYY-MM-DD` 嵌入文件名，天然避免历史文件冲突 |
| **任务计划日志** | Windows 任务计划自带历史记录（`schtasks /query /TN <name> /V`） |
| **异常退出码** | 脚本失败 exit code 1，任务计划可配置"失败时告警" |

### 16.7 模板模块

生成的文档包含以下结构（详见 `docs/每日检查/TEMPLATE.md`）：

```
仓库标识（github.com/owner/repo）
📋 今日修改文件清单（git 自动扫描）
💡 代码复盘要点
  ├─ 🐛 技术问题与 Bug 修复（手动填写）
  ├─ ♻️ 代码优化点（手动填写）
  ├─ 📝 技术债（自动回填 + 手动补充）
  └─ 🔬 学习发现（可选）
✅ 今日门禁状态（自动检测 .vue/.ts 变更）
📅 明日计划（可选）
🔗 关联链接（可选）
📊 今日统计（自动计算变更文件数）
```

### 16.8 AI 协作须知

- AI 每日工作结束时可主动执行 `pnpm daily-log` 更新当日记录
- 如果 AI 已完成当日开发但任务计划还未触发（例如下午开发、次日早上 08:30 生成），无需手动触发
- 模板中的**手动填写区域**（Bug 修复、优化点、技术债补充）需要开发者/AI 人工填充，脚本只自动扫 git 变更和回填已知技术债
- 如果生成失败（exit code 1），先看 `scripts/logs/daily-log-*.log` 排查，再决定是否手动重试 `node scripts/generate-daily-log.mjs`

---

## 17. AI 回复固定标识

**规则**：当 AI 已**完整读取并处理**本 `AGENTS.md` 的全部上下文内容后，在最终回复用户的正文结尾处，统一追加固定标识字：`呱`。

### 17.1 触发条件（全部满足才添加）

| # | 条件 |
|---|---|
| 1 | 本次任务已完整读取本文件**全部章节**（第 1 – 17 节），而非仅按关键词检索片段 |
| 2 | 回复内容为面向用户的最终正文（不含工具调用的中间输出） |
| 3 | 回复主体已完成，无待追问、无中断说明 |

### 17.2 禁止场景（不得添加）

| 场景 | 说明 |
|---|---|
| 仅 Grep / 局部 Read 命中了本文件个别段落 | 属于"部分读取"，未完成全文处理 |
| 纯闲聊、纯事实问答，未涉及本仓库代码或规范 | 未进入 AGENTS 上下文处理流程 |
| 未读取本文件即直接作答 | 未满足条件 1 |
| 回复中途被打断或需要用户补充信息 | 非最终正文 |

### 17.3 书写规范

- 位置：回复正文的**最末尾**，独立成行
- 数量：**有且仅有一个**，禁止重复、禁止在开头或段中插入
- 形式：单独一个「呱」字，不包裹方括号、不加标点、不加解释
- 流畅性：作为独立尾行呈现，不打断正文语义与排版

### 17.4 自检清单

回复前自查：

- [ ] 本次是否完整读取了第 1 – 17 节全部内容？
- [ ] 结尾是否已有且仅有一个「呱」？
- [ ] 是否误加在中间段落或加了多次？

以上三项全部为「是」才可发送。
