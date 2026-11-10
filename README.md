# NTP Internship Management

Sistem rekrutmen dan pengelolaan magang untuk PT Nusantara Turbin dan Propulsi: pendaftaran,
pemeriksaan berkas oleh HR dan departemen, pertemuan, kuota tahunan, penempatan, laporan
mingguan, dan laporan akhir.

> **Status: prototype frontend.** Tampilan 34 halaman sudah selesai. Backend (PHP native +
> MySQL) belum dibuat — semua data adalah data demo dan tombol simpan/kirim masih simulasi.

**Demo:** https://hp-server.tail1013a2.ts.net:8443/

## Isi repo

| Folder | Isi |
| --- | --- |
| `public/` | Website (HTML, CSS, JavaScript murni). Halaman publik, `peserta/`, `hr/`, `departemen/` |
| `public/assets/` | `css/app.css`, `js/app.js`, gambar, dan video NTP |
| `NTP_Internship_Project_Brief/` | Spesifikasi lengkap: PRD, aturan bisnis, database, rencana implementasi, keputusan |
| `panduan/` | Buku panduan penggunaan (PDF) dan screenshot setiap halaman |
| `deploy/` | File systemd service dan skrip update untuk server |

## Menjalankan di komputer lokal

Tanpa framework, tanpa build. Cukup buka `public/index.html`, atau jalankan server lokal:

```bash
php -S localhost:8000 -t public
# atau
python -m http.server 8000 --directory public
```

Lalu buka http://localhost:8000.

## Akun demo

| Role | Email | Password |
| --- | --- | --- |
| Peserta | peserta@demo.test | bebas |
| HR | hr@demo.test | bebas |
| Departemen / pembimbing | dept@demo.test | bebas |

## Stack

HTML semantik, CSS biasa, JavaScript murni, PHP native, MySQL — tanpa framework (lihat
`NTP_Internship_Project_Brief/AI_CODING_GUIDE.md`).

## Deploy (hp-server)

```bash
git clone https://github.com/rabbaniez23/ntp-internship-management.git ~/apps/ntp-internship-management
cp ~/apps/ntp-internship-management/deploy/ntp-internship.service ~/.config/systemd/user/
systemctl --user daemon-reload && systemctl --user enable --now ntp-internship
tailscale funnel --bg --https=8443 http://127.0.0.1:8090
```

Update ke versi terbaru: `bash ~/apps/ntp-internship-management/deploy/update.sh`

## Langkah berikutnya

Fase 0–1 pada `NTP_Internship_Project_Brief/docs/09_IMPLEMENTATION_PLAN.md`: struktur PHP,
migrasi database MySQL, login asli, dan hak akses per role.
