# Redis（Valkey）部署与接入

对应方案：《Redis 引入方案 V1.0》（`docs/数据库设计/Redis引入方案_V1.0.md`）。

代码侧已完成的部分：

| 内容 | 位置 |
| --- | --- |
| 客户端依赖 | `composer.json` → `predis/predis ^2.0`（服务器无需装 phpredis 扩展） |
| 连接与库号 | `config/database.php` → `redis.default`（库 0，队列/锁）、`redis.cache`（库 1，缓存） |
| 缓存与队列驱动 | `config/cache.php`、`config/queue.php` |
| 键与 TTL | `app/Support/Cache/CacheKey.php`、`CacheTtl.php` |
| 缓存降级入口 | `app/Support/Cache/CacheStore.php` |
| 健康检查 | `php artisan redis:health [--queue]` |

## 一、服务端

```bash
# Debian/Ubuntu 示例
apt install valkey
cp deploy/valkey.conf.example /etc/valkey/valkey.conf
# 改三处：requirepass、dir、日志目录属主
systemctl enable --now valkey
```

关键项（配置文件中已写好，核对即可）：

- `maxmemory 512mb` + `maxmemory-policy noeviction`：队列任务与并发锁不能被逐出，写满就报错，靠 TTL 与预警处理；
- `appendonly yes` + `appendfsync everysec`：重启不丢队列任务；
- `save 900 1`：RDB 兜底；
- `bind 127.0.0.1`（或加内网地址）、`protected-mode yes`：不对外暴露。

## 二、应用侧

`.env` 按 `.env.example` 填：

```
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=<与服务端 requirepass 一致>
REDIS_DB=0
REDIS_CACHE_DB=1
REDIS_PREFIX=
```

- 库号分工：0 放队列、锁、幂等键；1 放缓存。清缓存不会连带清掉在跑的任务。
- `REDIS_PREFIX` 只在同一台 Valkey 上跑多套环境时填，形如 `eccis-dev:`（带冒号）。
- 改完执行 `php artisan config:cache`（若已启用配置缓存）。

## 三、自检

```bash
php artisan redis:health            # 连通性、读写、内存水位、AOF
php artisan redis:health --queue    # 追加各队列积压
```

正常输出示例：

```
连接：正常（0.6 ms，PING + 写读删通过）
版本：8.0.x
内存：12.4M / 512.0M，淘汰策略 noeviction
持久化：AOF 已开启
```

退出码 1 表示连不上或写读不通，可直接接监控。

## 四、队列 worker 与调度

```bash
# 常驻进程，见 deploy/eccis-queue.conf.example
php artisan queue:work redis --queue=ingest,notify,export,audit,default --sleep=1 --tries=3 --max-time=3600

# 每分钟一次，见 deploy/crontab.example
* * * * * cd /data/www/eccis && php artisan schedule:run >> /dev/null 2>&1
```

`config/queue.php` 的 `retry_after` 设为 1900 秒，必须大于最长任务超时（export 类 1800 秒），否则任务还没跑完就会被另一个 worker 重新取出重复执行。调整导出超时时，两处要同步改。

## 五、降级行为

| 场景 | 行为 |
| --- | --- |
| 缓存读写失败 | `CacheStore` 捕获异常、每进程记一条 `exception` 日志，直接回源数据库，接口不因缓存报错 |
| Redis 连接异常 | 未捕获的异常统一返回业务码 `50006` |
| 锁拿不到 | 抛 `40009/409`，配合状态机二次校验防重复动作 |
| 队列不可用 | 导出、通知、接入旁路任务无法投递，属唯一硬依赖，必须告警 |

`CacheStore` 只包缓存。锁与幂等键有互斥语义，不能降级成「拿不到就放行」，不要走 `CacheStore`。

## 六、排障

| 现象 | 排查 |
| --- | --- |
| 启动报 `Connection refused` | 服务未起 / 端口不对 / `bind` 未含应用地址 |
| 报 `NOAUTH` | `.env` 的 `REDIS_PASSWORD` 与服务端 `requirepass` 不一致 |
| 报 `OOM command not allowed` | 已达 `maxmemory`，看 `redis:health` 内存水位，先扩容或降 TTL |
| 任务重复执行 | `retry_after` 小于任务实际耗时，或 worker 被 `stopwaitsecs` 强杀 |
| 缓存键出现双前缀 | `CACHE_PREFIX` 不应设置，键已由 `CacheKey` 带 `eccis:` 层级 |
