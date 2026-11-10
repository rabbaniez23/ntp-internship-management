#!/usr/bin/env bash
# Jalankan di hp-server untuk memperbarui website ke versi terbaru di GitHub.
#   ssh hp-server 'bash ~/apps/ntp-internship-management/deploy/update.sh'
set -euo pipefail
cd "$HOME/apps/ntp-internship-management"
git pull --ff-only
systemctl --user restart ntp-internship
systemctl --user --no-pager status ntp-internship | head -5
