#!/usr/bin/env bash
# Update aplikasi di server (tanpa sudo): ambil kode terbaru, cek lingkungan, jalankan migration,
# pasang/perbarui timer job harian (systemd --user).
#   cd ~/apps/ntp-internship-management && bash deploy/update.sh
# OPcache memeriksa perubahan file otomatis, jadi php-fpm tidak perlu di-restart.
set -euo pipefail
cd "$(dirname "$0")/.."

git pull --ff-only
php scripts/check-env.php
php scripts/migrate.php

# Job harian: sinkronisasi penempatan, rekonsiliasi kuota, backup (00.15 WIB).
if command -v systemctl >/dev/null 2>&1 && systemctl --user show-environment >/dev/null 2>&1; then
  mkdir -p "$HOME/.config/systemd/user"
  cp deploy/systemd/ntp-internship-daily.service deploy/systemd/ntp-internship-daily.timer "$HOME/.config/systemd/user/"
  systemctl --user daemon-reload
  systemctl --user enable --now ntp-internship-daily.timer >/dev/null
  echo "Timer harian: $(systemctl --user list-timers ntp-internship-daily.timer --no-legend | awk '{print $1, $2, $3}')"
fi
echo "Update selesai: $(git log --oneline -1)"
