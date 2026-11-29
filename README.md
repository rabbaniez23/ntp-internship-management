# NTP Internship Management

Sistem rekrutmen dan pengelolaan magang untuk PT Nusantara Turbin dan Propulsi: pendaftaran,
pemeriksaan berkas oleh HR dan departemen, pertemuan, kuota tahunan, penempatan, laporan
mingguan, dan laporan akhir.

**Demo:** https://hp-server.tail1013a2.ts.net:8443/

## Status

| Fase | Isi | Status |
| --- | --- | --- |
| 0 | Fondasi PHP, konfigurasi, koneksi database, `/health` | Selesai |
| 1 | Database (28 tabel), login/registrasi, session aman, hak akses per role | Selesai |
| 2 | Form lamaran 4 langkah, upload PDF privat, kirim, review HR & departemen, revisi bervers, notifikasi, audit | Selesai |
| 3–7 | Pertemuan, kuota & penempatan, laporan, dashboard/admin, UAT | Belum. Halamannya masih menampilkan data contoh |

Rencana lengkap ada di `NTP_Internship_Project_Brief/docs/09_IMPLEMENTATION_PLAN.md`.

## Stack

HTML, CSS, JavaScript murni, PHP native 8.3+, MySQL 8.4 / MariaDB 10.11. Tidak memakai framework,
Composer, atau npm (`NTP_Internship_Project_Brief/AI_CODING_GUIDE.md`, keputusan C-14).

## Struktur

| Folder | Isi |
| --- | --- |
| `public/` | Satu-satunya folder yang bisa diakses web: `index.php` (dispatcher) dan `assets/` |
| `app/Controllers` | Menerima request, memanggil service, merender view |
| `app/Services` | Aturan bisnis: lamaran, review, auth, file, notifikasi, audit |
| `app/Repositories` | Query database (PDO, prepared statement) |
| `app/Policies` | Hak akses per role dan scope departemen |
| `app/Support` | Router, Request/Response, Db, Session, CSRF, View, Config, dan lainnya |
| `app/Views` | Template PHP. Markup dan CSS sama dengan prototype |
| `routes/web.php` | Daftar route GET/POST (mengikuti `docs/08_ROUTE_CONTRACTS.md`) |
| `database/migrations` | Skema SQL bernomor |
| `scripts/` | `migrate.php`, `seed-base.php`, `seed-demo.php`, `create-hr.php`, `check-env.php` |
| `storage/` | Berkas PDF privat, session, dan log. Tidak masuk git dan berada di luar `public/` |
| `tests/run.php` | Test otomatis tanpa framework, memakai database `<nama>_test` terpisah |
| `deploy/` | Setup Nginx + PHP-FPM + MariaDB, dan skrip update |
| `panduan/` | Buku panduan pengguna (PDF), screenshot, dan flowchart |

## Menjalankan di komputer lokal (Laragon / XAMPP)

```bash
cp config/config.example.php config/config.local.php   # lalu sesuaikan db.*, set demo_mode => true
php scripts/check-env.php
php scripts/migrate.php --create      # membuat database bila belum ada, lalu semua tabel
php scripts/seed-base.php             # persyaratan berkas
php scripts/seed-demo.php             # data contoh (hanya bila demo_mode = true)
php -S localhost:8000 -t public public/index.php
```

Buka http://localhost:8000. Untuk membuat akun HR pertama tanpa data demo, jalankan
`php scripts/create-hr.php`.

Test otomatis: `php tests/run.php`. Untuk satu kelompok test saja, tambahkan kata kunci, misalnya `php tests/run.php review`.

## Akun demo

Akun ini hanya ada bila `demo_mode` aktif dan seed demo sudah dijalankan. Semua memakai password `Demo1234!`.
Di halaman masuk juga tersedia tombol **Masuk cepat**.

| Role | Email | Keterangan |
| --- | --- | --- |
| Peserta | peserta@demo.test | Rina, berkas versi 2 sudah disetujui dua pihak |
| HR | hr@demo.test | HR pengelola |
| Departemen | dept@demo.test | Bayu, Departemen IT |
| Peserta lain | sari@, andi@, budi@, citra@, dewi@ … `@demo.test` | Berbagai status lamaran |
| Departemen lain | sinta@ (Keuangan), nadia@ (Pemasaran), dimas@ (SDM) | |

## Alur yang sudah berjalan

1. Peserta mendaftar, mengisi data diri dan periode (minimal 3 bulan kalender), lalu mengunggah CV, surat pengantar, dan transkrip (PDF, maksimal 10 MB).
2. Setelah lamaran dikirim, status menjadi *Menunggu review* dan HR serta departemen tujuan mendapat notifikasi.
3. HR dan departemen masing-masing memberi keputusan:
   - Keduanya setuju: **Berkas disetujui**.
   - Salah satu menolak: **Ditolak**.
   - Ada yang meminta revisi: peserta mengganti berkas lalu mengirim **versi 2** dengan review baru. Berkas versi lama tetap tersimpan.
4. Berkas hanya bisa diunduh lewat `/files/{id}/download` setelah hak akses dicek. Peserta lain atau departemen lain mendapat 404.

## Deploy (hp-server)

Pertama kali, di server:

```bash
git clone https://github.com/rabbaniez23/ntp-internship-management.git ~/apps/ntp-internship-management
cd ~/apps/ntp-internship-management
sudo bash deploy/setup-server.sh      # nginx + php-fpm + database & config.local.php
bash deploy/update.sh                 # migrate
php scripts/seed-base.php && php scripts/seed-demo.php
tailscale funnel --bg --https=8443 http://127.0.0.1:8090
```

Update berikutnya cukup `bash deploy/update.sh`. Tidak perlu sudo.

Pindah server: jalankan langkah di atas di server baru, lalu salin dump database
(`mariadb-dump ntp_internship`) dan folder `storage/private/`.
