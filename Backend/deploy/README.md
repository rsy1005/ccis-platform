# ECCIS 部署说明（宝塔服务器 47.108.175.101）

自动化链路：`push main` → GitHub Actions rsync 后端源码 → 服务器执行 `Backend/deploy/deploy.sh`。前端由前端同学另行部署，不在本流水线内。

## 一、仓库 Secrets（Settings → Secrets and variables → Actions）

| Secret 名 | 值 |
|---|---|
| `DEPLOY_HOST` | `47.108.175.101` |
| `DEPLOY_PORT` | `22` |
| `DEPLOY_USER` | `root`（或专用部署账号） |
| `SSH_PRIVATE_KEY` | 部署私钥全文（ed25519，见下） |

## 二、服务器一次性准备（宝塔终端或 SSH）

```bash
# 1. 1G 内存加 swap（必做，防 composer 卡死）
fallocate -l 2G /swapfile && chmod 600 /swapfile \
  && mkswap /swapfile && swapon /swapfile \
  && echo '/swapfile none swap sw 0 0' >> /etc/fstab

# 2. 宝塔面板安装：Nginx + PHP 8.4（扩展勾选 pdo_pgsql、redis、fileinfo、bcmath、mbstring）+ Composer

# 3. 部署公钥（GitHub Actions 登录用，公钥由维护者提供）
mkdir -p ~/.ssh && echo '<deploy.pub 内容>' >> ~/.ssh/authorized_keys && chmod 600 ~/.ssh/authorized_keys

# 4. 首次目录与 .env（只做一次，之后 rsync 不覆盖）
mkdir -p /www/wwwroot/eccis-platform/Backend /www/wwwroot/eccis-platform/Front/dist
cat > /www/wwwroot/eccis-platform/Backend/.env <<'EOF'
APP_NAME=ECCIS
APP_ENV=production
APP_DEBUG=false
APP_KEY=            # 首次执行 php artisan key:generate 填入
APP_URL=http://47.108.175.101
DB_CONNECTION=pgsql
DB_HOST=62.234.128.72
DB_PORT=5432
DB_DATABASE=critical_care_test
DB_USERNAME=<填写>
DB_PASSWORD=<填写>
REDIS_HOST=62.234.128.72
REDIS_PORT=6379
QUEUE_CONNECTION=redis
JWT_SECRET=         # 首次执行 php artisan jwt:secret 填入
EOF
```

## 三、Nginx 站点（宝塔添加站点后按此改配置）

见 `Backend/deploy/nginx-eccis.conf.example`：前端静态 `Front/dist`，`/api` 反代到 Laravel。

## 四、红线（务必遵守）

- 流水线**不跑 migrate / seeder / 任何 SQL**，表结构变更走「数据库变更记录」脚本人工执行
- `.env` 永不入库；密钥只存 GitHub Secrets
