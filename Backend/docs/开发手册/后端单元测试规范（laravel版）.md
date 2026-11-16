# 后端单元测试规范（laravel版）

> **核心目标：测试数据与真实业务数据 100% 隔离**
> 每个接口完成开发后，必须配套编写覆盖各种条件的测试用例，确保接口在正常、异常、边界、权限等各类条件下行为正确。
> 本文件为详细规范，概要条目同步收录于 `后端代码开发规则手册（laravel版）.md` 与 `开发手册.md`。

---

## 一、硬性红线：禁止使用真实数据库进行测试（最高优先级）

### 1.1 绝对禁止

| # | 禁止事项 | 说明 |
|---|----------|------|
| 1 | 禁止在 `.env`（开发/生产实际使用）指向的数据库上运行任何测试 | 包括 `phpunit`、`artisan test` 的所有执行方式 |
| 2 | 禁止测试连接四要素从 `.env` 继承并指向同一实例 | 四要素指 `DB_HOST / DB_PORT / DB_USERNAME / DB_PASSWORD`；仅覆盖 `DB_DATABASE` 视为违规 |
| 3 | 禁止测试写真实业务表 | 禁止 `DB::` 操作真实库、禁止 Seeder 向真实库填充业务数据 |
| 4 | 禁止在共享测试库使用 `RefreshDatabase` | 本项目库结构由建表脚本维护，迁移只覆盖少量表；`migrate:fresh` 会删掉其余表。统一使用 `DatabaseTransactions` |

### 1.2 强制方案（测试环境隔离）

| 项 | 要求 |
|----|------|
| 测试连接配置 | 必须创建独立 `Backend/.env.testing`，**完整**定义 `DB_CONNECTION / DB_HOST / DB_PORT / DB_DATABASE / DB_USERNAME / DB_PASSWORD`；数据库名使用独立测试库（当前为 `critical_care_test`），库名须包含 `test` 且不得与任何业务库同名 |
| 连接生效 | 运行测试时自动加载 `.env.testing`（Laravel 测试优先读取该文件）；未提供 `.env.testing` 时禁止运行测试 |
| 库结构 | 由 `docs/数据库设计/建表脚本V0.2` 的 SQL 脚本维护，测试库由 DBA 按脚本准备；测试统一使用 `DatabaseTransactions`，不重建库。`RefreshDatabase` 仅在 `sqlite :memory:` 且迁移完整可用时使用 |
| 数据清理 | 每个用例结束自动回滚，保证用例间无依赖、可重复执行 |
| 并发安全 | 多分支 / 多人同时跑测试时使用独立测试库（如 `critical_care_test_feature`、`critical_care_test_xxx`），互不干扰 |

### 1.3 护城河（兜底开关，防误连真实库）

在 `tests/TestCase.php` 的 `setUp()` 中强制校验，**只要判定当前连接指向真实业务库，立即抛异常拒绝运行**：

```
1. 读取 config('database.default') 对应连接的库名（测试生效后的库名）
2. 读取 .env 中的真实业务库名 DB_DATABASE，加入黑名单
3. 若两者相等 → throw \RuntimeException('禁止在真实数据库上运行测试')
4. 若 config('app.env') !== 'testing' → 同样拒绝运行
5. 库名必须包含 `test`，否则拒绝运行（内存库 `:memory:` 视为天然隔离，放行）
```

> 作用：即使 `phpunit.xml` 或环境配置被误改，也不会误伤真实数据。

---

## 二、测试分类

| 类型 | 目录 | 说明 |
|------|------|------|
| 单元测试 | `tests/Unit` | 不触数据库的纯业务逻辑（Service 纯函数、算法、常量、工具类），使用 Mock / Stub 隔离依赖 |
| 功能测试（Feature） | `tests/Feature` | HTTP 接口全链路测试（请求 → 校验 → Service → 隔离库 → 响应），是接口交付的**必备**部分 |

---

## 三、每个接口完成后必须编写测试用例

接口开发完成、联调前，必须为该接口涉及的**全部场景**补充测试。覆盖清单如下：

### 3.1 认证与权限

- [ ] 未登录访问 → 401 `{code:20001, success:false}`
- [ ] token 失效 / 缺失 / 伪造 → 401
- [ ] 越权访问非当前用户数据 → 禁止返回（数据权限隔离正确）
- [ ] 页面级权限码校验：系统配置类接口必须覆盖「无权限 403 / 有权限放行 / ADMIN 兜底」；功能测试操作人统一用 `actingAsAdmin()`

### 3.2 参数校验（FormRequest）

- [ ] 每个必填项缺失 → 422，断言错误字段
- [ ] 必填项传空字符串 / `null` → 422
- [ ] 类型错误（如传字符串给整型）→ 422
- [ ] 格式错误（如非法日期、超长文本）→ 422
- [ ] 边界值（长度上限、数值上下限、pageSize 上限）→ 按规则处理
- [ ] 枚举 / 固定取值传非法值 → 422

### 3.3 业务规则（正常 + 异常分支）

- [ ] 正常流程 → 200 `{code:0, success:true, msg}`，断言关键 `data.` 字段
- [ ] 资源不存在 → 404 / 422，断言 `msg`
- [ ] 重复 / 唯一性冲突 → 对应错误码，断言 `msg`
- [ ] 状态非法流转 → 对应错误码，禁止落库
- [ ] 级联 / 关联数据操作 → 断言关联表联动结果

### 3.4 列表与分页

- [ ] 默认分页（page=1）、指定 page / pageSize
- [ ] 每个过滤条件独立生效 + 组合生效
- [ ] 排序稳定
- [ ] 软删除数据不出现、`total` 正确
- [ ] 数据权限：只能看到当前用户有权访问的数据

### 3.5 写操作落库校验

- [ ] 新增 / 更新成功后用 `assertDatabaseHas` 验证落库字段
- [ ] 删除后用 `assertDatabaseMissing` 验证
- [ ] 事务失败时**无脏数据残留**（回滚正确）

> 各类场景下应同时覆盖：**成功路径**、**失败路径**、**边界条件**、**权限约束**，缺一不可。

---

## 四、测试代码规范

### 4.1 命名

- 文件：`tests/Feature/{Module}/{接口功能}Test.php`
  - 如 `tests/Feature/Customers/MyCustomerListTest.php`
- 文件内方法：`test_场景_期望描述`（小写下划线）
  - 如 `test_create_without_status_returns_422`
- 一个接口拆一个测试文件，全部用例放同一文件，便于 `--filter` 定位

### 4.2 固定写法

- 统一 `use DatabaseTransactions;`（共享测试库禁止 `RefreshDatabase`）
- 登录辅助方法统一封装（复用现有 `loginAndGetToken()` 模式），提升后抽取到 `TestCase` 公共方法避免重复
- 受保护接口统一 `withHeader('Authorization', 'Bearer '.$token)` 访问

### 4.3 断言要求

- 必须断言响应统一结构：`code` / `success` / `msg` / `data`
- 关键业务字段用 `assertJsonPath` 精断言，不用整串 `assertExactJson` 硬编码易变字段
- 写库操作必须补 `assertDatabaseHas` / `assertDatabaseMissing`

### 4.4 禁止事项

- 禁止测试依赖执行顺序 / 共享可变全局状态
- 禁止只写"成功路径"单用例；异常、边界用例必须补齐
- 禁止 `sleep()`、真实网络请求、真实第三方接口调用（用 `Http::fake()` 或 Mock）
- 禁止在测试内断言 `Log::` 敏感信息
- 禁止测试连真实数据库（见第一部分红线）

---

## 五、运行命令

| 命令 | 用途 |
|------|------|
| `php artisan test` | 跑全部测试（自动使用 `.env.testing` 隔离库） |
| `php artisan test --filter XxxTest` | 跑指定测试文件 |
| `php artisan test --testsuite=Feature` | 只跑功能测试 |

> 上线 / 提交前必须保证 `php artisan test` 全绿；新增接口未补测试不得视为完成开发。

**本地无 PostgreSQL 实例时的运行方式**（护城河允许放行内存库）：

```bash
# PowerShell
$env:DB_CONNECTION='sqlite'; $env:DB_DATABASE=':memory:'; php artisan test
```

> `.env.testing` 指向远程 PostgreSQL 的独立测试库 `critical_care_test`（同一实例 `62.234.128.72:5432`，与业务库同账号但不同库）；该实例不可达或账号无权限时用上面的内存库命令跑，不要为此改动 `.env.testing` 指向业务库。

---

## 六、测试环境落地状态（2026-11-02）

以下 4 步**已完成**，后续不得回退：

1. `Backend/.env.testing` 已创建，`DB_*` 四项齐全，库名为独立测试库 `critical_care_test`。
2. `phpunit.xml` 已不覆盖 `DB_DATABASE`，改由 `.env.testing` 提供完整连接。
3. `tests/TestCase.php::setUp()` 已内置"护城河"校验：`app.env !== testing`、库名不含 `test`、与 `.env` 业务库同名，任一命中即抛异常拒绝运行。
4. 内存库（`:memory:`）天然隔离，护城河放行。

> 新增校验逻辑时保持护城河在前、测试在后，不要把 `guardAgainstBusinessDatabase()` 移到 `parent::setUp()` 之后。
>
> `.env.testing` 指向远程独立测试库 `critical_care_test`；该库不可达或账号无权限时用第五节的内存库命令跑测试，不要为了跑通而改 `.env.testing` 指向业务库。
>
> **权限依赖**：测试库 owner 为 `cc_test`，`critical_care` 账号需具备该库的 `CONNECT` 权限以及 `public` schema 的 `CREATE`/`USAGE` 权限，否则迁移会在建表阶段报 `permission denied for schema public`。缺权限时由 DBA 执行：
>
> ```sql
> GRANT CONNECT ON DATABASE critical_care_test TO critical_care;
> \c critical_care_test
> GRANT USAGE, CREATE ON SCHEMA public TO critical_care;
> ```

---

## 七、回归用例纪律

1. **修 bug 必须补一条回归用例**，防止同名问题复发。
2. 回归用例命名：`test_reg_场景_期望`，放在对应接口测试文件内。
3. 回归用例随修复 PR 一起提交，不单独攒到后面补。
4. 回归用例必须能在修复前复现问题、修复后通过；只写「修复后能过」的用例不算回归。
5. 契约变更后，已写测试必须同步更新（见 `研发流程与协作规范.md` 第七节）。

---

## 八、测试质量与门禁口径

本项目正式基线明确**不设容易被刷数字的全局覆盖率硬门槛**，按业务风险强制测试：

- 每个新业务规则：正常路径 + 关键拒绝路径；
- 每个正式状态迁移：合法、非法、`state_version` 冲突；
- 每个写接口：成功 + 权限拒绝 + 参数/前置条件错误；
- 每个幂等入口：重复请求不得重复副作用；
- 核心唯一约束、并发、跨县授权、Inbox/Outbox、AI 降级按基线要求覆盖。

若某模块后续接入覆盖率统计，可参考行覆盖率 **80%**、资金/交易类 **85%** 作为模块目标，但不得替代上述风险场景，也不得为凑数字堆无关用例。

门禁纪律：

- 测试与代码同 PR 提交，禁止「代码先合、测试后补」；
- 覆盖率不达标（启用统计后）→ 先补关键分支，不允许删测试或改弱断言；
- 测试失败先定位根因：是代码 bug 还是测试过时，不要改测试掩盖问题；
- 禁止为过门禁使用 `--no-verify` 或跳过测试组。