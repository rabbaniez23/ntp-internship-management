#!/usr/bin/env bash
# Update aplikasi di server (tanpa sudo): ambil kode terbaru, cek lingkungan, jalankan migration.
#   cd ~/apps/ntp-internship-management && bash deploy/update.sh
# OPcache memeriksa perubahan file otomatis, jadi php-fpm tidak perlu di-restart.
set -euo pipefail
cd "$(dirname "$0")/.."

git pull --ff-only
php scripts/check-env.php
php scripts/migrate.php
echo "Update selesai: $(git log --oneline -1)"
