#!/bin/bash
# 拾光咖啡 · 容器启动脚本
# 作用：补齐运行时配置 -> 建库建表 -> 首次启动灌演示数据 -> 启动 Apache
set -e
cd /var/www/html

export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG="${APP_DEBUG:-false}"
# APP_KEY 不写死在仓库里：优先使用平台注入值；未提供时每次启动随机生成。
# Render Blueprint 的 generateValue 给的是 32 字节随机数的纯 base64（无 base64: 前缀），
# 这里统一规范化，保证 Laravel AES-256-CBC 能正确解析。
if [ -z "${APP_KEY:-}" ]; then
    APP_KEY="base64:$(head -c 32 /dev/urandom | base64 | tr -d '\n')"
elif [[ "${APP_KEY}" != base64:* ]] && printf '%s' "${APP_KEY}" | base64 -d >/dev/null 2>&1; then
    APP_KEY="base64:${APP_KEY}"
fi
export APP_KEY
export APP_URL="${RENDER_EXTERNAL_URL:-${APP_URL:-http://localhost}}"
export APP_LOCALE="${APP_LOCALE:-zh_CN}"
export APP_FALLBACK_LOCALE="${APP_FALLBACK_LOCALE:-zh_CN}"
export APP_TIMEZONE="${APP_TIMEZONE:-Asia/Shanghai}"
export LOG_CHANNEL="${LOG_CHANNEL:-stderr}"

# 演示环境统一使用 SQLite（免费套餐没有 MySQL 实例；数据库文件随容器重建）
export DB_CONNECTION=sqlite
export DB_DATABASE=/var/www/html/database/database.sqlite
export DB_FOREIGN_KEYS=true

# 没有 .env 时先用示例文件兜底，上面 export 的变量优先级更高
[ -f .env ] || cp .env.example .env

mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache database || true
chmod -R 775 storage bootstrap/cache database || true

touch "$DB_DATABASE"
chown www-data:www-data "$DB_DATABASE" || true

# 平台会注入 PORT，让 Apache 监听它
PORT="${PORT:-8080}"
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

php artisan config:clear >/dev/null 2>&1 || true
php artisan migrate --force --no-interaction
php tools/seed_if_empty.php || true

echo ">>> 拾光咖啡已就绪，监听 0.0.0.0:${PORT}"
exec apache2-foreground
