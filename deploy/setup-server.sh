#!/usr/bin/env bash
# Setup sekali di server Ubuntu/Debian/Mint: Nginx + PHP-FPM + database MariaDB.
# Jalankan dari folder aplikasi sebagai user biasa lewat sudo:
#
#   cd ~/apps/ntp-internship-management
#   sudo bash deploy/setup-server.sh
#
# Aman dijalankan ulang: paket, config, dan database yang sudah ada tidak dirusak.
# Variabel opsional: PORT (default 8090), APP_URL, DB_NAME (default ntp_internship), DEMO_MODE (true/false).
set -euo pipefail

if [ "$(id -u)" -ne 0 ] || [ -z "${SUDO_USER:-}" ] || [ "$SUDO_USER" = root ]; then
  echo "Jalankan dengan sudo dari akun pemilik aplikasi: sudo bash deploy/setup-server.sh" >&2
  exit 1
fi

APP_USER="$SUDO_USER"
APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
APP_HOME="$(getent passwd "$APP_USER" | cut -d: -f6)"
PORT="${PORT:-8090}"
APP_URL="${APP_URL:-https://hp-server.tail1013a2.ts.net:8443}"
DB_NAME="${DB_NAME:-ntp_internship}"
DB_USER="${DB_USER:-ntp_internship}"
DEMO_MODE="${DEMO_MODE:-true}"
SITE=ntp-internship
PHPV=8.3
SOCK="/run/php/php${PHPV}-fpm-${SITE}.sock"

echo "==> Aplikasi : $APP_DIR (user $APP_USER)"
echo "==> Port     : 127.0.0.1:$PORT"

echo "==> 1/6 Paket nginx, PHP $PHPV, acl"
apt-get update -qq
DEBIAN_FRONTEND=noninteractive apt-get install -y -qq nginx acl \
  "php${PHPV}-fpm" "php${PHPV}-cli" "php${PHPV}-mysql" "php${PHPV}-mbstring" "php${PHPV}-intl" >/dev/null

echo "==> 2/6 Pool PHP-FPM (berjalan sebagai $APP_USER)"
sed -e "s|__SITE__|$SITE|g" -e "s|__USER__|$APP_USER|g" -e "s|__SOCK__|$SOCK|g" -e "s|__APP_DIR__|$APP_DIR|g" \
  "$APP_DIR/deploy/php-fpm-pool.conf" > "/etc/php/${PHPV}/fpm/pool.d/${SITE}.conf"

echo "==> 3/6 Site nginx"
sed -e "s|__PORT__|$PORT|g" -e "s|__APP_DIR__|$APP_DIR|g" -e "s|__SOCK__|$SOCK|g" \
  "$APP_DIR/deploy/nginx-site.conf" > "/etc/nginx/sites-available/${SITE}"
ln -sf "/etc/nginx/sites-available/${SITE}" "/etc/nginx/sites-enabled/${SITE}"
# Site bawaan nginx (port 80) tidak dipakai.
rm -f /etc/nginx/sites-enabled/default
# nginx (www-data) perlu menembus home 750 untuk membaca public/ (hanya izin lewat, bukan baca isi).
setfacl -m u:www-data:x "$APP_HOME"
d="$APP_DIR"
while [ "$d" != "$APP_HOME" ] && [ "$d" != "/" ]; do setfacl -m u:www-data:x "$d"; d="$(dirname "$d")"; done
setfacl -R -m u:www-data:rX "$APP_DIR/public"
setfacl -R -d -m u:www-data:rX "$APP_DIR/public"

echo "==> 4/6 Database MariaDB '$DB_NAME'"
CONF="$APP_DIR/config/config.local.php"
if [ -f "$CONF" ]; then
  echo "    config.local.php sudah ada — database & password tidak diubah."
else
  DB_PASS="$(head -c 32 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 32)"
  mariadb <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL
  install -o "$APP_USER" -g "$APP_USER" -m 600 /dev/null "$CONF"
  cat > "$CONF" <<PHP
<?php
// Dibuat oleh deploy/setup-server.sh — berisi rahasia, jangan di-commit.
return [
    'app' => [
        'env'       => 'production',
        'url'       => '${APP_URL}',
        'debug'     => false,
        'demo_mode' => ${DEMO_MODE},
    ],
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => '${DB_NAME}',
        'user' => '${DB_USER}',
        'pass' => '${DB_PASS}',
    ],
    'session' => [
        'secure_cookie' => $( [[ "$APP_URL" == https://* ]] && echo true || echo false ),
    ],
];
PHP
  echo "    config/config.local.php dibuat (mode 600)."
fi

echo "==> 5/6 Folder storage"
install -d -o "$APP_USER" -g "$APP_USER" -m 700 "$APP_DIR/storage" "$APP_DIR/storage/private" "$APP_DIR/storage/logs" "$APP_DIR/storage/sessions"

echo "==> 6/6 Matikan server statis lama di port $PORT, nyalakan nginx + php-fpm"
APP_UID="$(id -u "$APP_USER")"
if runuser -u "$APP_USER" -- env XDG_RUNTIME_DIR="/run/user/$APP_UID" systemctl --user is-enabled ntp-internship >/dev/null 2>&1; then
  runuser -u "$APP_USER" -- env XDG_RUNTIME_DIR="/run/user/$APP_UID" systemctl --user disable --now ntp-internship || true
  echo "    service lama ntp-internship (python) dimatikan."
fi
"php-fpm${PHPV}" -t
nginx -t
systemctl enable --now "php${PHPV}-fpm" nginx >/dev/null
systemctl restart "php${PHPV}-fpm"
systemctl reload nginx

echo
echo "Selesai. Langkah berikutnya (tanpa sudo):"
echo "  cd $APP_DIR && bash deploy/update.sh"
echo "  php scripts/seed-base.php && php scripts/seed-demo.php   # data demo (sekali)"
echo "  curl -s http://127.0.0.1:$PORT/health"
