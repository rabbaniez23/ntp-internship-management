# Roadmap Implementasi

Tidak ada estimasi hari pasti sebelum mengetahui pengalaman pengembang, server, dan waktu kerja. Urutan di bawah mengurangi perubahan ulang. Setiap fase harus menghasilkan alur yang bisa diperiksa, bukan sekadar screenshot.

## Fase 0 — Validasi lingkungan dan keputusan

- Baca seluruh brief, buat daftar keputusan default/open.
- Periksa aturan pembimbing tentang PHP, database, library, dan hosting.
- Tentukan nama kerja, placeholder aset, zona waktu; jangan menunggu aset untuk membuat struktur.
- Siapkan repository, konfigurasi contoh, document root public, storage privat, dan connection check CLI.
- Buat README setup; jangan menambahkan framework/npm tanpa keputusan.

**Exit:** PHP/extension/database tervalidasi; halaman health lokal aman; rahasia tidak di public/repo. Penetapan server produksi dan kebijakan perusahaan tetap OPEN jika belum tersedia.

## Fase 1 — Database dan autentikasi

- Migration tabel inti dengan FK/check/index; runner migration mencatat versi.
- CLI membuat HR awal; registrasi peserta; login/logout/session/password.
- Role policy dan objek scope; seed demo terpisah opt-in.
- CSRF, validasi, escaping, layout dasar dari design system.

**Exit:** tiga role masuk ke dashboard masing-masing, registrasi tidak dapat membuat HR, akun nonaktif ditolak, akses file belum publik.

## Fase 2 — Lamaran, berkas, dan review

- Profil, draf, upload privat, checklist, snapshot submission.
- Review HR/departemen dua pihak, revisi versi, alasan penolakan.
- Timeline, notifikasi aplikasi, audit; file lama tetap dapat ditelusuri.

**Exit:** alur submit → dua approval atau revisi/penolakan berjalan; peserta B/dept lain tidak dapat membaca file; acceptance test versi lulus.

## Fase 3 — Pertemuan dan keputusan akhir

- Jadwal HR, respons peserta, konflik waktu, reschedule dengan versi.
- Meeting selesai/no_show, review final, final_approved tanpa penggunaan kuota.

**Exit:** final approval tidak bisa sebelum meeting selesai; salah satu rejection terminal; reschedule tidak memakai respons versi lama.

## Fase 4 — Kuota dan penempatan

- Konfigurasi tahun/global/departemen, total alokasi, audit penyesuaian.
- Transaksi accept/ledger/cache/idempotensi, konfirmasi peserta, konfirmasi mulai HR.
- Pembatalan sebelum mulai, terminasi sesudah mulai, perubahan periode dengan tiga approval dan transfer tahun atomik.
- Generation assignment laporan dan rekonsiliasi.

**Exit:** uji dua koneksi untuk satu sisa kuota hanya menerima satu kandidat; retry tidak menggandakan; selesai/terminasi tidak mengembalikan jatah; lintas tahun benar.

## Fase 5 — Laporan dan penyelesaian

- Dashboard peserta aktif dengan unggah satu klik.
- Weekly/final draft, submit, versioned file, komentar, approval/revisi pembimbing.
- Keterlambatan dan progres, monitoring HR, pending_completion, penyelesaian.

**Exit:** kiriman lama tidak tertimpa, hanya pembimbing berhak approve, completion memeriksa seluruh assignment, file tetap privat.

## Fase 6 — Dashboard, kalender, dan administrasi

- Ringkasan real-data seluruh role; filter tahun kuota vs tahun kalender.
- Kalender tahunan dan detail bulan, ringkasan kapasitas, empty state.
- Pencarian/filter/pagination/CSV, pengaturan akun/departemen/checklist.
- Responsif, aksesibilitas keyboard/kontras, pesan error, loading.

**Exit:** dashboard/kalender/CSV konsisten pada dataset uji; 360 px dan keyboard bisa dipakai; tidak ada placeholder angka yang dianggap data nyata.

## Fase 7 — UAT dan persiapan operasi

- Jalankan semua test kritis dan end-to-end; perbaiki kegagalan sebelum mempercantik tambahan.
- Cek hak akses file/CSV, session, CSRF, duplikasi request, dan retensi log.
- Uji backup/restore DB+files dan job harian; ukur performa pada lingkungan target.
- Tutup keputusan produksi yang penting: definisi tahun, syarat berkas, pemeriksa laporan, pembatalan, penyelesaian, server, aset, retensi.
- Siapkan panduan HR/departemen/peserta dan runbook operasi. Jangan deploy otomatis tanpa instruksi deployment.

**Exit:** hasil pengujian aktual tercatat, keterbatasan diketahui, akun demo tidak aktif di produksi, dan serah terima dapat dilakukan.

## Hasil yang harus diserahkan AI coding

1. Kode native yang dapat dijalankan pada stack disepakati.
2. SQL migration bernomor dan seed demo opsional.
3. Konfigurasi contoh tanpa rahasia serta langkah setup lokal/server.
4. Test runner native CLI atau prosedur test yang dapat direproduksi; tidak memaksakan framework test bila dilarang.
5. Catatan hasil test dan keputusan yang berubah.
6. Panduan singkat tiga role serta backup/restore.

## Urutan prioritas jika waktu terbatas

Selesaikan alur vertikal peserta → HR/departemen → penerimaan → laporan sebelum menambah chart, animasi, atau integrasi eksternal. Jangan menghapus kontrol akses, transaksi kuota, atau versi kiriman untuk mengejar tampilan. Perkecil fitur P1/P2 secara terbuka bila perlu, bukan mengklaim selesai dengan tombol dummy.
