# 后端代码开发规则手册（Laravel 版）

> **在使用 AI 帮助开发后，必须检查代码是否符合本手册对应的开发规则！**
>
> 本手册部分内容偏代码底层，开发时不只需按手册执行，还需理解为什么这么开发。

---

## 一、开发框架分层

### 1.1 分层总览

系统采用 Laravel 分层架构，统一划分为：

```
Request → Controller → Service → Model → Database
```

**核心原则：**

| 层 | 只做 | 禁止 |
| --- | --- | --- |
| Request | 参数验证、格式转换、默认值处理 | 数据库、日志、缓存操作 |
| Controller | 请求接收、调用 Service、结果返回 | 直接操作数据库、Redis、事务、复杂业务逻辑 |
| Service | 业务逻辑：业务计算/校验、事务、状态流转、日志、缓存、第三方调用 | — |
| Model | 数据访问：表映射、关联关系、查询作用域、数据转换 | 编写业务逻辑 |

- 事务统一在 Service
- 日志统一在 Service
- 缓存统一在 Service
- Controller 禁止直接操作数据库
- Model 禁止编写业务逻辑

### 1.2 Request 层（参数验证层）

**职责**

- 参数合法性验证
- 参数格式转换
- 参数默认值处理
- 权限预检查（可选）

**禁止**

禁止在 Request 中出现：

```php
User::query();
DB::table();
Log::info();
Redis::get();
```

禁止在 `rules()` 中做数据库业务查询：

```php
public function rules()
{
    User::where(...); // 禁止
}
```

**正确示例**

```php
class CustomerDetailRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => [
                'required',
                'integer',
                'min:1',
                Rule::exists('customers', 'id'),
            ]
        ];
    }

    public function messages(): array
    {
        return [
            'id.required' => '客户ID不能为空',
            'id.exists' => '客户不存在',
        ];
    }
}
```

### 1.3 Controller 层（接口控制层）

**职责**

- 接收请求
- 调用 Service
- 返回统一结果

**禁止**

```php
// 1. 直接操作 Model
public function detail(Request $request)
{
    $customer = Customer::find($request->id);
    return response()->json($customer);
}
```

```php
// 2. 开启事务
DB::transaction(function () {});
```

```php
// 3. 操作 Redis
Redis::set();
```

```php
// 4. 编写复杂业务逻辑
```

**Controller 原则**

- 控制器代码尽量控制在 **50 行以内**
- Controller 只负责：`接收 → 调用 → 返回`

**正确示例**

```php
<?php

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CustomerDetailRequest;
use App\Services\Customer\CustomerService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

class CustomerController extends Controller
{
    public function detail(
        CustomerDetailRequest $request
    ): JsonResponse {
        $data = $this->customerService->detail(
            $request->validated('id')
        );

        return Result::success(
            '获取成功',
            $data
        );
    }
}
```

> 说明：返回类型 `JsonResponse` 是 Laravel 框架内置类（`Illuminate\Http\JsonResponse`，位于 vendor 目录），**无需也不应在业务代码中自定义**，`use` 引入即可使用。

### 1.4 Service 层（业务逻辑层）

所有业务逻辑必须写在 Service，Service 是整个系统的核心。

包括：

- 业务计算
- 业务校验
- 事务控制
- 状态流转
- 日志记录
- 缓存处理
- 调用第三方接口

**示例：创建订单**

```php
public function createOrder(array $data): Order
{
    return DB::transaction(function () use ($data) {
        $customer = Customer::query()
            ->lockForUpdate()
            ->findOrFail($data['customer_id']);

        if ($customer->balance < $data['amount']) {
            throw new BusinessException(
                ResponseCode::BALANCE_NOT_ENOUGH
            );
        }

        $order = Order::create($data);

        $customer->decrement(
            'balance',
            $data['amount']
        );

        Log::channel('business')->info(
            '订单创建成功',
            [
                'order_id' => $order->id,
            ]
        );

        return $order;
    });
}
```

### 1.5 Model 层（数据访问层）

**职责**

- 数据库表映射
- 关联关系
- 查询作用域
- 数据转换

**禁止：Model 中出现业务方法**

```php
class Customer extends Model
{
    public function createOrder()
    {
        // 业务逻辑，禁止
    }
}
```

```php
public function calculateCommission() {} // 禁止
```

```php
public function sendSms() {} // 禁止
```

**正确示例**

```php
class Customer extends Model
{
    protected $table = 'customers';

    protected $casts = [
        'id' => 'integer',
        'status' => 'integer',
        'created_at' => 'datetime',
    ];

    public function orders()
    {
        return $this->hasMany(
            Order::class,
            'customer_id'
        );
    }

    public function scopeEnabled($query)
    {
        return $query->where('status', 1);
    }
}
```

### 1.6 分层调用规范

**允许的调用方向**

```
Controller → Service → Model
```

**禁止跨层调用**

1. Controller → Model：

```php
public function detail()
{
    Customer::find(1); // 禁止
}
```

2. Model → Service：

```php
class Customer extends Model
{
    public function test()
    {
        app(CustomerService::class)->detail(1); // 禁止
    }
}
```

3. Service A → Controller B：

```php
app(CustomerController::class)->detail(); // 禁止
```

### 1.7 文件拆分与代码体量控制（防止臃肿）

**背景**：历史项目按"大而全"的方式堆文件，单个 Service / Controller 动辄上千行，职责混杂，难以维护和测试。新项目**从第一天起就按本规范控制文件体量**，不得再出现超大文件。

#### 1.7.1 体量上限（硬性）

| 层 | 上限 |
| --- | :---: |
| Controller | 50 行 |
| Service | 300 行 |
| 单个方法 | 50 行 |

- 超过上限即视为**不合规代码**，必须拆分后再提交。
- 行数统计不含注释与空行，但不得用压缩换行、多语句单行等方式规避。
- **路由文件例外**：业务路由统一集中在 `routes/api.php`，不适用本表行数限制；禁止按模块新建 `routes/modules/` 或其他业务路由文件，禁止 `require` 拆分路由。

#### 1.7.2 单一职责原则

- **一个类只承担一个职责**，禁止用一个 Service 承载整个模块的所有接口。
- 以下职责必须独立成类，不得混在同一个 Service / Controller 中：
  - 列表 / 详情 / 导出（读写分离）
  - 查询与写入（Query 与 Command 分离）
  - 批量操作、审批流转、状态变更
  - 导入 / 导出
  - 第三方对接、通知发送
- 共用的小工具方法放 `Traits`，不要在每个 Service 里复制。
- 一个 Controller 内出现多组读接口与写接口（如配置类模块）时，拆为读 Controller 与写 Controller。

#### 1.7.3 命名与目录规范

按业务模块建目录，类名体现职责，格式建议：

```
app/Services/{模块}/{动作}{实体}Service.php
app/Http/Controllers/{模块}/{实体}{读|写}Controller.php
```

示例（仅示意命名方式，不代表具体业务）：

```
app/Services/Customer/PendingCustomerQueryService.php
app/Services/Customer/CompletedCustomerQueryService.php
app/Services/Customer/CustomerExportService.php
app/Services/Customer/Traits/CustomerHelper.php
```

- 禁止无意义命名：`XxxService2`、`XxxHelperService`、`CommonService`、`UtilsService`（除非确为跨模块通用能力且有明确注释）。
- 拆分后的类仍须遵守分层调用规范（Controller → Service → Model）。

#### 1.7.4 开发方式（童子军规则）

- **修改文件时顺手拆分**，不专门花时间做大重构；新功能一律写在**独立的新 Service** 中，禁止继续往已超标的文件追加代码。
- Controller 超标时，正确做法是**把业务逻辑下沉到 Service**，不是继续加方法。
- 遇到历史超大文件：只允许新增独立类承接新逻辑，不得在其内部继续堆代码；拆分涉及金额、审批链路等高风险逻辑时，需单独排期并补测试。
- 拆分**不得改变接口对外契约**（路径、请求参数、返回结构保持不变），拆分前后必须跑通对应单元测试。

#### 1.7.5 自检要求

提交前检查本次改动涉及的文件：

1. Controller 是否 ≤ 50 行、Service 是否 ≤ 300 行；
2. 是否存在一个类承担多种职责；
3. 新增逻辑是否写进了已超标的旧文件；
4. 拆分后接口契约是否保持不变、测试是否全绿。

---

## 二、日志规范

Laravel 底层用的是 Monolog，企业级项目按用途划分 channel。

### 2.1 日志通道设计（config/logging.php）

```php
// config/logging.php

'channels' => [

    /**
     * =========================
     * 业务日志（business）
     * =========================
     * 用途：
     * - 记录核心业务流程
     * - 例如：订单创建、审批流转、合同变更、支付成功等
     *
     * 特点：
     * - 记录正常业务行为（非错误）
     * - 用于业务追踪与回溯
     */
    'business' => [
        // 按天生成日志文件（推荐企业使用 daily，避免单文件过大）
        'driver' => 'daily',

        // 日志存储路径
        'path' => storage_path('logs/business.log'),

        // 记录等级：info 及以上（info / warning / error / critical）
        'level' => 'info',

        // 日志保留天数：14天（平衡存储成本与业务回溯）
        'days' => 14,
    ],

    /**
     * =========================
     * 异常日志（exception）
     * =========================
     * 用途：
     * - 记录系统异常、错误、崩溃
     * - 例如：SQL异常、空指针、接口调用失败、系统错误
     *
     * 特点：
     * - 用于问题排查与线上事故复盘
     */
    'exception' => [
        // 按天生成日志文件
        'driver' => 'daily',

        // 异常日志文件路径
        'path' => storage_path('logs/exception.log'),

        // 只记录 error 及以上级别（error / critical / emergency）
        'level' => 'error',

        // 保留 30 天（用于历史问题追溯）
        'days' => 30,
    ],

    /**
     * =========================
     * 接口日志（api）
     * =========================
     * 用途：
     * - 记录所有 HTTP API 请求
     * - 例如：请求参数、响应结果、接口耗时、状态码
     *
     * 特点：
     * - 用于性能分析、接口监控、流量分析
     */
    'api' => [
        // 按天拆分日志，避免单文件过大
        'driver' => 'daily',

        // API 请求日志文件路径
        'path' => storage_path('logs/api.log'),

        // 记录 info 及以上（请求行为属于正常信息）
        'level' => 'info',

        // 保留 7 天（API日志量大，只保留短期）
        'days' => 7,
    ],
],
```

### 2.2 日志使用场景

#### 2.2.1 业务关键流程日志（最常用）

**场景**：下单、审批流程、合同创建、支付状态变更。

**示例：创建订单**

```php
use Illuminate\Support\Facades\Log;

public function createOrder(array $data)
{
    Log::channel('business')->info('开始创建订单', [
        'user_id' => auth()->id(),
        'request_data' => $data,
    ]);

    $order = Order::create($data);

    Log::channel('business')->info('订单创建成功', [
        'order_id' => $order->id,
        'amount' => $order->amount,
    ]);

    return $order;
}
```

**企业意义**

- 可追踪"某个订单是怎么生成的"
- 出问题可以回溯完整链路

#### 2.2.2 异常日志（必须强制记录）

**场景**：SQL 异常、空指针、第三方接口失败、业务校验失败。

**示例**

```php
try {
    $result = $this->payService->pay($orderId);
} catch (\Throwable $e) {
    Log::channel('exception')->error('支付失败异常', [
        'order_id' => $orderId,
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString(),
    ]);
    throw $e;
}
```

**企业意义**

- 运维可直接定位问题
- 可接入告警系统（钉钉/飞书/Prometheus）

#### 2.2.3 API 请求日志（接口级监控）

**场景**：监控所有接口请求、排查慢接口、记录请求参数。

**Middleware 示例**

```php
public function handle($request, Closure $next)
{
    $start = microtime(true);
    $response = $next($request);
    $duration = microtime(true) - $start;

    Log::channel('api')->info('API请求记录', [
        'url' => $request->fullUrl(),
        'method' => $request->method(),
        'ip' => $request->ip(),
        'user_id' => auth()->id(),
        'request' => $request->all(),
        'response_status' => $response->status(),
        'duration_ms' => round($duration * 1000, 2),
    ]);

    return $response;
}
```

**企业意义**

- 可以定位"哪个接口慢"
- 可做性能优化依据

#### 2.2.4 操作审计日志（谁改了什么）

**场景**：修改合同、删除数据、修改权限。

**示例**

```php
Log::channel('business')->warning('用户修改合同', [
    'user_id' => auth()->id(),
    'contract_id' => $contract->id,
    'before' => $oldData,
    'after' => $newData,
]);
```

**意义**

- 满足审计要求（金融/政务系统必须）
- 防止"谁改的找不到"

#### 2.2.5 第三方接口日志（非常重要）

**场景**：支付宝/微信支付、外部 API 调用、微服务调用。

**示例**

```php
Log::channel('api')->info('调用支付接口', [
    'url' => $url,
    'request' => $params,
]);

$response = Http::post($url, $params);

Log::channel('api')->info('支付接口返回', [
    'response' => $response->json(),
    'http_status' => $response->status(),
]);
```

**意义**

- 出问题可以对账
- 判断是"自己系统问题还是第三方问题"

#### 2.2.6 性能日志（慢查询 / 慢接口）

**示例**

```php
$start = microtime(true);
$data = User::query()->where('status', 1)->get();
$time = microtime(true) - $start;

if ($time > 1) {
    Log::channel('business')->warning('慢查询警告', [
        'sql_time' => $time,
        'sql' => 'User::where(status=1)',
    ]);
}
```

**意义**

- 自动发现性能瓶颈

### 2.3 日志最佳实践（重点）

#### 2.3.1 必须带 trace_id（链路追踪）

```php
Log::withContext([
    'trace_id' => (string) Str::uuid(),
]);
```

#### 2.3.2 禁止无结构的 Log::info

错误：

```php
Log::info("用户登录成功123");
```

正确：

```php
Log::info("用户登录成功", [
    'user_id' => $user->id,
]);
```

#### 2.3.3 日志必须分级

| 类型 | level |
| --- | --- |
| 正常业务 | info |
| 重要流程 | info |
| 异常 | error |
| 警告 | warning |

#### 2.3.4 不要记录敏感信息

禁止记录：password / token / 身份证。

---

## 三、性能规范（Performance Best Practices）

### 3.1 分页查询规范（Pagination）

**禁止（全量查询）**

```php
User::all();
User::get();
```

> 问题：一次性加载全部数据，占用内存，容易 OOM，严重影响性能。

**正确（分页查询）**

```php
User::paginate(20);
```

**推荐优化（API 分页）**

```php
User::query()
    ->select(['id', 'name', 'created_at'])
    ->paginate(20);
```

**高级建议（大数据优化）**

```php
User::query()
    ->select(['id', 'name'])
    ->simplePaginate(20);
```

> 适用于：百万级数据列表 API

### 3.2 查询字段最小化（Field Optimization）

**禁止（全字段查询）**

```php
User::select('*')->get();
```

**正确（按需取字段）**

```php
User::select('id', 'name')->get();
```

**原则**

- API 接口禁止 `*`
- 只返回前端必要字段
- 大字段（text/json）默认不查

### 3.3 批量插入规范（Bulk Insert）

**禁止（循环插入）**

```php
foreach ($data as $item) {
    User::create($item);
}
```

> 问题：产生 N 次 SQL，严重拖慢性能。

**正确（批量插入）**

```php
User::insert($data);
```

**优化建议（事务包裹）**

```php
DB::transaction(function () use ($data) {
    User::insert($data);
});
```

### 3.4 批量更新规范（Bulk Update）

推荐：upsert（标准）

```php
User::upsert(
    $data,
    ['id'],             // 唯一键
    ['name', 'email']   // 更新字段
);
```

**适用场景**

- 同步第三方数据
- Excel 导入更新
- 批量状态更新
- 数据修正任务

### 3.5 Redis 缓存规范（Cache Strategy）

**热点数据必须缓存**

```php
Cache::remember($key, 3600, function () {
    return User::select('id', 'name')->get();
});
```

**推荐缓存场景**

- 字典数据（dictionary）
- 配置数据（config）
- 首页统计数据
- 权限数据（roles/permissions）
- 高频查询接口

**缓存规范原则**

- TTL 必须明确（禁止永久缓存无策略数据）
- key 必须标准化（避免污染）
- 数据变更必须同步清理缓存

```php
Cache::forget($key);
```

### 3.6 队列化处理规范（Queue System）

**禁止（同步执行耗时任务）**

```php
Mail::to($user)->send(new OrderMail());
Http::post($url, $data);
```

**正确（使用队列）**

```php
dispatch(new SendMailJob($user));
```

**适用队列任务**

- 发送短信
- 发送邮件
- 导出 Excel
- 生成 PDF
- 调用第三方接口
- 图片处理
- 数据同步

**企业级原则**

> 所有超过 **200ms 的逻辑必须异步化**

**判定边界与例外**：

- **判定对象**：单次请求路径上的第三方 HTTP 调用、对象存储读写、大批量导出、批量导入、外部 AI/OCR 调用。
- **不适用**：单个数据库索引查询、已在 200ms 内的同步查询、状态机内的轻量校验；这些属于「本来就该快」的路径，不是异步候选。
- **同步白名单**：接口必须同步返回结果的场景（如接警建档、状态推进、签收）即使内部有稍慢的写操作，也**不得**异步化——异步化会破坏「操作后立即可查」的契约。此时应改为「主流程同步 + 旁路异步」（先提交事务落库，再 `dispatch` 异步任务做重计算），而不是把整个动作丢进队列。
- **无法估算时**：按「预计超过 200ms」处理，优先拆成异步。
- **落地方式**：异步任务继承 `App\Jobs\BaseJob`（统一重试、退避、超时、trace 透传），队列名从 `App\Enums\QueueName` 中按语义取。

### 3.7 N+1 查询防止（重要）

**禁止**

```php
$users = User::all();

foreach ($users as $user) {
    echo $user->profile->name;
}
```

**正确（预加载）**

```php
User::with('profile')->get();
```

### 3.8 大数据处理规范

**禁止一次性加载**

```php
User::all();
```

**正确（chunk 处理）**

```php
User::chunk(1000, function ($users) {
    foreach ($users as $user) {
        // 处理逻辑
    }
});
```

**或（cursor 流式处理）**

```php
foreach (User::cursor() as $user) {
    // 逐条处理
}
```

### 3.9 SQL 性能规范

**必须禁止**

- 未加索引的 where 查询
- LIKE 前置 `%abc`
- 无限制排序 `orderBy` 大数据表
- 多表无索引 join

**推荐**

```php
User::where('status', 1)
    ->where('id', '>', 100)
    ->orderBy('id')
    ->limit(20)
    ->get();
```

### 3.10 总体性能原则（企业级总结）

**核心原则：**

- 不查多余数据
- 不做重复 SQL
- 不同步执行耗时任务
- 不全表扫描
- 不无分页查询
- 不滥用 ORM

**推荐技术组合：**

- ORM（基础查询）
- Query Builder（复杂查询）
- Raw SQL（高性能场景）
- Redis（缓存层）
- Queue（异步层）

---

## 四、事务规范（Transaction）

### 4.1 使用原则

事务用于保证数据一致性。凡是涉及多个数据操作，且业务要求**全部成功或全部失败**的场景，必须使用事务。

**必须使用事务的场景：**

**1、多个表同时修改**

```php
DB::transaction(function () {
    Order::create($orderData);
    Payment::create($paymentData);
    Finance::create($financeData);
});
```

**2、同一表多条记录修改**

```php
DB::transaction(function () {
    User::where('id', $id)
        ->decrement('balance', 100);

    UserLog::create([
        'user_id' => $id,
        'amount' => 100,
    ]);
});
```

**3、先查询再更新**（防止并发导致数据异常）

```php
DB::transaction(function () use ($id) {
    $order = Order::lockForUpdate()->findOrFail($id);

    if ($order->status !== Order::STATUS_PENDING) {
        throw new BusinessException('订单状态异常');
    }

    $order->update([
        'status' => Order::STATUS_PAID,
    ]);
});
```

**典型业务场景**（以下场景的多表写入必须包在事务中）：

| 场景 | 涉及表 |
| --- | --- |
| 订单创建 | 订单主表、订单明细表、订单日志表 |
| 费用新增 | 费用表、客户余额表、费用流水表 |
| 财务销账 | 应收账款表、销账记录表、客户余额表 |
| 合同生成 | 合同主表、合同附件表、合同审批表 |
| 提成计算 | 业绩表、提成表、财务流水表 |

### 4.2 禁止滥用事务

事务会锁定资源。事务范围越大：锁表时间越长、死锁概率越高、数据库压力越大。

**事务中禁止执行以下操作：**

**1、HTTP 接口调用**

```php
// 错误示例
DB::transaction(function () {
    Order::create();
    Http::post($url);
});
```

> 原因：第三方接口响应慢，导致数据库长时间持锁。

**2、文件上传**

```php
// 错误示例
DB::transaction(function () {
    Contract::create();
    Storage::putFile();
});
```

**3、邮件发送**

```php
// 错误示例
DB::transaction(function () {
    User::create();
    Mail::send();
});
```

**4、MQ 消息发送**

```php
// 错误示例
DB::transaction(function () {
    Order::create();
    RabbitMQ::publish();
});
```

应使用：

```php
DB::afterCommit(function () {
    dispatch(new SendOrderMessageJob());
});
```

### 4.3 事务嵌套规范

禁止业务层重复开启事务：

```
ServiceA
└── transaction()
      ServiceB
      └── transaction()   // 禁止，容易造成代码混乱
```

**推荐：事务边界统一收敛在一处**

```
Controller
└── Service
    └── transaction()
```

或由应用层 Service 统一管理事务边界：

```
ApplicationService
└── transaction()
    ├── OrderService
    ├── FinanceService
    └── LogService
```

### 4.4 事务内异常处理

事务内发生异常必须回滚。推荐写法：

```php
try {
    DB::transaction(function () {
        Order::create();
        Payment::create();
        Finance::create();
    });
} catch (\Throwable $e) {
    Log::error('订单创建失败', [
        'message' => $e->getMessage(),
        'trace_id' => request()->attributes->get('trace_id'),
    ]);
    throw $e;
}
```

### 4.5 并发控制规范

涉及**金额、库存、余额、状态流转**时，必须考虑并发问题。

**悲观锁**（适用于：库存扣减、余额扣减、订单支付、销账处理）

```php
$order = Order::lockForUpdate()
    ->findOrFail($id);
```

**乐观锁**（适用于：低冲突场景、高并发更新场景）

表增加版本字段：

```sql
version int default 1
```

更新时校验版本：

```php
Order::where([
    'id' => $id,
    'version' => $version,
])->update([
    'version' => DB::raw('version + 1'),
]);
```

---

## 五、异常处理与报错规范

### 5.1 报错实际实现

#### 5.1.1 ResponseCode 枚举

```php
enum ResponseCode: int
{
    case SUCCESS = 0;              // 成功

    case PARAM_ERROR = 10001;      // 参数错误
    case UNAUTHORIZED = 20001;     // 未登录
    case FORBIDDEN = 20005;        // 无访问权限
    case DATA_NOT_FOUND = 30001;   // 数据不存在
    case BUSINESS_ERROR = 40001;   // 业务处理失败
    case BUSINESS_STATE_FORBIDDEN = 40002; // 当前状态不可操作
    case DUPLICATE_SUBMISSION = 40009;     // 重复提交
    case DATABASE_ERROR = 60001;   // 数据库连接失败
    case SYSTEM_ERROR = 90001;     // 系统异常

    public function msg(): string { /* 见代码 */ }

    public function httpStatus(): int { /* 见代码 */ }
}
```

> 以上为节选，**完整枚举与 HTTP 状态映射以代码 `app/Enums/ResponseCode.php` 为唯一真值**。新增业务码先在枚举中加，再在本文「5.2 报错响应码规范」同步，不要在 Controller 里直接写数字。

#### 5.1.2 Result 统一响应类

文件：`app/Support/Result.php`

```php
<?php

namespace App\Support;

use App\Enums\ResponseCode;
use Illuminate\Http\JsonResponse;

/**
 * 统一响应类
 *
 * 所有接口必须通过 Result 返回数据
 */
class Result
{
    /**
     * 成功响应
     *
     * @param string $msg 提示信息
     * @param mixed $data 返回数据
     * @param int $status HTTP 状态码，默认 200
     */
    public static function success(
        string $msg = '成功',
        mixed $data = null,
        int $status = 200
    ): JsonResponse {
        return response()->json([
            'code' => ResponseCode::SUCCESS->value,
            'msg' => $msg,
            'data' => $data,
            'success' => true,

            // TraceId链路追踪ID
            'trace_id' => request()->attributes->get('trace_id'),
        ], $status);
    }

    /**
     * 失败响应
     *
     * 未显式指定 HTTP 状态时，按响应码枚举的默认映射返回。
     *
     * @param ResponseCode $code 错误码枚举
     * @param string|null $msg 自定义错误消息
     * @param mixed $data 返回数据
     * @param int|null $status HTTP 状态码，缺省按枚举映射
     */
    public static function error(
        ResponseCode $code,
        ?string $msg = null,
        mixed $data = null,
        ?int $status = null
    ): JsonResponse {
        return response()->json([
            'code' => $code->value,
            'msg' => $msg ?? $code->msg(),
            'data' => $data,
            'success' => false,

            // TraceId链路追踪ID
            'trace_id' => request()->attributes->get('trace_id'),
        ], $status ?? $code->httpStatus());
    }
}
```

**Result::error 使用示例（报错时怎么写）**

绝大多数报错场景下，**Controller 不需要直接调用 `Result::error`**：Service 中校验失败时抛出 `BusinessException`，由统一异常处理（5.1.6）自动转换为失败响应，Controller 只写成功路径即可。

当 Controller 确实需要主动返回失败（不经过异常流程）时，写法如下：

```php
<?php

use App\Enums\ResponseCode;
use App\Support\Result;
use Illuminate\Http\JsonResponse;

public function store(CustomerStoreRequest $request): JsonResponse
{
    $customer = $this->customerService->create(
        $request->validated()
    );

    // 写法一：只传业务码，msg 自动使用枚举默认文案，
    // HTTP 状态码按枚举映射（如 DATA_NOT_FOUND → 404）
    return Result::error(
        ResponseCode::DATA_NOT_FOUND
    );

    // 写法二：业务码 + 自定义错误消息，覆盖枚举默认文案
    return Result::error(
        ResponseCode::PARAM_ERROR,
        '手机号格式错误'
    );

    // 写法三：业务码 + 自定义消息 + 附加数据，
    // HTTP 状态码仍按枚举映射（BUSINESS_ERROR → 400）
    return Result::error(
        ResponseCode::BUSINESS_ERROR,
        '客户余额不足，无法下单',
        [
            'balance' => $customer->balance,
            'required' => $amount,
        ]
    );

    // 写法四：显式指定 HTTP 状态码，覆盖枚举默认映射
    // （仅特殊场景使用，需在接口文档中注明）
    return Result::error(
        ResponseCode::DUPLICATE_SUBMISSION,
        '请勿重复提交',
        null,
        429
    );
}
```

> 注意：业务码必须使用 `ResponseCode` 枚举成员，禁止直接写数字（如 `Result::error(40009)`）；不要为了让前端好判断而随意覆盖 HTTP 状态码，保持与 5.2 分段表的映射一致。

#### 5.1.3 TraceIdMiddleware

文件：`app/Http/Middleware/TraceIdMiddleware.php`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class TraceIdMiddleware
{
    /**
     * 为每个请求生成唯一TraceId
     */
    public function handle($request, Closure $next)
    {
        $traceId = (string) Str::uuid();

        // 存入当前Request对象
        $request->attributes->set('trace_id', $traceId);

        // 写入日志上下文
        Log::withContext([
            'trace_id' => $traceId,
        ]);

        return $next($request);
    }
}
```

#### 5.1.4 Controller 写法

Controller 不关心错误码数字，只关心业务：

```php
<?php

use App\Support\Result;
use Illuminate\Http\JsonResponse;

public function detail(int $id): JsonResponse
{
    $coefficient = $this->service
        ->getProcessItemCoefficientDetail($id);

    return Result::success(
        '获取详情成功',
        [
            'id' => (int)$coefficient->id,
            'sort' => $coefficient->sort,
            'coefficient_name' => $coefficient->coefficient_name,
            'is_valid' => (int)$coefficient->is_valid,
            'created_by' => $coefficient->created_by,
            'updated_by' => $coefficient->updated_by,
            'created_at' => $coefficient->created_at,
            'updated_at' => $coefficient->updated_at,
        ]
    );
}
```

#### 5.1.5 Service 主动抛出异常

```php
if ($customer->balance < $amount) {
    throw new BusinessException('客户余额不足');
}
```

```php
if ($contract->status === 1) {
    throw new BusinessException('合同已审核，禁止修改');
}
```

#### 5.1.6 统一异常处理

文件：`app/Exceptions/Handler.php`

```php
<?php

namespace App\Exceptions;

use Throwable;
use App\Support\Result;
use App\Enums\ResponseCode;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class Handler extends ExceptionHandler
{
    public function render($request, Throwable $e)
    {
        /**
         * 参数验证异常
         */
        if ($e instanceof ValidationException) {
            return Result::error(
                ResponseCode::PARAM_ERROR,
                collect($e->errors())
                    ->flatten()
                    ->first()
            );
        }

        /**
         * 未登录
         */
        if ($e instanceof AuthenticationException) {
            return Result::error(
                ResponseCode::UNAUTHORIZED
            );
        }

        /**
         * 模型不存在
         */
        if ($e instanceof ModelNotFoundException) {
            return Result::error(
                ResponseCode::DATA_NOT_FOUND
            );
        }

        /**
         * 路由不存在
         */
        if ($e instanceof NotFoundHttpException) {
            return Result::error(
                ResponseCode::DATA_NOT_FOUND,
                '接口不存在'
            );
        }

        /**
         * 业务异常
         */
        if ($e instanceof BusinessException) {
            return Result::error(
                $e->codeEnum,
                $e->getMessage()
            );
        }

        /**
         * 数据库异常
         */
        if ($e instanceof QueryException) {
            Log::channel('exception')->error(
                '数据库异常',
                [
                    'trace_id' => $request->attributes->get('trace_id'),
                    'sql' => $e->getSql(),
                    'bindings' => $e->getBindings(),
                    'message' => $e->getMessage(),
                ]
            );

            return Result::error(
                ResponseCode::DATABASE_ERROR
            );
        }

        /**
         * 系统异常日志
         */
        Log::channel('exception')->error(
            $e->getMessage(),
            [
                'trace_id' => $request->attributes->get('trace_id'),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]
        );

        /**
         * 未知异常
         */
        return Result::error(
            ResponseCode::SYSTEM_ERROR
        );
    }
}
```

### 5.2 报错响应码规范

响应码统一按段位划分，**只有一套**，全部由代码 `app/Enums/ResponseCode.php` 定义并在枚举内集中映射 HTTP 状态码。Controller / Service 只关心业务码，不散落 200/400/500 这类魔法数字。

> 历史版本的「通用响应码 0~9」与分段码含义重复，已废弃，统一使用分段码。

#### 5.2.1 统一响应外壳与 HTTP 状态映射

**响应外壳固定为 `code / msg / data / success / trace_id`，全系统唯一一套**，接口文档与前端拦截器均以此为准：

```json
{
    "code": 0,
    "msg": "获取成功",
    "data": { "id": 1 },
    "success": true,
    "trace_id": "5f8a2c1e-9b4d-4a6f-8e2d-7c1b5a9e0d3f"
}
```

字段说明：

| 字段 | 说明 |
| --- | --- |
| `code` | 业务响应码，取值见下方 5.2.2 ~ 5.2.8 分段表（`0` 表示成功） |
| `msg` | 提示信息 |
| `data` | 业务数据 |
| `success` | 是否成功（`code = 0` 时为 `true`） |
| `trace_id` | 链路追踪 ID，与日志中的 `trace_id` 一致，用于全链路问题排查 |

**HTTP 状态码**不在响应体内，由 `ResponseCode::httpStatus()` 在枚举内集中映射，规则如下（以代码为唯一真值）：

| 业务码段 | HTTP 状态码 |
| --- | --- |
| 成功（0） | 200 |
| 参数段（10000） | 422 |
| 认证授权段（20000） | 未认证类 401（未登录/Token失效/Token错误/登录过期/密码错误），权限与账号状态类 403（无权限/禁用/冻结） |
| 数据段（30000） | 不存在/已删除 404，状态冲突类 409，校验失败 422 |
| 业务段（40000） | 默认 400，状态/重复类冲突 409 |
| 第三方服务段（50000） | 503 |
| 数据库段（60000） | 500 |
| 系统段（90000） | 500，系统维护中 503 |

#### 5.2.2 参数相关（10000 段）

| Code | 含义 | HTTP 状态码 |
| :---: | --- | :---: |
| 10001 | 参数错误 | 422 |
| 10002 | 必填参数缺失 | 422 |
| 10003 | 参数格式错误 | 422 |
| 10004 | 参数超出范围 | 422 |
| 10005 | 非法参数 | 422 |
| 10006 | 文件格式错误 | 422 |
| 10007 | 文件过大 | 422 |
| 10008 | 上传失败 | 422 |

示例：

```json
{
    "code": 10003,
    "msg": "手机号格式错误",
    "data": null,
    "success": false,
    "trace_id": "5f8a2c1e-9b4d-4a6f-8e2d-7c1b5a9e0d3f"
}
```

#### 5.2.3 认证授权（20000 段）

| Code | 含义 | HTTP 状态码 |
| :---: | --- | :---: |
| 20001 | 未登录 | 401 |
| 20002 | Token失效 | 401 |
| 20003 | Token错误 | 401 |
| 20004 | 登录已过期 | 401 |
| 20005 | 无访问权限 | 403 |
| 20006 | 账号被禁用 | 403 |
| 20007 | 账号被冻结 | 403 |
| 20008 | 密码错误 | 401 |

示例：

```json
{
    "code": 20001,
    "msg": "请先登录",
    "data": null,
    "success": false,
    "trace_id": "5f8a2c1e-9b4d-4a6f-8e2d-7c1b5a9e0d3f"
}
```

#### 5.2.4 数据相关（30000 段）

| Code | 含义 | HTTP 状态码 |
| :---: | --- | :---: |
| 30001 | 数据不存在 | 404 |
| 30002 | 数据已删除 | 404 |
| 30003 | 数据重复 | 409 |
| 30004 | 数据状态异常 | 409 |
| 30005 | 数据已锁定 | 409 |
| 30006 | 数据关联存在 | 409 |
| 30007 | 数据校验失败 | 422 |
| 30008 | 数据版本冲突 | 409 |

示例：

```json
{
    "code": 30008,
    "msg": "数据已被他人修改，请刷新后重试",
    "data": null,
    "success": false,
    "trace_id": "5f8a2c1e-9b4d-4a6f-8e2d-7c1b5a9e0d3f"
}
```

#### 5.2.5 业务相关（40000 段）

| Code | 含义 | HTTP 状态码 |
| :---: | --- | :---: |
| 40001 | 操作失败 | 400 |
| 40002 | 当前状态不可操作 | 409 |
| 40003 | 审批未通过 | 400 |
| 40004 | 库存不足 | 400 |
| 40005 | 金额超限 | 400 |
| 40006 | 超出配额 | 400 |
| 40007 | 已提交审核 | 400 |
| 40008 | 已完成不可修改 | 409 |
| 40009 | 重复提交 | 409 |
| 40010 | 超出业务规则限制 | 400 |

示例：

```json
{
    "code": 40009,
    "msg": "请勿重复提交",
    "data": null,
    "success": false,
    "trace_id": "5f8a2c1e-9b4d-4a6f-8e2d-7c1b5a9e0d3f"
}
```

#### 5.2.6 第三方服务（50000 段）

| Code | 含义 | HTTP 状态码 |
| :---: | --- | :---: |
| 50001 | 微信接口异常 | 503 |
| 50002 | 支付宝接口异常 | 503 |
| 50003 | 短信发送失败 | 503 |
| 50004 | 邮件发送失败 | 503 |
| 50005 | OSS上传失败 | 503 |
| 50006 | Redis连接失败 | 503 |
| 50007 | MQ消息发送失败 | 503 |
| 50008 | 第三方接口超时 | 503 |

#### 5.2.7 数据库异常（60000 段）

| Code | 含义 | HTTP 状态码 |
| :---: | --- | :---: |
| 60001 | 数据库连接失败 | 500 |
| 60002 | SQL执行失败 | 500 |
| 60003 | 事务提交失败 | 500 |
| 60004 | 事务回滚 | 500 |
| 60005 | 唯一索引冲突 | 500 |
| 60006 | 外键约束失败 | 500 |
| 60007 | 死锁异常 | 500 |
| 60008 | 数据库超时 | 500 |

示例：

```json
{
    "code": 60005,
    "msg": "数据重复，请检查后提交",
    "data": null,
    "success": false,
    "trace_id": "5f8a2c1e-9b4d-4a6f-8e2d-7c1b5a9e0d3f"
}
```

#### 5.2.8 系统异常（90000 段）

| Code | 含义 | HTTP 状态码 |
| :---: | --- | :---: |
| 90001 | 系统异常 | 500 |
| 90002 | 未知错误 | 500 |
| 90003 | 程序运行异常 | 500 |
| 90004 | 服务繁忙 | 500 |
| 90005 | 系统维护中 | 503 |
| 90006 | 配置错误 | 500 |
| 90007 | 文件读写失败 | 500 |
| 90008 | 服务器内部错误 | 500 |

示例：

```json
{
    "code": 90001,
    "msg": "系统异常，请联系管理员",
    "data": null,
    "success": false,
    "trace_id": "5f8a2c1e-9b4d-4a6f-8e2d-7c1b5a9e0d3f"
}
```

---

## 六、单元测试规范（概要）

**完整详细规范见独立文件：`后端单元测试规范（laravel版）.md`（本目录下），开发前必须阅读。**

### 6.1 硬性红线：禁止使用真实数据库进行测试（最高优先级）

1. **禁止在 `.env`（开发/生产实际使用）指向的数据库上运行任何测试**；禁止测试连接四要素从 `.env` 继承并指向同一实例。
2. 必须创建独立 `Backend/.env.testing`，**完整**定义 `DB_HOST / DB_PORT / DB_USERNAME / DB_PASSWORD / DB_DATABASE`，测试库使用独立测试库（当前为 `critical_care_test`），库名须包含 `test`，不得与任何业务库同名。
3. 在 `tests/TestCase.php::setUp()` 增加"护城河"校验：当前库名等于 `.env` 真实业务库名 或 `app.env !== testing` 时，立即抛异常拒绝运行。

### 6.2 每个接口完成后必须编写测试用例

接口开发完成、联调前，必须覆盖以下场景：

- **认证与权限**：未登录 401、token 失效、越权数据隔离。
- **参数校验**：必填缺失、空值、类型错误、格式错误、边界值、非法枚举。
- **业务规则**：正常流程、资源不存在、重复/唯一冲突、非法状态流转、级联联动。
- **列表与分页**：默认/指定分页、各过滤条件独立与组合、排序、软删除、数据权限。
- **写操作落库**：`assertDatabaseHas` / `assertDatabaseMissing`、事务失败无脏数据。

### 6.3 测试代码规范

- 目录 `tests/Feature/{Module}/{功能}Test.php`，方法命名 `test_场景_期望`。
- 统一 `use DatabaseTransactions;`（共享测试库禁止 `RefreshDatabase`，避免 `migrate:fresh` 删库）；登录辅助方法封装复用。
- 断言统一结构 `code / success / msg / data`，关键字段用 `assertJsonPath`，落库用 `assertDatabaseHas / assertDatabaseMissing`。
- 禁止依赖执行顺序、只写成功路径、`sleep()`、真实网络/第三方调用。

### 6.4 运行与验收

- `php artisan test` 全绿方可上线 / 提交；`--filter XxxTest` 定向跑单个文件。
- **新增接口未补测试不得视为完成开发。**

### 6.5 测试环境整改

新建 `.env.testing`（完整四要素）→ 调整 `phpunit.xml` 依赖 `.env.testing` → `TestCase::setUp()` 加护城河校验。
