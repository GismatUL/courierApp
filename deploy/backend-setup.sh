#!/usr/bin/env bash
# One-time setup of the Fornex server for the Laravel backend (run as root).
# Installs Docker, lets the "deploy" user run it, creates /var/www/kuryer-api
# with a production .env (random APP_KEY and DB password) and shared storage,
# and adds a `kuryer-artisan` helper for running artisan commands.
set -euo pipefail

BASE=/var/www/kuryer-api
DEPLOY_USER=deploy
PUBLIC_IP=2.58.65.153
API_PORT=8010
PHP_UID=82   # www-data in the php:*-alpine image

# 1. Docker + Compose plugin
if ! command -v docker >/dev/null 2>&1; then
  apt-get update
  apt-get install -y docker.io docker-compose-v2
fi
systemctl enable --now docker
usermod -aG docker "$DEPLOY_USER"

# 2. Folders
mkdir -p "$BASE/releases" \
         "$BASE/shared/storage/app/public" \
         "$BASE/shared/storage/framework/cache/data" \
         "$BASE/shared/storage/framework/sessions" \
         "$BASE/shared/storage/framework/views" \
         "$BASE/shared/storage/logs"
chown -R "$DEPLOY_USER:$DEPLOY_USER" "$BASE"
chown -R "$PHP_UID:$PHP_UID" "$BASE/shared/storage"

# 3. Production .env (created once, never overwritten)
ENV_FILE="$BASE/shared/.env"
if [ ! -f "$ENV_FILE" ]; then
  APP_KEY="base64:$(openssl rand -base64 32)"
  DB_PASS="$(openssl rand -hex 20)"
  cat > "$ENV_FILE" <<EOF
APP_NAME=Kuryer.net
APP_ENV=production
APP_KEY=$APP_KEY
APP_DEBUG=false
APP_URL=http://$PUBLIC_IP:$API_PORT

# Website (frontend) on port 80 of the same IP
FRONTEND_URL=http://$PUBLIC_IP
SANCTUM_STATEFUL_DOMAINS=$PUBLIC_IP
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=false

APP_LOCALE=az
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=kuryer
DB_USERNAME=kuryer
DB_PASSWORD=$DB_PASS

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
CACHE_STORE=database

MAIL_MAILER=log
MAIL_FROM_ADDRESS="info@kuryer.net"
MAIL_FROM_NAME="Kuryer.net"

# Leave empty; create the admin with: kuryer-artisan admin:create
ADMIN_NAME="Super Admin"
ADMIN_EMAIL=
ADMIN_PASSWORD=
EOF
fi
chown "$DEPLOY_USER:$PHP_UID" "$ENV_FILE"
chmod 640 "$ENV_FILE"

# 4. Helper: kuryer-artisan <command>   (e.g. kuryer-artisan migrate:status)
cat > /usr/local/bin/kuryer-artisan <<'EOF'
#!/usr/bin/env bash
exec docker compose -p kuryer-api --env-file /var/www/kuryer-api/shared/.env \
  -f /var/www/kuryer-api/current/docker/production/compose.yaml \
  exec -u www-data app php artisan "$@"
EOF
chmod 755 /usr/local/bin/kuryer-artisan

# 5. Host firewall (only if ufw is active)
if command -v ufw >/dev/null 2>&1 && ufw status | grep -q "Status: active"; then
  ufw allow 80/tcp
  ufw allow "$API_PORT/tcp"
fi

echo
echo "Backend setup done."
echo "  Admin panel + API will be at http://$PUBLIC_IP:$API_PORT after the first deploy."
echo "  Open ports 80 and $API_PORT in the Fornex Firewall tab if it is enabled."
