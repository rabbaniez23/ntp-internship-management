# NTP Internship Management — Project Brief

Versi dokumen: 1.0 • Tanggal: 3 November 2026 • Bahasa produk: Indonesia.

Nama proyek dan penggunaan identitas NTP adalah nama kerja berdasarkan referensi desain pengguna; bukan bukti bahwa NTP telah menyetujui spesifikasi ini. Paket ini adalah spesifikasi untuk implementasi, bukan aplikasi yang sudah berjalan.

## Cara menggunakan paket

1. Berikan seluruh folder ini kepada AI coding, lalu minta AI membaca `AI_CODING_GUIDE.md` terlebih dahulu.
2. Baca keputusan di `docs/11_DECISIONS.md`. Pisahkan ketentuan pengguna dari default rancangan.
3. Kerjakan satu fase pada `docs/09_IMPLEMENTATION_PLAN.md` setiap kali. Jalankan acceptance test terkait sebelum melanjutkan.
4. Simpan keputusan baru pada decision log dan selaraskan seluruh dokumen terkait.

## Isi

| File | Tujuan |
| --- | --- |
| [AI_CODING_GUIDE.md](AI_CODING_GUIDE.md) | Instruksi awal untuk AI, batasan stack, prioritas, dan cara mengerjakan |
| [01_PRD.md](docs/01_PRD.md) | Tujuan, scope, kebutuhan fungsional, dan ukuran keberhasilan |
| [02_BUSINESS_RULES.md](docs/02_BUSINESS_RULES.md) | Status, persetujuan, kuota, periode, dan aturan laporan |
| [03_ROLE_ACCESS.md](docs/03_ROLE_ACCESS.md) | Hak akses tiga role dan batas kepemilikan data |
| [04_DESIGN_SYSTEM.md](docs/04_DESIGN_SYSTEM.md) | Token warna, tipografi, komponen, aksesibilitas, dan responsivitas |
| [05_SCREEN_SPECIFICATIONS.md](docs/05_SCREEN_SPECIFICATIONS.md) | Sitemap dan spesifikasi layar tiap role |
| [06_DATABASE_SPEC.md](docs/06_DATABASE_SPEC.md) | Entitas, kolom, relasi, constraint, dan indeks |
| [07_TECHNICAL_SPEC.md](docs/07_TECHNICAL_SPEC.md) | Arsitektur PHP native, keamanan, file, transaksi, dan operasi |
| [08_ROUTE_CONTRACTS.md](docs/08_ROUTE_CONTRACTS.md) | Kontrak halaman, form, endpoint, validasi, dan error |
| [09_IMPLEMENTATION_PLAN.md](docs/09_IMPLEMENTATION_PLAN.md) | Urutan pengerjaan dan hasil yang harus bisa diperiksa |
| [10_ACCEPTANCE_TESTS.md](docs/10_ACCEPTANCE_TESTS.md) | Skenario pengujian bisnis, akses, dan tampilan |
| [11_DECISIONS.md](docs/11_DECISIONS.md) | Ketentuan terkonfirmasi, default sementara, dan pertanyaan tersisa |

## Ringkasan kesepakatan

- Tiga role: peserta, HR, dan departemen. Pembimbing adalah akun departemen, bukan role keempat.
- Login, profil, pemberkasan, persetujuan HR dan departemen, pertemuan, keputusan penerimaan, penempatan, laporan mingguan, laporan akhir, dan penyelesaian magang.
- Penolakan salah satu pihak menggagalkan lamaran sebelum penerimaan.
- Kuota awal 60 penerimaan per tahun; dapat diubah HR. Departemen juga memiliki kuota tahunan yang diatur HR.
- Kuota tahunan bukan kapasitas peserta aktif bersamaan. Peserta selesai tidak mengembalikan kuota tahunan.
- Durasi minimal tiga bulan kalender.
- Referensi visual: https://www.ntp.id/ — biru `#002870`, emas `#F8B830`, abu `#E9EDF1`, Lato.
- Arah stack: HTML, CSS, JavaScript murni, PHP native, MySQL; tanpa framework.

## Status keputusan

- **CONFIRMED**: disebutkan secara eksplisit oleh pengguna atau diterima sebagai arah percakapan.
- **PROPOSED DEFAULT**: rancangan operasional yang disarankan agar implementasi tidak menebak. Boleh dipakai untuk prototype; belum menjadi kebijakan perusahaan.
- **OPEN**: informasi organisasi atau infrastruktur belum tersedia. Gunakan konfigurasi atau placeholder yang jelas; jangan mengarang.

Jika ada konflik, instruksi terbaru pengguna yang eksplisit mengungguli semua dokumen. Untuk detail internal paket: decision log → business rules → role access → PRD → kontrak teknis/database → screen spec/design system. Jangan diam-diam menerapkan aturan yang saling bertentangan; catat dan selaraskan dahulu.

## Batas versi pertama

Termasuk notifikasi dalam aplikasi dan ekspor CSV. Tidak termasuk absensi harian, payroll, sertifikat otomatis, tanda tangan elektronik, aplikasi mobile native, integrasi SSO, atau pengiriman WhatsApp/email otomatis. Fitur tersebut tidak perlu dibuat tanpa perubahan scope.

## Prompt awal yang dapat disalin

> Baca AI_CODING_GUIDE.md dan semua dokumen dalam docs sebelum mengubah kode. Ringkas aturan bisnis yang paling penting dan identifikasi konflik bila ada. Gunakan HTML, CSS, JavaScript murni, PHP native, dan MySQL tanpa framework. Mulai dari Fase 0 pada implementation plan. Perlakukan PROPOSED DEFAULT sebagai asumsi terdokumentasi untuk prototype, bukan kebijakan yang telah disetujui. Jangan mengubah definisi kuota tahunan menjadi kuota aktif. Kerjakan bertahap, jalankan pemeriksaan yang relevan, dan laporkan perubahan serta hasil pengujiannya.
