# Sitemap dan Spesifikasi Layar

## 1. Navigasi

| Area | Menu |
| --- | --- |
| Publik | Beranda, Program dan syarat, Alur pendaftaran, Ketersediaan ringkas, Daftar, Masuk |
| Peserta | Dashboard, Lamaran saya, Jadwal pertemuan, Magang saya, Laporan mingguan, Laporan akhir, Notifikasi, Profil |
| HR | Dashboard, Lamaran, Pertemuan, Penempatan, Kalender, Kuota tahunan, Monitoring laporan, Ekspor, Pengaturan, Notifikasi |
| Departemen | Dashboard, Kandidat, Pertemuan saya, Peserta departemen, Kalender departemen, Laporan bimbingan, Notifikasi |

Menu laporan dapat terlihat disabled dengan penjelasan sebelum magang, atau disembunyikan sampai placement ada. Setelah completed, riwayat tetap dapat dibaca.

## 2. Layar publik dan autentikasi

**PUB-01 Beranda.** Hero identitas program, CTA Daftar/Masuk, syarat ringkas, alur langkah, minimum tiga bulan, kontak HR resmi bila tersedia. Foto/video memakai aset publik NTP (keputusan C-12) atau placeholder. Tidak menampilkan data kandidat.

**AUTH-01 Daftar.** Nama/email/password/konfirmasi, persetujuan ketentuan yang teksnya disediakan organisasi. Role otomatis peserta. Validasi email unik dengan penanganan error tanpa mengekspos data pribadi tambahan.

**AUTH-02 Masuk.** Email/password, error generik, tautan bantuan/reset. Redirect ke dashboard sesuai role dari server; return_url hanya URL lokal allowlist. Tidak ada dropdown login role.

**AUTH-03 Reset dan ganti password.** Pengguna menghubungi HR untuk verifikasi manual pada MVP. HR pengelola menghasilkan tautan sekali pakai; halaman reset hanya meminta token dan password baru. Token tidak tampil di daftar akun setelah dibuat. Integrasi email otomatis di luar scope.

## 3. Layar peserta

| ID | Layar | Isi dan tindakan utama |
| --- | --- | --- |
| P-01 | Dashboard sebelum diterima | Status lamaran, dua approval dokumen/final sesuai fase, timeline, next action, pertemuan terdekat |
| P-02 | Form lamaran | Profil snapshot, departemen, tanggal usulan, durasi terhitung, checklist berkas, simpan draf, kirim |
| P-03 | Detail lamaran | Nomor lamaran, versi, keputusan publik, berkas versi aktif/riwayat, alasan revisi/penolakan |
| P-04 | Pertemuan | Jadwal WIB, pihak yang hadir, lokasi/link, konfirmasi atau minta jadwal lain |
| P-05 | Konfirmasi placement | Departemen/pembimbing, periode final vs usulan, durasi, konfirmasi atau minta perubahan |
| P-06 | Dashboard aktif | Tugas minggu ini, satu tombol “Unggah laporan mingguan”, progres laporan, catatan terbaru, periode dan pembimbing |
| P-07 | Daftar mingguan | Minggu ke-, rentang tanggal, deadline, status review, keterlambatan, tombol unggah/lihat/perbaiki |
| P-08 | Form laporan | Minggu otomatis, file, ringkasan opsional, simpan draf, kirim, riwayat file dan komentar |
| P-09 | Laporan akhir | Assignment final terpisah, upload, komentar/revisi, status approval |
| P-10 | Riwayat magang | Periode, status, laporan read-only setelah completed, permintaan koreksi melalui HR |
| P-11 | Profil/notifikasi | Data sendiri, ganti password, tautan notifikasi yang tetap memeriksa izin |

Next action P-01: draft → Lengkapi dan kirim; review → Tunggu pemeriksaan; revision_requested → Perbaiki berkas; meeting_scheduled → Konfirmasi pertemuan; final_approved → Tunggu penempatan HR; pending_confirmation → Konfirmasi periode; active/pending_completion → Unggah/perbaiki laporan. Status tidak diwakili progress bar yang menganggap seluruh langkah selalu linear.

Dashboard aktif menempatkan tombol upload di layar pertama pada HP. Laporan akhir dapat diakses maksimal satu navigasi tambahan. Jangan mewajibkan peserta mengisi ulang isi laporan yang sudah ada dalam PDF.

## 4. Layar HR

**H-01 Dashboard.** Filter tahun kuota + departemen. Empat kartu utama: kapasitas, penerimaan terhitung, sisa, aktif hari ini (label tanggal terpisah). Section antrean review HR, kandidat menunggu departemen, lolos belum ditempatkan, pertemuan, dan laporan belum lengkap. Tidak menampilkan persentase lebih dari 100% dengan menutupi kesalahan data.

**H-02 Daftar lamaran.** Filter status, fase review, departemen, rentang pengajuan; search; sort; pagination. Badge menandai pihak yang belum memutuskan. CSV sesuai filter, tidak berisi catatan internal secara default.

**H-03 Detail kandidat.** Kolom utama profil/berkas/timeline; panel kanan approval HR dan departemen. Tab dokumen, pertemuan, keputusan akhir, penempatan. Tombol berdasarkan precondition, bukan semua aktif sekaligus. Tolak/revisi meminta alasan. File dibuka melalui endpoint privat.

**H-04 Pertemuan.** Daftar/kalender, tambah atau reschedule dari lamaran eligible, peserta rapat, respons, deteksi bentrok, catat selesai/no_show. Jika reschedule, tampilkan peringatan respons sebelumnya akan direset.

**H-05 Pengesahan penempatan.** Hanya final_approved. Pilih periode final dan pembimbing; tampilkan kuota global/departemen dan tahun yang akan dipakai. “Sahkan penerimaan” memakai transaksi backend. Jika penuh, error pada halaman dan kandidat tetap lolos seleksi. Angka preview bukan jaminan jatah sudah terkunci.

**H-06 Kuota.** Tahun, kapasitas global editable, tabel alokasi departemen, used, remaining, unallocated. Penyesuaian membutuhkan alasan, ringkasan sebelum/sesudah, dan version check. Tidak ada field untuk mengedit used_count manual.

**H-07 Kalender.** Dua belas kartu bulan, filter tahun kalender/departemen/status penempatan. Legenda rencana belum dikonfirmasi dan confirmed. Detail bulan menampilkan peserta beririsan beserta rentang tanggal. Ringkasan kuota tetap menyebut tahun kuota yang dipilih; jangan menafsirkan bulan sepi sebagai jatah tersedia.

**H-08 Detail placement.** Pembimbing, periode, konfirmasi, konfirmasi mulai oleh HR, laporan, perubahan periode, pembatalan/terminasi, checklist selesai. Tampilkan pembatalan sebelum mulai berbeda dari terminasi sesudah mulai. “Selesaikan magang” disabled dengan daftar syarat yang belum terpenuhi.

**H-09 Monitoring laporan.** Filter departemen/pembimbing/jenis/status/keterlambatan. Drill-down ke file/komentar; tidak ada approve atas nama pembimbing. Tombol ganti pembimbing pada placement, bukan manipulasi review.

**H-10 Pengaturan.** Akun internal dan capability, departemen, konfigurasi checklist dan deadline, pembukaan tahun kuota. Menu sensitif hanya HR pengelola. Pengaturan tidak mengubah snapshot lamaran lama secara retroaktif.

## 5. Layar departemen

| ID | Layar | Perilaku |
| --- | --- | --- |
| D-01 | Dashboard | Kuota departemen tahun dipilih, penerimaan, sisa, aktif, review kandidat, laporan bimbingan |
| D-02 | Kandidat/detail | Hanya departemen sendiri, review dokumen/final sesuai fase, timeline publik/internal yang diizinkan |
| D-03 | Pertemuan | Jadwal yang melibatkan akun/departemen; respons diri sendiri |
| D-04 | Peserta dan kalender | Penempatan departemen, filter pembimbing/periode; tanpa perubahan kuota |
| D-05 | Review laporan | Antrean bimbingan sendiri, file kiriman versi tertentu, komentar, approve atau revisi |

## 6. State setiap layar

Setiap layar memiliki normal, loading bila async, empty, validation error, server/network error, forbidden/not found, dan stale conflict. Empty state spesifik: “Belum ada lamaran untuk ditinjau”, “Kuota tahun ini belum diatur”, “Belum ada laporan dikumpulkan”. Jangan mengisi dengan contoh data saat database kosong.

Navigasi kembali mempertahankan filter lewat query lokal yang divalidasi. Mutasi memakai POST lalu redirect agar refresh tidak mengirim ulang. Error tidak menghapus draft yang telah disimpan. Daftar panjang dipaginasi server, bukan mengambil seluruh file/data ke browser.
