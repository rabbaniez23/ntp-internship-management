# Aturan Bisnis dan Transisi Status

Dokumen ini otoritatif untuk perilaku. Status CONFIRMED/default merujuk `11_DECISIONS.md`. Semua perubahan penting menyimpan aktor, waktu UTC, alasan, dan versi; label UI dipisahkan dari nilai database.

## 1. Istilah dan status

| Entitas | Status yang diperbolehkan |
| --- | --- |
| Application | `draft`, `submitted`, `under_review`, `revision_requested`, `document_approved`, `meeting_scheduled`, `awaiting_final_decision`, `final_approved`, `accepted`, `rejected`, `withdrawn` |
| Review decision | `pending`, `approved`, `revision_requested`, `rejected` |
| Meeting | `scheduled`, `completed`, `cancelled`, `no_show` |
| Meeting participant response | `pending`, `confirmed`, `reschedule_requested` |
| Placement | `pending_confirmation`, `scheduled`, `active`, `pending_completion`, `completed`, `cancelled`, `terminated` |
| Report | `draft`, `submitted`, `revision_requested`, `approved` |
| Change request | `pending`, `approved`, `rejected`, `applied`, `cancelled` |

`late` bukan status review laporan: itu atribut keterlambatan. `quota_full` bukan penolakan seleksi: tampilkan sebagai alasan tertahannya penempatan. `pending_confirmation` sudah memakai kuota. Application `accepted` tetap accepted ketika placement selesai atau dibatalkan; riwayat penerimaan tidak ditulis ulang.

## 2. Lamaran dan berkas

**BR-01.** Satu peserta memiliki satu lamaran aktif. Aktif mencakup draft hingga accepted dengan placement belum terminal. Peserta yang pernah mulai magang tidak membuka lamaran baru pada MVP (default D-19). Setelah ditolak/withdrawn atau pembatalan sebelum mulai, peserta boleh mengajukan ulang jika tidak bertentangan dengan larangan penerimaan kedua pada tahun yang sama. Akun tidak perlu dibuat lagi.

**BR-02.** Peserta memilih satu departemen aktif dan mengusulkan tanggal mulai/selesai. HR dapat mengusulkan periode berbeda, tetapi tidak menganggap persetujuan peserta ada sebelum dikonfirmasi.

**BR-03.** Kirim lamaran memerlukan profil wajib, periode valid, dan semua berkas wajib dari checklist yang disnapshot saat kirim. Kuota tahun penuh ditampilkan sebagai informasi; tidak otomatis menolak lamaran atau mencegah HR melakukan seleksi.

**BR-04.** Saat kirim pertama, `submission_version=1` dan dua review dokumen berstatus pending. Keduanya selalu mengacu pada versi yang sama. Status submitted menjadi under_review saat review pertama dimulai/diberikan.

**BR-05.** HR dan departemen dapat memutuskan secara independen. Kedua approved pada versi aktif → document_approved. Satu rejected → rejected. Satu revision_requested tanpa rejection → revision_requested. Approval satu pihak tidak boleh mengalahkan penolakan pihak lain.

**BR-06.** Selama revision_requested, revisi yang diunggah disimpan sebagai versi draft baru, bukan mengganti file yang sedang direview. Saat kirim ulang, nomor submission naik, dua review pending dibuat, dan keputusan versi lama tetap sebagai sejarah. Tidak ada persetujuan versi lama yang dipakai untuk file baru. Selama peserta memperbaiki, reviewer yang masih pending hanya boleh menolak versi aktif dengan alasan; approval baru menunggu kirim ulang. Reviewer yang sudah memutuskan tidak menimpa keputusan lama. Rejection membuat lamaran terminal dan draft revisi tidak dapat dikirim lagi.

**BR-07.** Departemen tujuan tidak dapat diganti setelah submission pertama pada MVP. Perlu withdraw dan membuat lamaran baru; riwayat lama tetap. Data profil terbaru tidak mengganti snapshot identitas berkas yang telah diputuskan.

**BR-08.** Penolakan dan permintaan revisi wajib menyertakan alasan yang dapat dibaca peserta. Catatan internal menggunakan field berbeda dan tidak masuk notifikasi/ekspor peserta.

## 3. Pertemuan dan keputusan akhir

**BR-09.** HR menjadwalkan pertemuan hanya setelah document_approved. Wajib peserta, minimal satu HR, dan minimal satu akun departemen lamaran. Informasi mencakup mulai/selesai, zona waktu, cara pertemuan, lokasi/link, dan catatan peserta.

**BR-10.** Tidak boleh ada dua pertemuan berstatus scheduled untuk lamaran yang sama. Jadwal bentrok untuk peserta internal yang sama dicegah dengan pemeriksaan rentang waktu dan lock akun peserta rapat. Reschedule tidak menghapus riwayat; versi jadwal naik dan semua respons kembali pending.

**BR-11.** Peserta internal/eksternal dapat confirmed atau reschedule_requested. Respons tidak mengubah jadwal dengan sendirinya. HR menentukan jadwal pengganti. HR boleh mencatat completed hanya setelah waktu mulai dan disertai catatan hasil; defaultnya semua peserta wajib sudah confirmed. Pengecualian konfirmasi perlu alasan tercatat, bukan bypass diam-diam.

**BR-12.** Meeting completed → awaiting_final_decision dan dua review fase final pending dibuat untuk versi jadwal tersebut. Tidak ada penerimaan akhir sebelum completed. No_show/cancelled mengembalikan application ke document_approved tanpa menghapus hasil pemeriksaan berkas; HR dapat menjadwalkan ulang. Jika HR ingin menghentikan seleksi sebelum meeting selesai, gunakan tindakan reject-before-placement tersendiri dengan alasan dan audit; jangan membuat approval/hasil meeting fiktif. Tindakan ini hanya sebelum accepted/rejected/withdrawn, dan tidak mengubah keputusan historis yang sudah tercatat.

**BR-13.** Fase final hanya approved/rejected, bukan permintaan revisi berkas. Dua approved → final_approved; salah satu rejected → rejected. Tolak yang datang setelah accepted tidak diperbolehkan: gunakan proses pembatalan/terminasi yang berbeda. Untuk menghindari keputusan berlomba, selalu lock application dan cek versi saat menyimpan.

**BR-14.** final_approved berarti lolos seleksi, belum diterima. HR memilih periode final, pembimbing aktif dalam departemen yang sama, lalu mengesahkan penempatan dengan validasi kuota atomik. Berhasil → application accepted dan placement pending_confirmation. Gagal kuota → tetap final_approved, tampilkan “Lolos seleksi · menunggu kuota”. Tidak ada pemotongan jatah parsial.

**BR-15.** Peserta mengonfirmasi periode pending_confirmation → scheduled. Meminta perubahan tidak membebaskan jatah. Tidak ada expiry otomatis sebelum kebijakan resmi ditentukan. Jika belum dikonfirmasi saat tanggal mulai, tampilkan tindak lanjut HR dan jangan otomatis aktif.

## 4. Kuota tahunan

**BR-16.** HR mengatur `annual_capacity` (awal 60) per tahun dan `department_capacity` masing-masing departemen pada tahun yang sama. Angka 0 berarti penerimaan ditutup; nilai harus bilangan bulat nonnegatif.

**BR-17.** Jumlah alokasi departemen ≤ kapasitas global. Sisa yang belum dialokasikan adalah cadangan, belum bisa dipakai departemen sampai HR menambah alokasinya. Kapasitas departemen 0 tidak boleh ditafsirkan unlimited.

**BR-18.** Tahun kuota default = tahun tanggal mulai placement. Penerimaan Desember–Februari memakai satu jatah tahun Desember itu saja. Peserta lintas tahun tetap terlihat aktif di kalender tahun berikutnya tanpa mengurangi jatah baru.

**BR-19.** Penerimaan memakai satu kuota global dan satu kuota departemen. Pengajuan, approval dokumen, pertemuan, dan final_approved tidak memakai jatah. Pending confirmation, scheduled, active, pending completion, completed, dan terminated yang pernah mulai tetap memakai jatah.

**BR-20.** Penghitungan otoritatif berasal dari ledger allocation yang belum released. Cache used_count pada baris kuota wajib diperbarui pada transaksi yang sama, serta dapat direkonsiliasi dengan ledger.

```text
global_used(year) = COUNT(allocation WHERE quota_year=year AND released_at IS NULL)
department_used(year, dept) = COUNT(allocation pada year/dept yang belum released)
global_remaining = annual_capacity - global_used
department_remaining = department_capacity - department_used
available_for_department = MIN(global_remaining, department_remaining)
unallocated_capacity = annual_capacity - SUM(department_capacity)
```

Sisa departemen bukan otomatis jaminan tersedia bila kapasitas global sudah habis. Kapasitas tidak boleh diturunkan di bawah penggunaan, atau di bawah total alokasi departemen. Untuk mengurangi global, HR menyesuaikan alokasi dalam satu operasi atomik atau bertahap yang tetap valid.

**BR-21.** HR dapat meningkatkan kapasitas/re-alokasi dengan alasan dan audit. Tidak ada override tersembunyi yang menerima peserta melebihi kapasitas. Jika ingin melonggarkan jatah, ubah kapasitas terlebih dahulu.

**BR-22.** Batal sebelum mulai: permintaan peserta ditinjau HR. HR dapat membatalkan placement dan merelease ledger bila actual_started_at kosong dan tanggal operasional belum mencapai start_date. Jika tanggal mulai sudah lewat namun peserta tidak pernah hadir, HR harus mengonfirmasi fakta tidak mulai beserta alasan; jangan mengandalkan status job yang terlambat. Setelah actual_started_at terisi, jatah tidak boleh direlease.

**BR-23.** Peserta selesai tidak mengembalikan jatah. Ganti tahun berarti membuka konfigurasi kuota baru, tidak menghapus/reset ledger tahun lama dan tidak otomatis meneruskan angka 60 tanpa konfigurasi HR.

**BR-24.** Satu penerimaan yang sudah pernah mulai per peserta per tahun kuota; penerimaan yang dibatalkan dan dilepas sebelum mulai tidak menghalangi pengajuan ulang. Perubahan tahun placement memakai proses di BR-28.

## 5. Durasi, kalender, dan perubahan periode

**BR-25.** Tanggal mulai/selesai adalah DATE pada zona organisasi, akhir inklusif. Minimum tiga bulan kalender menggunakan penambahan bulan yang dijepit ke hari terakhir bulan target (clamped), bukan `90 days` atau penambahan bulan PHP yang overflow.

```text
minimum_exclusive_end = add_calendar_months_clamped(start_date, 3)
exclusive_end = end_date + 1 hari
valid jika exclusive_end >= minimum_exclusive_end
```

Contoh: 1 Februari 2027–30 April 2027 valid; 1 Februari–29 April tidak valid. Untuk 31 Januari 2027, target +3 bulan dijepit menjadi 30 April, sehingga akhir inklusif paling awal 29 April. Aturan akhir bulan ini default teknis yang harus dipakai konsisten oleh UI dan server.

**BR-26.** Kalender bulanan menampilkan placement yang beririsan dengan bulan: `start_date <= month_end AND end_date >= month_start`, mengecualikan cancelled. Terminated berhenti pada effective_end_date. Pisahkan confirmed scheduled/active dan penempatan menunggu konfirmasi secara visual. Angka “peserta unik bulan ini” bukan puncak peserta aktif bersamaan.

**BR-27.** Dashboard peserta aktif hari ini menggunakan placement active dengan tanggal yang mencakup hari ini; gunakan effective_end_date saat terminated. Dashboard HR memiliki filter tahun kuota untuk penerimaan dan filter tanggal kalender untuk aktivitas. Label harus membedakan keduanya.

**BR-28.** Setelah accepted, tanggal tidak diedit langsung. Buat placement_change_request berisi rentang lama/baru dan alasan. HR, departemen, peserta menyetujui versi yang sama; HR menerapkan setelah seluruhnya approved. Hanya sebelum mulai untuk perubahan tanggal mulai/tahun kuota. Setelah mulai hanya akhir dapat diperpanjang/diperpendek dengan minimum durasi tetap tiga bulan dan tanpa membuang laporan yang sudah dikirim. Pergantian departemen setelah diterima tidak didukung pada MVP.

Jika tahun berubah, lock kuota tahun lama dan baru secara berurutan, cek kapasitas baru, release alokasi lama dengan alasan transfer, buat alokasi baru, lalu update placement dalam satu transaksi. Bila gagal, semuanya tetap pada nilai lama. Setelah actual_started_at terisi, quota_year tidak berubah.

**BR-29.** Saat perubahan periode memengaruhi laporan: pertahankan identitas/versi laporan yang telah dikirim. Tambah minggu baru saat diperpanjang; minggu draf/tanpa kiriman dapat diregenerasi. Jika pengurangan akan memotong periode laporan yang sudah dikirim, tolak perubahan dan minta penanganan manual di luar MVP. Deadline lama tidak diubah untuk membuat laporan terlambat terlihat tepat waktu.

## 6. Laporan dan penyelesaian

**BR-30.** Weekly report dihasilkan sebagai blok tujuh hari sejak start_date, week_index mulai 1. Minggu terakhir dapat kurang dari tujuh hari; jumlah = ceil(jumlah hari inklusif / 7). Satu assignment weekly per placement/week_index dan satu assignment final per placement.

**BR-31.** Periode mingguan terisi otomatis; peserta tidak mengubah rentang minggu. Form: file PDF wajib saat kirim, ringkasan opsional maksimum 2.000 karakter. Draf boleh tanpa file. Hanya minggu yang sudah mulai dan placement active/pending_completion yang dapat dikirim; final dapat dikirim selama active/pending_completion. Placement completed hanya baca; HR membuka kembali pending_completion dengan alasan jika koreksi diperlukan.

**BR-32.** Upload menyimpan draft revision baru. Submit menetapkan submitted_revision_id. Saat revisi, pembimbing menilai kiriman tertentu; upload baru tidak boleh menimpa file yang telah disetujui atau dikomentari. Persetujuan memeriksa nomor versi untuk mencegah stale review.

**BR-33.** Pembimbing yang ditetapkan, memakai role departemen yang sama, menyetujui atau meminta revisi. Akun departemen lain dapat melihat dalam departemennya, tetapi tidak menandatangani approval laporan yang bukan bimbingannya. HR mengganti pembimbing dengan audit jika diperlukan; HR tidak memalsukan persetujuan pembimbing.

**BR-34.** Deadline weekly default akhir periode +2 hari pukul 23.59.59 WIB. submitted_at > due_at → late. Simpan first_submitted_at serta waktu setiap revisi; revisi tidak menghapus riwayat keterlambatan. Belum dikirim melewati due_at → overdue; pernah dikirim tepat waktu lalu revisi tetap memiliki fakta “kiriman pertama tepat waktu”. Tidak ada deadline final otomatis sampai dikonfigurasi HR.

**BR-35.** Komentar pada laporan terlihat peserta dan pembimbing serta HR yang berhak. Catatan internal rekrutmen tidak digabungkan dengan komentar laporan. Tidak ada penghapusan permanen kiriman yang sudah ditinjau lewat UI biasa.

**BR-36.** Setelah akhir periode, placement active → pending_completion. Laporan tetap dapat diperbaiki. HR memilih selesai hanya jika today > end_date, semua weekly dan final approved, actual_started_at terisi. Tidak ada auto-completed hanya karena tanggal selesai lewat. Terminasi sebelum akhir adalah terminated dengan alasan, bukan completed, dan tidak mengembalikan kuota yang sudah mulai.

## 7. Sinkronisasi, notifikasi, dan ketahanan

**BR-37.** Peserta yang sudah confirmed menjadi scheduled. HR harus mengonfirmasi peserta benar-benar mulai untuk mengisi actual_started_at dan mengubahnya menjadi active. Tanggal rencana yang lewat tidak dianggap bukti mulai. Job harian/lazy sync hanya mengubah active melewati akhir menjadi pending_completion secara idempoten. Jika HR mencatat mulai aktual terlambat setelah periode berakhir, jalur koreksi beralasan mencatat tanggal aktual dan langsung pending_completion. Belum mulai saat tanggal rencana lewat ditampilkan sebagai tindak lanjut HR, bukan auto-reject atau auto-release.

**BR-38.** Notifikasi aplikasi dibuat bersama transaksi perubahan bisnis, unik per event/recipient. Polling/refresh tidak menduplikasi pesan. Tidak mengirim email/WhatsApp pada MVP.

**BR-39.** Double click tidak membuat submission, persetujuan, atau placement duplikat. Gunakan token operasi idempoten, unique constraint, dan version check. Respons konflik memberi petunjuk muat ulang tanpa menghilangkan input yang masih valid.

**BR-40.** Filter tahun/departemen tidak boleh mengubah definisi metrik. Ekspor harus memakai policy dan predicate yang sama seperti tabel/dashboard.

**BR-41.** Koreksi setelah completed dimulai oleh HR dengan alasan melalui reopen placement → pending_completion. Laporan approved tetap menyimpan approval historis. Jika isi laporan perlu diperbaiki, pembimbing yang ditetapkan melakukan reopen assignment beralasan → revision_requested; approved_revision_id lama tetap sebagai jejak sampai revision baru disetujui. Tidak ada pengubahan file yang sudah approved secara diam-diam. HR tidak dapat membuka ulang approval laporan atas nama pembimbing.
