# Spesifikasi Teknis dan Operasional

## 1. Stack dan pola aplikasi

Baseline sementara PHP 8.4+ supported, MySQL 8.4/InnoDB, Apache atau Nginx + PHP-FPM. Kunci versi aktual saat lingkungan pembimbing tersedia. HTML semantik + CSS + JavaScript murni; tidak memerlukan Node/npm, frontend bundler, ORM, atau framework. PDO MySQL, fileinfo, mbstring, dan session diperlukan. CLI PHP dipakai untuk migration, akun awal, rekonsiliasi, dan job harian.

Server-rendered multipage application, same-origin. Form memakai POST/Redirect/GET (303 setelah sukses); GET tidak mengubah keputusan bisnis. JavaScript untuk filter cepat, drawer, kalender interaktif, dan kenyamanan upload. Form inti tetap bekerja tanpa JavaScript. Endpoint JSON hanya saat ada kebutuhan UI; bukan API publik terpisah.

Struktur kode yang dianjurkan:

```text
project/
  public/                # satu-satunya document root
    index.php            # dispatcher route allowlist
    assets/css/
    assets/js/
    assets/fonts/
    assets/images/
  app/
    Controllers/
    Services/
    Repositories/
    Policies/
    Validators/
    Views/
    Support/
    bootstrap.php
  config/                # konfigurasi PHP, baca env/berkas lokal privat
  routes/                # tabel GET/POST explicit, bukan include dari input
  database/migrations/
  database/seeds/
  scripts/
  storage/private/       # file peserta, di luar public
  storage/logs/
  tests/
  docs/
```

Dispatcher kecil dengan switch/map eksplisit cukup; jangan membangun framework buatan yang kompleks. Reusable template header/sidebar/form adalah include PHP dengan path konstan. Bila hosting tidak mendukung rewrite, gunakan `index.php?route=...` dengan allowlist; jangan mengasumsikan file `.html` harus menjadi halaman aplikasi.

## 2. Batas tanggung jawab

- Controller: baca request, autentikasi/policy, validasi dasar, panggil service, bentuk respons/redirect.
- Service: transisi status, kuota, aturan tanggal, review, assignment laporan, notifikasi/audit dalam transaksi.
- Repository: SQL terparameterisasi dan query scope; tidak membaca langsung request/global session.
- Policy: role, kepemilikan, scope departemen, dan pembimbing.
- Validator: input/enum/ukuran/tanggal/precondition, mengembalikan error field yang bisa ditampilkan.
- View: HTML ter-escape; tidak menulis perubahan database.

Service inti: AuthService, ApplicationService, ReviewService, MeetingService, PlacementService, QuotaService, ReportService, FileService, NotificationService, AuditService. DatePeriodService menangani minimum bulan dan minggu laporan secara konsisten.

## 3. Autentikasi dan session

- Password `password_hash(PASSWORD_DEFAULT)` dan `password_verify`; lakukan rehash saat diperlukan. Panjang default 12–64 karakter, cek batas byte sesuai algoritme agar tidak terpotong diam-diam. Jangan mengenkripsi password reversibel.
- Session cookies HttpOnly, SameSite=Lax, Secure pada HTTPS; strict_mode dan only_cookies aktif. Regenerasi session ID setelah autentikasi/perubahan kewenangan mengikuti dokumentasi PHP.
- Simpan user_id/auth_version, lalu verifikasi user masih aktif dan versi cocok pada setiap request terlindungi. Jangan percaya role dari form/cookie buatan.
- Timeout default idle 60 menit dan absolut 8 jam berbasis timestamp server; bukan bergantung session garbage collection. Setelah timeout, minta login dan pertahankan draft yang sudah tersimpan di DB.
- Token CSRF acak untuk seluruh POST, termasuk logout, upload, reset, dan keputusan. SameSite bukan pengganti CSRF.
- Rate limit login pada kombinasi akun/IP dengan penyimpanan server; default lima kegagalan dalam 15 menit memberi backoff, bukan lock permanen. Jangan memberi tahu apakah email terdaftar melalui error login.
- Reset password manual terverifikasi oleh HR pengelola; token sekali pakai hash-only di DB, expiry 30 menit. Tidak ada password peserta yang dapat dilihat HR.
- Prototype tanpa SMTP tetap harus menandai fitur “hubungi HR”; jangan menampilkan toast “email terkirim” tanpa pengiriman nyata.

## 4. Input, output, dan request

- PDO prepared statements untuk nilai; nama kolom sort dan identifier lewat allowlist. Set exception mode, utf8mb4, dan non-emulated prepares bila driver mendukung.
- Escape HTML dengan htmlspecialchars ENT_QUOTES/ENT_SUBSTITUTE UTF-8. Plain text untuk alasan/komentar; tidak mendukung HTML kaya pada MVP.
- Validasi rentang tanggal dan enum pada server, bukan hanya input browser.
- Semua mutasi memerlukan expected_version dan operation_key pada tindakan yang dapat diduplikasi. Key idempotensi berbeda dari CSRF token.
- Return URL lokal allowlist; URL rapat hanya https dengan scheme valid. Jangan melakukan fetch server-side ke URL rapat dari input.
- Set CSP yang cocok dengan aset lokal, X-Content-Type-Options nosniff, frame-ancestors sesuai kebijakan, Referrer-Policy, dan HTTPS produksi. Tidak memasukkan script inline arbitrer dari data pengguna.

## 5. Transaksi kuota dan konkurensi

MySQL InnoDB. Semua pembaca yang mengambil keputusan penerimaan menggunakan locking/current reads, bukan COUNT snapshot yang bisa stale. Gunakan used_count pada baris terkunci sebagai guard; ledger menjadi rekaman otoritatif. Seluruh jalur allocate/release/transfer/edit kapasitas wajib mengikuti lock order.

**Urutan lock global:** annual_quotas menurut tahun ascending → department_quotas menurut tahun/id ascending → users menurut id bila perlu → applications menurut id → placements menurut id → report_assignments menurut id → record turunan. Operasi yang hanya memakai subset tetap mengikuti urutan relatif; tidak pernah mengambil lock tahun setelah memegang placement. Meeting conflict memakai lock baris users peserta rapat ascending sebelum application/meeting. Jangan mengirim notifikasi eksternal di dalam transaksi.

### Pengesahan penempatan

1. Baca metadata untuk menentukan calon tahun/departemen, lalu begin transaction.
2. Lock baris annual dan department quota dengan SELECT FOR UPDATE. Ketiadaan konfigurasi = QUOTA_NOT_CONFIGURED, bukan unlimited.
3. Lock user peserta, application, dan placement terkait jika ada. Re-read nilai terkini; cek expected_version, phase final aktif, dua approval, meeting completed, periode minimum, pembimbing, dan belum ada placement.
4. Periksa tahun kuota is_open dan tidak integrity_blocked, used_count < capacity pada kedua kuota, total alokasi valid, tahun/departemen cocok, dan larangan penerimaan ganda.
5. Buat placement pending_confirmation, ledger allocation, increment kedua used_count, update application accepted, tulis operation result/audit/notifikasi.
6. Commit semua bersama; error apa pun rollback. Konflik kapasitas tetap final_approved, bukan rejected.

Jangan mengunci/mengurangi kuota pada saat form dibuka. Jika dua request berebut satu sisa tempat, tepat satu berhasil. Deadlock/lock timeout dapat retry terbatas dengan operation_key yang sama setelah rollback; jangan memakai retry tak terbatas.

### Kapasitas, pembatalan, perubahan tahun

- Edit kapasitas lock global + semua baris departemen relevan, validasi total alokasi serta penggunaan, lalu audit. Client tidak boleh menulis used_count.
- Batal sebelum mulai lock kuota dahulu, baru application/placement; cek actual_started_at dan fakta tanggal, release satu ledger aktif, decrement kedua cache sekali saja, tandai cancelled. Repeated request mengembalikan hasil sama.
- Transfer tahun lock kedua tahun ascending, kedua quota departemen ascending, lalu entitas. Cek tiga approval perubahan dan versi placement; release lama + allocate baru + counter + tanggal + assignment laporan dalam satu transaksi. Sumber gagal atau target penuh → rollback total.
- Penyelesaian/terminasi setelah mulai tidak menulis ledger atau used_count.
- Semua review lock application, cek versi aktif dan terminal state, baru simpan dan derive status. Tidak ada “last write wins” yang menghapus rejection.

## 6. Periode dan lifecycle

- DatePeriodService mempunyai fungsi `addMonthsClamped`, `validateMinimumDuration`, `generateWeeklyPeriods`, `overlapsInclusiveDates`.
- UTC untuk timestamp kejadian, Asia/Jakarta untuk konversi hari/deadline; jangan mengekstrak tahun UTC dari timestamp untuk menentukan tahun mulai.
- HR mengonfirmasi peserta benar-benar mulai melalui POST start; actual_started_at hanya diisi pada tindakan tersebut, tanggal operasional minimal start_date dan tidak melampaui end_date. Jika terlambat dicatat sesudah periode selesai, jalur koreksi HR beralasan dapat mencatat mulai aktual dan langsung pending_completion; audit membedakan event time dan entry time.
- Job harian/lazy sync hanya mengakhiri active yang telah melewati end_date menjadi pending_completion serta memperbarui indikator; tidak mengarang kehadiran atau auto-start peserta scheduled yang belum dikonfirmasi HR.
- Belum konfirmasi peserta/HR saat tanggal mulai lewat → tampilkan tindak lanjut, tanpa auto-reject atau auto-release kuota.

## 7. Upload dan download

- Default PDF maksimum 10 MiB (10.485.760 bytes) per file; ekstensi, MIME hasil fileinfo, signature dasar, dan PHP upload error diverifikasi. Kebijakan ini mengurangi risiko, bukan jaminan PDF bebas malware. Jangan mengklaim antivirus aktif tanpa konfigurasi.
- Gunakan nama random_bytes, direktori privat, izin minimum, dan move_uploaded_file. Jangan memakai original_name sebagai path. File HTML/SVG/PHP dan double extension yang menyamar ditolak.
- Set upload_max_filesize/post_max_size/web-server body limit sedikit di atas kebutuhan satu form; beri error ramah bila PHP menolak seluruh request. Batas jumlah file per request dibuat eksplisit (default satu per aksi).
- Tahap upload file ke area privat terlebih dahulu; transaksi mencatat file+relasi draft setelah write berhasil. File gagal tidak menciptakan submission sukses. Filesystem dan DB tidak atomik: gunakan cleanup orphan terjadwal dengan grace 24 jam dan recheck seluruh referensi sebelum hapus. Jangan menghapus file yang sudah direferensikan ketika rollback/cleanup berjalan.
- Download melalui `GET /files/{id}/download`, autentikasi + scope parent + nonquarantined check, Content-Disposition attachment dengan nama aman dan Content-Type tepat. Cache-Control private,no-store untuk data sensitif.
- Tidak memakai direct link `/uploads/...`, object URL publik permanen, atau Google viewer publik. Preview PDF opsional di browser yang tetap melewati policy dan CSP yang sesuai.

## 8. Laporan

Generate assignments idempoten saat placement diterima; upload dibuka setelah start HR. Lock placement lalu assignment ketika draft/submit/review, cek supervisor saat review. Approval mereferensikan submitted_revision_id yang tidak berubah; stale review → 409. Append catatan/audit, jangan overwrite file kiriman lama.

Metrik progres = jumlah weekly approved / weekly wajib. Final ditampilkan terpisah. Laporan sudah dikirim bukan berarti disetujui. Tidak boleh mark completed bila assignment akhir belum approved sesuai default D-07.

## 9. Konfigurasi, setup, dan operasi

- Konfigurasi rahasia lewat environment atau config.local.php di luar public dan di-ignore git; contoh config tanpa rahasia disediakan.
- Setup: periksa extension/versi, buat DB user privilege minimum, jalankan migration CLI, buat HR awal interaktif, atur document root, direktori storage, HTTPS, dan timezone.
- PHP built-in server hanya untuk pengembangan lokal, bukan production. XAMPP/Laragon boleh sebagai alat lokal jika versinya cocok; database bundel harus dicek, jangan menganggap otomatis MySQL 8.4.
- Backup default harian DB + file privat yang konsisten, terenkripsi dan akses terbatas; uji restore sebelum go-live. Frekuensi/retensi final mengikuti organisasi, bukan klaim SLA yang disepakati.
- Log error privat dengan request_id. UI hanya pesan aman; display_errors off produksi.
- Job CLI harian untuk rollover akhir periode, notifikasi deadline yang idempoten bila diaktifkan, token kedaluwarsa, dan rekonsiliasi kuota. Ini fitur aplikasi, bukan jadwal automation ChatGPT.
- Retensi data pribadi harus ditetapkan organisasi; tidak membuat hard delete otomatis dalam MVP.

## 10. Sasaran nonfungsional sementara

Baseline perencanaan, belum diuji: 20 pengguna bersamaan, 5.000 lamaran historis, 10.000 file laporan, pagination 20 default/100 maksimum. Ukur halaman utama/filter di lingkungan target dengan sasaran p95 <2 detik untuk respons server non-upload pada data uji representatif. Kecepatan transfer file dipisahkan. Jika lingkungan berbeda, revisi target berdasarkan hasil nyata; jangan mengklaim kapasitas terjamin.

Kompatibilitas browser: Chrome/Edge/Firefox/Safari yang masih didukung saat implementasi; uji HP Android/iOS sesuai akses aktual. Tidak ada ketergantungan pada hover atau drag-and-drop saja.

## 11. Referensi teknis

- https://www.php.net/supported-versions.php
- https://www.php.net/manual/en/book.pdo.php
- https://www.php.net/manual/en/pdo.prepare.php
- https://www.php.net/manual/en/session.security.ini.php
- https://www.php.net/manual/en/function.password-hash.php
- https://www.php.net/manual/en/function.move-uploaded-file.php
- https://dev.mysql.com/doc/refman/8.4/en/innodb-locking-reads.html

Dokumentasi ini dipakai sebagai rujukan perilaku platform. Implementasi native tetap memerlukan kontrol akses dan pengujian; penggunaan fungsi bawaan bukan bukti keamanan lengkap.
