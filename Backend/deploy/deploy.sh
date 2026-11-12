#!/usr/bin/env bash
# 服务器端后置部署脚本（GitHub Actions 每次部署最后一步远程执行）。
# 职责仅限：装依赖、重建缓存、平滑重启队列/PHP-FPM。
# 红线：不执行 migrate / seeder / 任何 SQL——表结构变更走「数据库变更记录」人工执行。
set -euo pipefail

APP_DIR=/www/wwwroot/eccis-platform/Backend
cd "$APP_DIR"

# 0. 线上禁止存在测试环境文件：服务器若设置了 APP_ENV=testing，
#    Laravel 会优先加载 .env.testing，导致主系统误连 critical_care_test。
rm -f .env.testing

# 1. 生产依赖（排除 dev），服务器 1G 内存可承受
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# 2. 重建 Laravel 缓存
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 2.1 打印生效数据库并拦截测试库，避免线上误连
EFFECTIVE_DB=$(php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo config("database.connections.pgsql.database");' 2>/dev/null | tr -d '[:space:]' || true)
echo "[deploy.sh] 生效数据库：${EFFECTIVE_DB:-<unknown>}"
if [[ "$EFFECTIVE_DB" == *_test ]]; then
  php artisan config:clear || true
  echo "[deploy.sh] 错误：当前连接测试库 $EFFECTIVE_DB，请检查服务器 .env 的 DB_DATABASE" >&2
  exit 1
fi

# 3. storage 公共软链（首次部署需要，已存在则跳过）
php artisan storage:link || true

# 4. 平滑重启队列消费进程（若使用 redis 队列）
php artisan queue:restart || true

# 5. 重载 PHP-FPM（宝塔路径，存在才执行）
if [ -f /etc/init.d/php-fpm-84 ]; then
  /etc/init.d/php-fpm-84 reload
fi

echo "[deploy.sh] 完成：$(date '+%F %T')"
