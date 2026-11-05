#!/usr/bin/env bash
# 服务器端后置部署脚本（GitHub Actions 每次部署最后一步远程执行）。
# 职责仅限：装依赖、重建缓存、平滑重启队列/PHP-FPM。
# 红线：不执行 migrate / seeder / 任何 SQL——表结构变更走「数据库变更记录」人工执行。
set -euo pipefail

APP_DIR=/www/wwwroot/eccis-platform/Backend
cd "$APP_DIR"

# 1. 生产依赖（排除 dev），服务器 1G 内存可承受
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# 2. 重建 Laravel 缓存
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 3. storage 公共软链（首次部署需要，已存在则跳过）
php artisan storage:link || true

# 4. 平滑重启队列消费进程（若使用 redis 队列）
php artisan queue:restart || true

# 5. 重载 PHP-FPM（宝塔路径，存在才执行）
if [ -f /etc/init.d/php-fpm-84 ]; then
  /etc/init.d/php-fpm-84 reload
fi

echo "[deploy.sh] 完成：$(date '+%F %T')"
