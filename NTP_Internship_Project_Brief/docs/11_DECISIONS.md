# Decision Log dan Asumsi

Versi 1.0 • 3 November 2026. Semua PROPOSED DEFAULT dapat dipakai untuk prototype, tetapi perlu ditinjau sebelum penggunaan operasional. Default bukan pernyataan persetujuan perusahaan.

## A. Ketentuan pengguna

| ID | Status | Keputusan |
| --- | --- | --- |
| C-01 | CONFIRMED | Tiga role: peserta, HR, departemen |
| C-02 | CONFIRMED | Login → pemberkasan → persetujuan HR/departemen → pertemuan → kecocokan → mulai magang |
| C-03 | CONFIRMED | Salah satu pihak tidak setuju maka lamaran ditolak |
| C-04 | CONFIRMED | Kuota awal 60 penerimaan per tahun, dapat diubah HR |
| C-05 | CONFIRMED | Tiap departemen juga punya kuota yang diatur HR |
| C-06 | CONFIRMED | HR membutuhkan dashboard kuota dan kalender satu tahun |
| C-07 | CONFIRMED | HR dapat mengarahkan periode mulai serta lamanya magang; minimal tiga bulan |
| C-08 | CONFIRMED | Peserta mengunggah laporan mingguan dan laporan akhir di website; akses harus mudah |
| C-09 | CONFIRMED | Pembimbing proyek meminta tanpa framework |
| C-10 | CONFIRMED | Referensi desain https://www.ntp.id/ |
| C-11 | CONFIRMED, arah teknis percakapan | HTML/CSS/JavaScript murni + PHP native + MySQL menjadi dasar paket; versi server aktual belum diketahui |
| C-12 | CONFIRMED, keputusan developer 10 November 2026 | Logo, foto, dan video publik NTP dari ntp.id boleh dipakai pada aplikasi; aset disimpan lokal di public/assets/ |
| C-13 | CONFIRMED, permintaan developer 10 November 2026 | Tipografi halaman publik mengikuti gaya ntp.id (Lato 300/900, kapital berjarak lebar); dashboard tetap mengikuti design system |
| C-14 | CONFIRMED, keputusan developer 29 November 2026 | Backend Fase 0–2: target **PHP 8.3+** (Ubuntu 24.04 dan Laragon memakai 8.3; didukung resmi hingga akhir 2027). Server demo hp-server memakai **MariaDB 10.11** + Nginx + PHP-FPM; lokal memakai MySQL 8.4. SQL dibatasi pada fitur yang sama di keduanya (InnoDB, utf8mb4_unicode_ci, CHECK, generated column STORED). Tambahan skema: kolom `applications.motivation` (motivasi opsional dari form) dan tabel `login_attempts` (rate limit login per akun+IP). Mode demo (`app.demo_mode`) mengatur seed data contoh dan tombol Masuk cepat; mati secara default |
| C-15 | CONFIRMED, keputusan developer 29 November 2026 | Fase 3–7 memakai default D-01…D-20 apa adanya. Detail teknis: (a) versi fase final = penghitung `current_final_version` per pertemuan selesai; (b) HR boleh menandai pertemuan selesai walau ada peserta rapat yang belum konfirmasi, dengan alasan tercatat (BR-11); (c) penghentian seleksi oleh HR membatalkan pertemuan terjadwal; (d) tenggat laporan mingguan tetap 2 hari setelah akhir minggu, 23.59.59 WIB, dan belum dapat diubah dari UI; (e) akun internal baru dibuat dengan password acak, lalu diaktifkan lewat tautan reset sekali pakai (24 jam) yang dikirim manual oleh HR (D-20); (f) job harian 00.15 WIB untuk sinkronisasi penempatan, rekonsiliasi kuota, dan backup |

## B. Default operasional yang masih dapat diubah

| ID | Status | Default | Alasan/implikasi |
| --- | --- | --- | --- |
| D-01 | PROPOSED DEFAULT | Kuota menggunakan tahun mulai magang | Lintas tahun dihitung sekali, kalender tetap menampilkan seluruh periode |
| D-02 | PROPOSED DEFAULT | Dua fase persetujuan: dokumen dan keputusan akhir setelah pertemuan | Memisahkan kelengkapan dari kecocokan |
| D-03 | PROPOSED DEFAULT | Kuota digunakan saat HR mengesahkan penempatan setelah dua persetujuan akhir | Lolos seleksi belum otomatis diterima jika jatah belum tersedia |
| D-04 | PROPOSED DEFAULT | Semua penerimaan dibebankan pada satu alokasi departemen; sisa global dapat belum dialokasikan | Jumlah alokasi departemen tidak melebihi global |
| D-05 | PROPOSED DEFAULT | Batal sebelum mulai dapat membebaskan jatah oleh HR, dengan alasan | Tidak otomatis karena peserta menekan mundur; peserta yang sudah mulai tetap dihitung |
| D-06 | PROPOSED DEFAULT | Laporan disetujui pembimbing departemen; HR memantau | Tidak mengulang persetujuan dua pihak untuk laporan rutin |
| D-07 | PROPOSED DEFAULT | Semua laporan mingguan dan laporan akhir disetujui sebelum HR menyelesaikan magang | Dapat diganti kebijakan resmi kemudian |
| D-08 | PROPOSED DEFAULT | Satu lamaran aktif per peserta, satu departemen tujuan | Mencegah seleksi ganda dan penggunaan jatah ganda |
| D-09 | PROPOSED DEFAULT | Satu peserta tidak mengambil penerimaan kedua pada tahun kuota yang sama | Permohonan ulang setelah ditolak boleh; penempatan kedua perlu perubahan kebijakan |
| D-10 | PROPOSED DEFAULT | Minggu laporan berupa blok tujuh hari dari tanggal mulai; minggu terakhir dapat parsial | Tidak bergantung minggu ISO atau awal bulan |
| D-11 | PROPOSED DEFAULT | Deadline mingguan dua hari setelah akhir periode, pukul 23.59.59 WIB; kiriman terlambat tetap diterima | Deadline dapat dikonfigurasi; status terlambat terpisah dari status review |
| D-12 | PROPOSED DEFAULT | PDF saja, maksimum 10 MiB per file | Mengurangi kompleksitas preview dan validasi versi pertama |
| D-13 | PROPOSED DEFAULT | Bahasa Indonesia; zona operasional Asia/Jakarta | Timestamp disimpan UTC; tanggal magang DATE lokal |
| D-14 | PROPOSED DEFAULT | HR tertentu memiliki can_manage_accounts | Tidak perlu membuat role admin baru |
| D-15 | PROPOSED DEFAULT | Tidak ada kuota aktif bersamaan yang dipaksakan pada versi pertama | Boleh menjadi fitur opsional kemudian |
| D-16 | PROPOSED DEFAULT | Perubahan periode setelah diterima memerlukan persetujuan perubahan HR, departemen, dan peserta | Tahun baru memerlukan pemindahan ledger secara atomik |
| D-17 | PROPOSED DEFAULT | Penempatan diterima langsung memakai jatah, termasuk saat menunggu konfirmasi peserta | Tidak ada kursi diterima yang luput dari penghitung |
| D-18 | PROPOSED DEFAULT | HR mengonfirmasi benar mulai; job harian hanya memindahkan peserta aktif yang melewati akhir ke pending_completion | Tanggal rencana bukan bukti kehadiran; job idempoten dan tidak auto-start |
| D-19 | PROPOSED DEFAULT | Setelah pernah mulai magang, kandidat tidak membuka lamaran baru pada MVP | Mempersempit aturan peserta berulang; pengembangan berikutnya dapat mendukungnya |
| D-20 | PROPOSED DEFAULT | Link reset password dikirim manual oleh HR melalui kanal organisasi terverifikasi | SMTP belum menjadi dependensi; tidak ditampilkan ke pengguna lain atau audit plaintext |

## C. Pertanyaan organisasi/infrastruktur yang belum terjawab

| ID | Status | Pertanyaan | Perlakuan sebelum ada jawaban |
| --- | --- | --- | --- |
| O-01 | OPEN | Nama resmi aplikasi dan kontak HR? | Nama kerja dan placeholder. Penggunaan logo/foto/video NTP diputuskan pada C-12 |
| O-02 | OPEN | Daftar departemen dan alokasi nyata per tahun? | Data contoh diberi label DEMO; tidak membuat alokasi produksi fiktif |
| O-03 | OPEN | Dokumen wajib serta format resminya? | Checklist bisa diatur HR; contoh PDF bukan kebijakan final |
| O-04 | OPEN | Kuota menurut tahun mulai atau tahun surat penerimaan? | Default D-01; harus dipastikan sebelum data produksi |
| O-05 | OPEN | Batas maksimum durasi, jarak pendaftaran sebelum mulai, dan periode pendaftaran? | Minimum tetap tiga bulan; belum memaksakan batas maksimum buatan |
| O-06 | OPEN | Satu pertemuan bersama atau beberapa sesi terpisah? | Satu pertemuan bersama aktif; riwayat reschedule disimpan |
| O-07 | OPEN | Siapa pemeriksa laporan dan apa syarat penyelesaian resmi? | Default D-06/D-07 |
| O-08 | OPEN | Server internal/hosting, versi PHP/database, domain, kapasitas, backup? | Baseline teknis disiapkan, jangan deploy sebelum cocok |
| O-09 | OPEN | Apakah pustaka eksternal diizinkan walau framework dilarang? | Tanpa pustaka frontend tambahan |
| O-10 | OPEN | Deadline final, konfirmasi penerimaan, dan penanganan tidak hadir? | Tidak ada auto-reject/auto-release; HR menangani manual dan tercatat |
| O-11 | OPEN | Retensi berkas dan siapa boleh menghapus permanen? | Tidak ada hard delete otomatis; retention policy wajib sebelum operasi jangka panjang |
| O-12 | OPEN | Perlu notifikasi email/WhatsApp/SSO? | Dalam aplikasi saja |

## D. Format perubahan keputusan

Tambahkan tanggal, aktor pemberi keputusan, ID lama, nilai baru, alasan, data yang terpengaruh, dan dokumen/test yang diperbarui. Perubahan definisi tahun kuota tidak boleh mengubah penerimaan historis secara diam-diam.

## E. Sumber referensi

- Website NTP: https://www.ntp.id/ ; stylesheet yang dibaca: https://www.ntp.id/_next/static/css/099caa5a97fefe985c67.css . Warna/font berasal dari pembacaan HTML/CSS pada sesi ini. Preview visual penuh belum berhasil; penggunaan layout dashboard merupakan rancangan baru, bukan hasil audit screenshot NTP.
- PHP supported versions: https://www.php.net/supported-versions.php . Baseline 8.4+ adalah pilihan kompatibilitas, bukan keharusan memakai patch tertentu.
- PDO: https://www.php.net/manual/en/book.pdo.php ; prepared statements: https://www.php.net/manual/en/pdo.prepare.php .
- Session: https://www.php.net/manual/en/session.security.ini.php .
- Password: https://www.php.net/manual/en/function.password-hash.php .
- Upload: https://www.php.net/manual/en/function.move-uploaded-file.php .
- MySQL locking reads: https://dev.mysql.com/doc/refman/8.4/en/innodb-locking-reads.html .

Sumber teknis mendukung kemampuan platform; aturan bisnis pada paket ini berasal dari percakapan dan default rancangan, bukan dari dokumentasi platform.
