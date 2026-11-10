# Panduan AI Coding

## Mandat

Bangun sistem rekrutmen dan pengelolaan magang sesuai paket spesifikasi ini. Utamakan alur yang benar, akses data sesuai role, dan kemudahan penggunaan. Jangan mulai dari dashboard dekoratif dengan data acak yang tidak berhubungan dengan database.

## Baca sebelum coding

1. `README.md` dan `docs/11_DECISIONS.md`.
2. `docs/01_PRD.md`, `docs/02_BUSINESS_RULES.md`, `docs/03_ROLE_ACCESS.md`.
3. `docs/06_DATABASE_SPEC.md`, `docs/07_TECHNICAL_SPEC.md`, `docs/08_ROUTE_CONTRACTS.md`.
4. `docs/04_DESIGN_SYSTEM.md`, `docs/05_SCREEN_SPECIFICATIONS.md`.
5. `docs/09_IMPLEMENTATION_PLAN.md`, `docs/10_ACCEPTANCE_TESTS.md`.

## Batasan implementasi

- PHP native: tidak menggunakan Laravel, CodeIgniter, Symfony, atau framework backend lain.
- Frontend HTML semantik, CSS biasa, dan JavaScript murni. Tidak menggunakan React, Vue, Next.js, Angular, Bootstrap, atau Tailwind sebagai default.
- Jangan membuat SPA, server Node.js, microservices, GraphQL, JWT, atau build pipeline frontend untuk kebutuhan versi pertama.
- Target teknis sementara PHP 8.4+ yang masih didukung dan MySQL 8.4/InnoDB; pastikan versi aktual pada server pembimbing sebelum instalasi. Jangan menganggap MariaDB identik dengan MySQL.
- Gunakan PDO dengan driver MySQL dan prepared statements. Tidak memerlukan ORM atau package manager untuk kode aplikasi inti.
- Session PHP untuk autentikasi. Role dan scope objek diverifikasi pada server untuk setiap request, termasuk download.
- HTML dirender di server; JavaScript menambah kemudahan. Form inti tetap berjalan tanpa JavaScript.
- Pustaka pihak ketiga bukan framework, tetapi izin penggunaannya belum diketahui. Default tanpa pustaka frontend; dokumentasikan kebutuhan tambahan sebelum menambah dependensi.
- Aset visual publik NTP (logo, foto, dan video dari ntp.id) boleh dipakai untuk prototype atas keputusan developer (C-12, 10 November 2026). Simpan aset di `public/assets/` (tidak hotlink). Font Lato dapat di-host lokal dengan lisensi yang sesuai.

## Aturan yang tidak boleh berubah tanpa keputusan pengguna

1. Kuota awal 60 adalah penerimaan setahun, bukan peserta aktif bersamaan.
2. Kuota total dan kuota departemen diperiksa bersama. Peserta selesai tetap dihitung pada tahun kuotanya.
3. Kedua pihak menyetujui; satu penolakan menghentikan lamaran sebelum diterima.
4. Pemeriksaan berkas dan keputusan setelah pertemuan merupakan fase berbeda pada default rancangan.
5. Tidak ada kuota terpakai hanya karena pendaftaran, upload, jadwal pertemuan, atau kelulusan seleksi. Kuota dipakai saat penempatan diterima secara atomik.
6. Minimal tiga bulan kalender; bukan 90 hari tetap.
7. Peserta memakai akun yang sama untuk seleksi dan pengumpulan laporan.
8. Departemen hanya dapat mengakses data departemennya. Peserta hanya datanya sendiri.
9. Unggahan privat, disimpan di luar web root, dan diunduh melalui endpoint berizin.
10. Seluruh data demo harus ditandai; jangan menggunakan data pribadi nyata atau password default di produksi.

## Kualitas kode

- Pisahkan controller, service aturan bisnis, repository query, validator, policy hak akses, dan view; pemisahan ini struktur kode biasa, bukan framework.
- Transisi status hanya melalui service. Jangan menyebarkan SQL perubahan status di banyak view.
- Semua operasi kuota mengikuti lock order dan transaksi pada technical spec. Uji dengan dua koneksi database terpisah.
- Gunakan nama status machine-readable persis pada business rules; label UI berbahasa Indonesia dipetakan terpisah.
- Jangan menyimpan angka dashboard manual. Agregasi berasal dari ledger kuota, placement, aplikasi, dan laporan.
- Buat komponen view bersama untuk tombol, badge, field, tabel, pagination, empty state, dan dialog.
- Tidak ada kredensial dalam repository. Jangan menaruh konfigurasi rahasia di `public/`.
- Tambahkan validasi server, output escaping, token CSRF, dan audit pada operasi sensitif sebagai bagian implementasi fitur.
- Hindari tes yang hanya menyalin implementasi. Prioritaskan aturan kuota, hak akses, status, tanggal, dan file.

## Cara bekerja

Untuk setiap fase: sebutkan file/fitur yang akan dibuat; implementasikan satu alur utuh; jalankan lint dan pengujian relevan; laporkan hasil aktual. Jika tidak dapat menguji, nyatakan bagian yang belum terverifikasi. Jangan menulis bahwa sistem siap produksi hanya karena tampilan terbuka.

Sebelum deployment nyata, tutup keputusan OPEN yang memengaruhi operasi dan bedakan feature flag prototype dari kebijakan produksi. Simpan perubahan keputusan di `docs/11_DECISIONS.md` dan selaraskan dokumen lainnya.
