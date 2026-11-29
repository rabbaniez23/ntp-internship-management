# Runbook operasi — NTP Internship Management

Panduan untuk developer atau admin server. Pengguna akhir cukup memakai buku panduan di `panduan/`.

## Ringkasan lingkungan

| Komponen | Nilai (hp-server) |
| --- | --- |
| Kode | `~/apps/ntp-internship-management` (git, cabang `main`) |
| Web | Nginx `127.0.0.1:8090` → PHP-FPM 8.3, pool khusus yang berjalan sebagai user aplikasi |
| Database | MariaDB 10.11, database & user `ntp_internship` (password ada di `config/config.local.php`) |
| Berkas privat | `storage/private/` (di luar `public/`, mode 700) |
| Log aplikasi | `storage/logs/app-YYYY-MM-DD.log`, error PHP di `storage/logs/php-error.log` |
| Akses publik | Tailscale Funnel `https://hp-server.tail1013a2.ts.net:8443/` |
| Job harian | `systemctl --user` timer `ntp-internship-daily.timer`, jalan pukul 00.15 WIB |

## Pemasangan pertama

```bash
git clone https://github.com/rabbaniez23/ntp-internship-management.git ~/apps/ntp-internship-management
cd ~/apps/ntp-internship-management
sudo bash deploy/setup-server.sh     # nginx, php-fpm, database, config.local.php (sekali)
bash deploy/update.sh                # migrate + timer harian
php scripts/seed-base.php            # persyaratan berkas
php scripts/create-hr.php            # akun HR pengelola pertama (produksi)
# atau, khusus demo:  php scripts/seed-demo.php   (butuh demo_mode = true)
```

## Update rutin

```bash
cd ~/apps/ntp-internship-management && bash deploy/update.sh
```

Skrip ini melakukan `git pull`, cek lingkungan, migration baru, dan memperbarui timer. PHP-FPM tidak perlu di-restart.

## Pemeriksaan kesehatan

```bash
curl -s http://127.0.0.1:8090/health        # {"ok":true,"db":"ok",...}
php scripts/check-env.php                    # versi PHP, extension, folder storage, koneksi DB
systemctl --user list-timers ntp-internship-daily.timer
journalctl --user -u ntp-internship-daily.service -n 50
tail -n 50 storage/logs/app-$(date +%F).log
```

Setiap error di log punya `request=<id>`. ID yang sama tampil di halaman error pengguna, jadi laporan pengguna bisa dicocokkan dengan baris log.

## Job harian (`scripts/daily.php`)

- Penempatan berstatus **aktif** yang melewati tanggal selesai diubah menjadi **menunggu penyelesaian**. Job ini tidak pernah memulai magang, menolak lamaran, atau melepas kuota secara otomatis.
- Angka kuota (`used_count`) dicocokkan dengan ledger `quota_allocations`. Bila ada selisih, angka diperbaiki dan peringatan dicatat di log.
- Data teknis lama dibersihkan: percobaan login lebih dari 7 hari, kunci operasi lebih dari 30 hari, dan token reset yang kedaluwarsa atau sudah dipakai.

Menjalankan manual: `php scripts/daily.php`. Aman dijalankan berulang kali.

## Backup & restore

Backup otomatis berjalan setelah job harian ke `~/backups/ntp-internship/<tanggal>/`. Yang disimpan hanya 14 backup terbaru.

| File | Isi |
| --- | --- |
| `db.sql.gz` | Dump database (transaksi konsisten) |
| `files.tar.gz` | Folder `storage/private` (berkas PDF) |
| `version.txt` | Commit aplikasi saat backup |
| `SHA256SUMS` | Checksum untuk verifikasi |

Backup manual: `bash scripts/backup.sh`

Restore ke server yang sama atau server baru:

```bash
cd ~/backups/ntp-internship/<tanggal> && sha256sum -c SHA256SUMS
cd ~/apps/ntp-internship-management
git checkout $(cut -d' ' -f1 ~/backups/ntp-internship/<tanggal>/version.txt)   # opsional: versi kode yang sama
export MYSQL_PWD='<password dari config.local.php>'
gunzip -c ~/backups/ntp-internship/<tanggal>/db.sql.gz | mariadb -u ntp_internship ntp_internship
tar -xzf ~/backups/ntp-internship/<tanggal>/files.tar.gz -C ~/apps/ntp-internship-management
php scripts/migrate.php && php scripts/daily.php
```

Salin juga backup ke luar server, misalnya ke laptop atau penyimpanan organisasi, secara berkala.

## Akun & akses

- **Akun HR pertama:** `php scripts/create-hr.php` (interaktif, password minimal 12 karakter).
- **Akun HR/departemen berikutnya:** menu *Pengaturan → Akun internal* oleh HR pengelola. Sistem menampilkan tautan pembuatan password yang hanya muncul sekali dan berlaku 24 jam. Kirim tautan itu lewat kanal resmi.
- **Lupa password:** HR pengelola memakai tombol *Tautan reset* setelah memverifikasi identitas pemilik akun.
- **Menonaktifkan akun:** sesi yang sedang berjalan langsung berakhir. Akun pembimbing yang masih aktif membimbing harus diganti pembimbingnya dulu.

## Mode demo vs produksi

`config/config.local.php`:

| Kunci | Demo | Produksi |
| --- | --- | --- |
| `app.demo_mode` | `true`: tombol *Masuk cepat* tampil dan `seed-demo.php` diizinkan | **`false`** |
| `app.debug` | `false` | `false` |
| `session.secure_cookie` | `true` (HTTPS) | `true` |

Sebelum dipakai sungguhan:
1. Set `demo_mode` ke `false`.
2. Kosongkan data demo: buat database baru, lalu jalankan `migrate.php` dan `seed-base.php`.
3. Buat akun HR asli dengan `create-hr.php`.
4. Atur departemen dan kuota tahun berjalan dari menu HR.

## Gangguan umum

| Gejala | Pemeriksaan |
| --- | --- |
| 502 Bad Gateway | `systemctl status php8.3-fpm`; cek `storage/logs/php-error.log` |
| `/health` → db error | `systemctl status mariadb`; cek kredensial di `config.local.php` |
| Upload gagal "terlalu besar" | Batas 10 MB per file (aturan aplikasi); nginx 12M, PHP-FPM `upload_max_filesize=10M` |
| Angka kuota tidak cocok | `php scripts/daily.php` (rekonsiliasi), lalu cek audit `quota.*` |
| Pengguna terkunci setelah salah password | Tunggu 15 menit (5 percobaan per akun + IP) |
