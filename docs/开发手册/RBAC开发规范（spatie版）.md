# RBAC 开发规范（spatie/laravel-permission 版）

> 版本：V1.0（2026-11-01）
> 适用范围：后端全部涉及角色 / 页面权限 / 数据权限的开发
> 关联文档：《功能清单汇总.xlsx · 公共与系统支撑》《华西项目-数据库表结构V0.2.xlsx · 系统与权限域》《后端代码开发规则手册（laravel版）》
>
> ⚠️ **当前暂缓实施（2026-11-02）**：权限规则（角色划分、页面权限码、菜单可见范围、数据权限维度）尚未确定，本阶段不引入 RBAC 框架、不建权限表、不接权限中间件。本文档仅作后续参考，落地时机与做法见 `agent.md` 第二节「RBAC 暂缓（强制）」。

## 一、选型结论与总体原则

角色权限统一采用 **spatie/laravel-permission（v6，Laravel 10 对应版本）**，不在项目内手写 RBAC 中间件。

本系统权限模型只有两层，必须始终遵守：

1. **只做页面级授权，不做按钮级权限**（功能清单决议）。
2. **权限一律经角色继承，用户不直接挂权限**：`sys_user → sys_user_role → sys_role → sys_role_page → sys_permission_page`，不存在 `用户 → 权限` 的直挂路径。

由此推出数据库设计为 **4 张表**（比 spatie 默认结构少一张 `model_has_permissions`），表名与字段沿用项目 `sys_` 前缀规范。

数据权限（机构 / 科室 / 中心维度的行级隔离）**不属于** spatie 的职责范围，见第九章，同样不做冗余设计。

## 二、数据库表结构（4 表）

### 2.1 表清单

| 表名 | 中文名 | 字段数 | 说明 |
|---|---|---|---|
| sys_role | 角色 | 12 | 角色主表，预置 5 个种子角色 |
| sys_user_role | 用户角色关联 | 3 | spatie model_has_roles 结构，无自增 id |
| sys_permission_page | 页面权限目录 | 10 | spatie permissions 结构，种子固定只读 |
| sys_role_page | 角色页面权限 | 2 | spatie role_has_permissions 结构，无自增 id |

**不建 `model_has_permissions`**（spatie 默认 5 表中唯一省掉的一张）：本系统权限只经角色继承，该表恒为空；省掉它由 User 模型覆写 `hasPermissionTo` 保证安全（见 3.3），任何直挂调用会显式失效而不是悄悄绕过。

### 2.2 字段明细

**sys_role（角色）**

| 字段 | 类型 | 空 | 默认 | 说明 |
|---|---|---|---|---|
| id | bigint | N | | PK |
| name | varchar(64) | N | | **角色编码**（spatie 角色标识）：ADMIN / DISPATCHER / EMERGENCY_DOCTOR / RECEIVE_DOCTOR / NURSE |
| display_name | varchar(64) | N | | 角色名称，展示用 |
| description | varchar(255) | Y | | 角色说明 |
| sort_no | int | N | 0 | 排序 |
| status | varchar(16) | N | ENABLED | ENABLED / DISABLED |
| guard_name | varchar(32) | N | api | spatie 认证守护名，全系统固定 api |
| created_at / created_by / updated_at / updated_by / deleted_at | | | | 通用审计字段 |

**sys_user_role（用户角色关联，spatie model_has_roles）**

| 字段 | 类型 | 空 | 默认 | 说明 |
|---|---|---|---|---|
| user_id | bigint | N | | FK→sys_user.id，级联删除；spatie 多态键 |
| model_type | varchar(100) | N | user | spatie 多态类型，经 morph map 注册后恒为 `user` |
| role_id | bigint | N | | FK→sys_role.id，级联删除 |

**sys_permission_page（页面权限目录，spatie permissions）**

| 字段 | 类型 | 空 | 默认 | 说明 |
|---|---|---|---|---|
| id | bigint | N | | PK |
| name | varchar(64) | N | | **页面权限码**（spatie 权限标识）：`模块:页面`，如 `dispatch:realtime`、`system:video` |
| display_name | varchar(64) | N | | 页面名称 |
| module | varchar(32) | N | | 一级模块 dispatch / warning / quality / patient / bed / system（与权限码前缀一致，见 05 文档 4.5.1） |
| route_path | varchar(200) | Y | | 前端路由，便于菜单渲染 |
| sort_no | int | N | 0 | 排序 |
| visible | bool | N | true | 是否在菜单展示 |
| guard_name | varchar(32) | N | api | 全系统固定 api |
| created_at / updated_at | timestamptz | N | now() | |

**sys_role_page（角色页面权限，spatie role_has_permissions）**

| 字段 | 类型 | 空 | 说明 |
|---|---|---|---|
| permission_id | bigint | N | FK→sys_permission_page.id，级联删除 |
| role_id | bigint | N | FK→sys_role.id，级联删除 |

> 两张关联表**均无自增 id、无 created_at**：spatie 的 attach/detach 不写时间戳，授权时间统一从 `sys_operation_log` 审计查询，避免永远为空的冗余列。

### 2.3 索引

```
sys_role            uk_sys_role_name             唯一(部分) (name) WHERE deleted_at IS NULL
sys_user_role       uk_sys_user_role             唯一 (user_id, role_id)          -- 防重复授权
sys_user_role       idx_sys_user_role_role       普通 (role_id)                   -- 按角色反查人员
sys_permission_page uk_sys_permission_page_name  唯一 (name)
sys_permission_page idx_sys_permission_page_module 普通 (module, sort_no)          -- 按模块取目录
sys_role_page       uk_sys_role_page             唯一 (role_id, permission_id)    -- 防重复授权，且覆盖"按角色取权限"热路径
sys_role_page       idx_sys_role_page_permission 普通 (permission_id)              -- 按页面反查角色
```

## 三、包安装与框架接入

### 3.1 安装

```bash
composer require spatie/laravel-permission:^6.0
```

**不要执行** `php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"` 的迁移发布——它的迁移会建 spatie 默认 5 表。本项目自建一个迁移 `xxxx_create_rbac_tables.php`，按第二章结构建 4 张表。

### 3.2 config/permission.php 关键覆盖

```php
'table_names' => [
    'roles'                 => 'sys_role',
    'permissions'           => 'sys_permission_page',
    // 未建表：本系统禁止用户直挂权限，仅作配置占位
    'model_has_permissions' => 'sys_model_has_permissions',
    'model_has_roles'       => 'sys_user_role',
    'role_has_permissions'  => 'sys_role_page',
],

'column_names' => [
    'role_pivot_key'       => 'role_id',
    'permission_pivot_key' => 'permission_id',
    'model_morph_key'      => 'user_id',
],

'teams' => false,   // 机构隔离是行级数据权限，不用 spatie teams（见第九章）
```

### 3.3 User 模型接入

```php
use Illuminate\Database\Eloquent\Relations\Relation;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements JWTSubject
{
    use HasRoles;

    // AppServiceProvider::boot() 中注册 morph 别名，
    // 使 sys_user_role.model_type 恒为 'user' 而非全限定类名：
    // Relation::enforceMorphMap(['user' => \App\Models\User::class]);

    /**
     * 本系统仅页面级授权：权限一律经角色继承，不建 model_has_permissions 表，
     * 因此覆写跳过"直挂权限"查询（调用 givePermissionTo / hasDirectPermission
     * 属违规，规范上禁止，运行时会因缺表报 SQL 错误，属预期防护）。
     */
    public function hasPermissionTo($permission, $guardName = null): bool
    {
        return $this->hasPermissionViaRole(
            $this->filterPermission($permission, $guardName)
        );
    }
}
```

**与 JWT 的关系**：spatie 不注册 guard、不碰 token，jwt-auth（`api` guard）负责把 Bearer token 解析成 User，spatie 只在该 User 上做库表查询，天然兼容。**权限码禁止写入 JWT payload**（token 只带 sub 等身份声明），否则权限变更无法在"重新登录/刷新会话生效"语义下管理。

### 3.4 中间件注册（Laravel 10）

`app/Http/Kernel.php` 的 `$middlewareAliases` 中追加：

```php
'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
'role'       => \Spatie\Permission\Middleware\RoleMiddleware::class,
```

## 四、权限码与角色编码规范

1. **页面权限码**：`模块:页面`，全小写 snake_case，如 `dispatch:realtime`、`warning:ledger`、`system:video`、`handover:export`。模块前缀与 `module` 列保持一致。
2. **角色编码**：大写下划线，如 `ADMIN`、`DOCTOR`；预置 7 角色（系统管理员 ADMIN / 医务管理员 MEDICAL_ADMIN / 质控员 QC / 调度员 DISPATCHER / 医生 DOCTOR / 护士 NURSE / 只读访客 VIEWER）由种子固定。
3. **guard_name 恒为 `api`**（与 `config/auth.php` 默认 guard 一致）。种子创建角色 / 权限时必须显式写 `'guard_name' => 'api'`——这是 spatie 接入唯一容易踩的坑，guard 不一致会在运行时抛 `PermissionDoesNotExist`。
4. 页面权限目录**种子固定、接口只读**（`GET /api/v1/permissions/pages`），前端不提供增删；新增页面 = 新增种子记录 + 路由挂中间件，一个 PR 内完成。
5. 已上线的权限码与角色编码**不允许改名**（spatie 以 name 做标识），废弃只能置 `visible=false` 或角色 `DISABLED`。

## 五、种子数据规范

- `PermissionPageSeeder`：页面权限目录全量种子（code/name/module/route/sort/visible），可重复执行（`updateOrCreate` by name）。
- `RoleSeeder`：预置 7 角色 + 默认授权矩阵，用 `$role->syncPermissions($codes)` 写入。
- 种子执行完必须清权限缓存：`app(PermissionRegistrar::class)->forgetCachedPermissions()`（手写 SQL / Seeder 不会自动清缓存）。
- 种子中所有创建调用必须带 `'guard_name' => 'api'`。

## 六、路由与中间件使用规范

```php
Route::middleware(['auth:api', 'permission:system:video'])->group(function () {
    Route::apiResource('videos', VideoController::class); // 上传/编辑/删除，权限码 system:video
});
```

1. 先 `auth:api` 后 `permission:*`，顺序固定；已有 `EnsureAccountEnabled` 等自定义中间件保持在前。
2. 一组同页面接口尽量共用页面权限码；需要"页面可见但不能操作"的细分时才拆 `:action` 后缀（如 `monitor:intervention:review`，仍是页面级语义，不做按钮级）。
3. 403 统一处理：在异常处理器 render `Spatie\Permission\Exceptions\UnauthorizedException`，转成项目统一错误外壳（业务码 FORBIDDEN，message「无权限」），**不得落为 500**。

## 七、接口实现规范（对应功能清单 R13–R19）

| 接口 | 实现要点 |
|---|---|
| GET /api/v1/roles | `SysRole::orderBy('sort_no')->where('status','ENABLED')` 全量返回，不分页 |
| POST /api/v1/roles | name（编码）唯一索引查重；`Role::create([...,'guard_name'=>'api'])`；写审计 |
| PUT /api/v1/roles/{id} | 仅更新传入字段（display_name/description/sort_no/status）；**name 不开放修改** |
| DELETE /api/v1/roles/{id} | 软删除 + `$role->syncPermissions([])` 清空关联 + 分离用户（Service 内事务）；预置角色禁止删除；写审计 |
| GET /api/v1/permissions/pages | 权限目录只读，按 module 分组 + sort_no 升序返回 |
| GET /api/v1/roles/{id}/permissions | `$role->permissions->pluck('name')` 返回 pageCodes 数组，供授权页回显 |
| PUT /api/v1/roles/{id}/permissions | 全量保存：请求体 `{ pageCodes: string[] }`；`$role->syncPermissions($pageCodes)`（不存在的码直接 422，不静默忽略）；**必须**在 Service 内事务执行并写审计日志 |
| GET /api/v1/auth/me | 页面权限码用 `$user->getPermissionsViaRoles()->pluck('name')`；**禁止用 `getAllPermissions()`**（它会查询不存在的 model_has_permissions 表） |

用户侧授权（人员管理 R7/R9）：角色列表全量重建用 `$user->syncRoles($roleCodes)`，同样在 Service 事务 + 审计内完成。

## 八、缓存与会话生效

1. spatie 默认将角色-权限映射缓存（默认 Laravel cache，键 `spatie.permission.cache`）。
2. **清缓存时机**：`syncPermissions` / `assignRole` / `syncRoles` 等 spatie 方法自动清；手写 SQL、Seeder、批量脚本后必须手动 `app(PermissionRegistrar::class)->forgetCachedPermissions()`。
3. 权限变更生效时机 = 用户重新登录或刷新会话（功能清单决议），不需要做更细粒度的主动踢下线。
4. 禁止在 JWT claims、登录响应之外的任何位置缓存用户权限码副本。

## 九、数据权限规范（与 RBAC 的边界）

spatie 只负责"能不能访问这个接口/页面"；**"能看哪些行"由数据权限层负责**，两者叠加，不互相替代：

1. **机构维度**：业务模型统一挂全局作用域，按当前登录人 `org_id` 过滤（写在公共基类或 Trait，如 `OrgScopedModel`），禁止在每个 Controller 手写 `where('org_id', ...)` 散落各处。
2. **科室 / 中心 / 交班单元维度**（如会诊接单校验中心权限、干预记录校验机构/科室、交班按 `hov_user_unit` 授权）：属于业务规则，写在 **FormRequest（授权阶段）或 Service（查询构造阶段）**，不进 RBAC 表。
3. **不用 spatie 的 teams 特性**：它隔离的是"角色-权限"关系，本系统的机构隔离是行级数据过滤，语义不同。
4. 数据权限校验失败同样返回统一 403 外壳，与页面权限失败在响应上不可区分。

## 十、测试规范

```php
public function test_video_admin_required(): void
{
    $admin = User::factory()->create();
    $admin->assignRole('ADMIN');                    // 角色标识即 sys_role.name

    $nobody = User::factory()->create();            // 无角色

    $this->actingAs($admin, 'api')
        ->getJson('/api/v1/videos')->assertOk();
    $this->actingAs($nobody, 'api')
        ->getJson('/api/v1/videos')->assertForbidden();
}
```

每个受权限保护的路由组至少覆盖：有权限 200、无角色 403、有无关角色 403、角色被 DISABLED 后 403（禁用即无权限）。

## 十一、禁止事项清单

1. 禁止对 User 调用 `givePermissionTo` / `revokePermissionTo` / `hasDirectPermission` / `getAllPermissions`（用户不直挂权限，且直挂表未建）。
2. 禁止在 JWT payload 中写入角色或权限码。
3. 禁止创建 `guard_name` 不为 `api` 的角色 / 权限；禁止新增第二个业务 guard。
4. 禁止修改已上线的权限码 / 角色编码（spatie 以 name 为标识）。
5. 禁止绕过 `syncPermissions` 手写 SQL 维护 `sys_role_page` / `sys_user_role`（绕开缓存失效与审计）。
6. 禁止用 spatie teams 做机构隔离；机构/科室/中心数据权限一律走第九章的查询作用域与业务校验。
7. 禁止在 Controller / Request 内做角色增删改、授权保存（统一在 Service + 事务 + 审计）。

## 十二、V0.1 → V0.2 表结构差异对照

| 变更 | V0.1 | V0.2（spatie 对齐） | 原因 |
|---|---|---|---|
| sys_role | code + name | **name**（存角色编码）+ display_name + **guard_name** | spatie 固定以 name 列为角色标识；guard 必须与 api guard 一致 |
| sys_permission_page | page_code + name | **name**（存权限码）+ display_name + **guard_name** | 同上，spatie 固定以 name 列为权限标识 |
| sys_user_role | id + user_id + role_id + created_at | user_id + **model_type** + role_id（无 id / created_at） | 对齐 model_has_roles 结构；model_type 为 spatie 必需列，经 morph map 恒为 user |
| sys_role_page | id + role_id + page_id + created_at | role_id + **permission_id**（无 id / created_at） | 对齐 role_has_permissions 结构 |
| model_has_permissions | — | **不建**，User 覆写 hasPermissionTo | 页面级授权只经角色，避免恒空表 |

## 十三、扩展预留：将来要做按钮级权限怎么办

按以下顺序增量演进，不需要推倒重来：

1. 新建迁移补 `sys_model_has_permissions`（model_type + user_id + permission_id）；
2. 移除 User 模型中的 `hasPermissionTo` 覆写；
3. 按钮级权限码按 `模块:页面:动作` 命名入 `sys_permission_page`（module 可加按钮分组列）；
4. `PUT /roles/{id}/permissions` 协议不变（pageCodes 数组扩容）。

--- 完 ---
