# NTP Internship Management — Master Specification

Versi 1.0 • 3 November 2026 • Bahasa Indonesia.

File ini menggabungkan seluruh 13 dokumen spesifikasi. Jika hanya file ini diberikan kepada AI coding, rujukan ke README.md, AI_CODING_GUIDE.md, atau docs/*.md berarti bagian dokumen yang sudah tercantum di bawah. Jangan berhenti hanya karena file terpisah tidak tersedia. Paket ZIP menyediakan versi terpisah untuk dipakai di repository.

**Status:** rancangan implementasi, bukan kode aplikasi. Ketentuan pengguna dibedakan dari PROPOSED DEFAULT dan OPEN. Bacalah panduan AI serta decision log sebelum coding. Angka 60 berarti kuota penerimaan tahunan.

## Daftar isi

1. README.md
2. AI_CODING_GUIDE.md
3. docs/01_PRD.md
4. docs/02_BUSINESS_RULES.md
5. docs/03_ROLE_ACCESS.md
6. docs/04_DESIGN_SYSTEM.md
7. docs/05_SCREEN_SPECIFICATIONS.md
8. docs/06_DATABASE_SPEC.md
9. docs/07_TECHNICAL_SPEC.md
10. docs/08_ROUTE_CONTRACTS.md
11. docs/09_IMPLEMENTATION_PLAN.md
12. docs/10_ACCEPTANCE_TESTS.md
13. docs/11_DECISIONS.md


---

## Dokumen 01: README.md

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
| **AI_CODING_GUIDE.md** (rujukan: AI_CODING_GUIDE.md) | Instruksi awal untuk AI, batasan stack, prioritas, dan cara mengerjakan |
| **01_PRD.md** (rujukan: docs/01_PRD.md) | Tujuan, scope, kebutuhan fungsional, dan ukuran keberhasilan |
| **02_BUSINESS_RULES.md** (rujukan: docs/02_BUSINESS_RULES.md) | Status, persetujuan, kuota, periode, dan aturan laporan |
| **03_ROLE_ACCESS.md** (rujukan: docs/03_ROLE_ACCESS.md) | Hak akses tiga role dan batas kepemilikan data |
| **04_DESIGN_SYSTEM.md** (rujukan: docs/04_DESIGN_SYSTEM.md) | Token warna, tipografi, komponen, aksesibilitas, dan responsivitas |
| **05_SCREEN_SPECIFICATIONS.md** (rujukan: docs/05_SCREEN_SPECIFICATIONS.md) | Sitemap dan spesifikasi layar tiap role |
| **06_DATABASE_SPEC.md** (rujukan: docs/06_DATABASE_SPEC.md) | Entitas, kolom, relasi, constraint, dan indeks |
| **07_TECHNICAL_SPEC.md** (rujukan: docs/07_TECHNICAL_SPEC.md) | Arsitektur PHP native, keamanan, file, transaksi, dan operasi |
| **08_ROUTE_CONTRACTS.md** (rujukan: docs/08_ROUTE_CONTRACTS.md) | Kontrak halaman, form, endpoint, validasi, dan error |
| **09_IMPLEMENTATION_PLAN.md** (rujukan: docs/09_IMPLEMENTATION_PLAN.md) | Urutan pengerjaan dan hasil yang harus bisa diperiksa |
| **10_ACCEPTANCE_TESTS.md** (rujukan: docs/10_ACCEPTANCE_TESTS.md) | Skenario pengujian bisnis, akses, dan tampilan |
| **11_DECISIONS.md** (rujukan: docs/11_DECISIONS.md) | Ketentuan terkonfirmasi, default sementara, dan pertanyaan tersisa |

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


---

## Dokumen 02: AI_CODING_GUIDE.md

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
- Target teknis PHP 8.3+ dan MySQL 8.4/InnoDB atau MariaDB 10.11 (keputusan C-14); pastikan versi aktual pada server pembimbing sebelum instalasi. Jangan menganggap MariaDB identik dengan MySQL: SQL dibatasi pada fitur yang sama di keduanya.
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


---

## Dokumen 03: docs/01_PRD.md

# Product Requirements Document

## 1. Identitas dan tujuan

Nama kerja: NTP Internship Management. Pemilik produk: pengguna/pembimbing, identitas PIC belum diberikan. Pengguna utama: calon peserta/peserta magang, HR, dan departemen tujuan.

Tujuan: menyatukan rekrutmen, penjadwalan, kuota penerimaan, dan laporan magang dalam satu website yang mudah digunakan melalui desktop maupun HP.

Masalah yang ingin ditangani: berkas tersebar, keputusan HR/departemen sulit dilacak, kuota tahunan dan jadwal tertukar, serta laporan magang tidak terpantau. Ini adalah rumusan kebutuhan, bukan klaim hasil riset organisasi.

## 2. Outcome dan pengukuran

| Outcome | Indikator yang dapat diperiksa |
| --- | --- |
| Keputusan dapat ditelusuri | Setiap persetujuan/penolakan memiliki aktor, fase, versi, waktu, dan alasan yang relevan |
| Kuota konsisten | Tidak ada penerimaan melebihi kuota global/departemen pada acceptance test konkurensi |
| Peserta tahu langkah berikutnya | Dashboard selalu menampilkan satu tindakan utama sesuai status |
| Laporan mudah dikirim | Unggah dapat dijangkau satu klik dari dashboard peserta aktif |
| Akses sesuai peran | Semua pengujian lintas peserta/departemen ditolak pada server |
| Data HR tidak dihitung ulang manual | Ringkasan kuota, kalender, dan CSV memakai definisi agregasi yang sama |

Target kecepatan dan penggunaan di technical spec adalah sasaran rancangan sementara; belum ada baseline pengukuran organisasi.

## 3. Role

- **Peserta**: satu akun sepanjang seleksi sampai selesai; kandidat dan peserta bukan dua role berbeda.
- **HR**: pengelolaan menyeluruh, penjadwalan, kuota, dan administrasi. Kemampuan mengelola akun dibatasi flag pada akun HR tertentu.
- **Departemen**: penilaian kandidat dan pembimbingan dalam departemennya. Beberapa akun dapat berada pada satu departemen.

## 4. Scope versi pertama

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| FR-01 | Registrasi peserta, login, logout, profil, dan penggantian password | P0 |
| FR-02 | Form lamaran: departemen, periode usulan, dan checklist dokumen | P0 |
| FR-03 | Draf, pengiriman, pemeriksaan paralel HR/departemen, revisi, penolakan | P0 |
| FR-04 | Pertemuan bersama peserta, HR, departemen; konfirmasi dan perubahan jadwal | P0 |
| FR-05 | Keputusan akhir dua pihak dan penempatan oleh HR | P0 |
| FR-06 | Kuota tahunan global/departemen yang dapat diubah dengan validasi dan audit | P0 |
| FR-07 | Dashboard HR dengan kuota terpakai/sisa serta peserta aktif terpisah | P0 |
| FR-08 | Kalender Januari–Desember dan daftar periode magang | P0 |
| FR-09 | Penempatan minimal tiga bulan, tanggal lintas tahun, dan konfirmasi peserta | P0 |
| FR-10 | Laporan mingguan: draf, upload, kirim, komentar, revisi, persetujuan | P0 |
| FR-11 | Laporan akhir dan checklist penyelesaian oleh HR | P0 |
| FR-12 | Dashboard departemen dan penetapan pembimbing dari role departemen | P0 |
| FR-13 | Notifikasi dalam aplikasi, riwayat aktivitas, dan audit perubahan penting | P0 |
| FR-14 | Pengaturan departemen, akun internal, syarat dokumen, dan periode penerimaan | P0 |
| FR-15 | Pencarian, filter, pagination, dan ekspor CSV sesuai scope akses | P1 |
| FR-16 | Batas peserta aktif bersamaan per departemen | P2, opsional/nonaktif |

P0 wajib bagi versi end-to-end pertama. P1 wajib sebelum serah terima versi 1.0. P2 tidak menjadi penghambat versi pertama dan tidak boleh mengubah makna kuota tahunan.

## 5. User stories inti

| ID | Sebagai | Saya ingin | Agar |
| --- | --- | --- | --- |
| US-01 | Calon peserta | Menyimpan form dan berkas sebagai draf | Dapat melanjutkan tanpa mengulang |
| US-02 | Calon peserta | Melihat keputusan HR dan departemen | Tahu apakah menunggu, perlu revisi, atau ditolak |
| US-03 | HR | Mengetahui sisa kuota tahun dan departemen | Menempatkan kandidat tanpa melebihi jatah |
| US-04 | Departemen | Memeriksa kandidat departemen saya | Dapat menilai kebutuhan dan kecocokan |
| US-05 | HR | Membuat pertemuan dan mengatur ulang jadwal | Semua pihak memiliki informasi yang sama |
| US-06 | Peserta diterima | Mengonfirmasi periode penempatan | Tanggal mulai dan selesai disepakati |
| US-07 | Peserta aktif | Mengunggah laporan langsung dari dashboard | Pengumpulan rutin mudah melalui HP |
| US-08 | Pembimbing | Memeriksa laporan dan meminta revisi | Progres peserta dapat ditindaklanjuti |
| US-09 | HR | Melihat laporan yang belum lengkap | Penyelesaian peserta bisa dipantau |

## 6. Perjalanan pengguna

1. Membaca informasi program dan syarat di halaman publik.
2. Daftar/login, lengkapi profil, pilih satu departemen dan periode usulan.
3. Simpan draf atau kirim berkas lengkap.
4. HR dan departemen meninjau; revisi mengembalikan ke peserta, penolakan mengakhiri lamaran.
5. Kedua persetujuan berkas membuka penjadwalan pertemuan oleh HR.
6. Setelah pertemuan selesai, kedua pihak memberikan keputusan akhir.
7. HR menyepakati periode dengan peserta, memeriksa jatah, dan mengesahkan penempatan. Kandidat yang lolos namun belum mendapat kuota belum berstatus diterima.
8. Peserta mengonfirmasi, lalu melihat dashboard magang saat periode mulai.
9. Peserta mengirim laporan mingguan/akhir dan menindaklanjuti revisi pembimbing.
10. HR menyelesaikan administrasi setelah tanggal selesai serta checklist laporan terpenuhi sesuai default rancangan.

## 7. Batasan dan non-goals

- Bukan HRIS umum: tidak mencakup pegawai tetap, gaji, cuti, atau payroll.
- Tidak memerlukan role admin keempat; hak pengelolaan akun adalah kemampuan tambahan pada HR.
- Tidak mencakup absensi harian, sertifikat otomatis, penilaian angka, atau tanda tangan elektronik.
- Tidak mencakup pencocokan kandidat oleh AI atau keputusan seleksi otomatis.
- Tidak ada email/WhatsApp otomatis dalam scope awal; notifikasi aplikasi berjalan tanpa layanan eksternal.
- Kuota tidak otomatis dinaikkan, dialokasikan ulang, atau direset melalui penghapusan data lama.

## 8. Data dan formulir

Profil awal: nama lengkap, email, nomor telepon, institusi pendidikan, program studi/jurusan, jenjang. Profil instansi dan daftar dokumen dapat dikonfigurasi. Jangan menetapkan KTP, informasi kesehatan, atau rekening bank sebagai syarat default tanpa kebutuhan organisasi.

Berkas contoh untuk prototype: CV dan surat pengantar institusi (PDF). Wajib/tidak wajib belum dikonfirmasi; simpan sebagai konfigurasi dan tandai contoh. File laporan mingguan/akhir menggunakan PDF pada default rancangan.

## 9. Syarat selesai produk

- Seluruh alur tiga role berjalan dengan database, bukan mock data.
- Acceptance test kritis pada dokumen 10 lulus, termasuk konkurensi kuota, revisi, dan download privat.
- Tidak ada pengiriman sukses palsu atau tombol inti tanpa tindakan.
- Dashboard, kalender, dan CSV menyajikan hasil yang konsisten.
- Tampilan dapat dipakai pada lebar 360 px dan desktop, dengan keyboard dan pesan error yang jelas.
- Dokumentasi setup, konfigurasi, migrasi, backup/restore, dan akun awal tersedia.
- Keputusan OPEN yang memengaruhi produksi sudah ditutup atau dicatat sebagai batas operasional yang disepakati.


---

## Dokumen 04: docs/02_BUSINESS_RULES.md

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


---

## Dokumen 05: docs/03_ROLE_ACCESS.md

# Role, Scope, dan Hak Akses

## 1. Prinsip

Tiga role machine-readable: `participant`, `hr`, `department`. Account department wajib memiliki department_id; account participant/hr tidak. `can_manage_accounts` hanya dapat true untuk HR; capability ini bukan role keempat. Hak akses ditentukan server dari akun aktif, bukan input role atau department_id pada form.

Scope peserta = objek dengan participant_id miliknya. Scope departemen = application.department_id / placement.department_id sama dengan user.department_id. Scope HR = seluruh data operasional, dengan pembatasan capability untuk akun/pengaturan sensitif. Semua unduhan mengikuti scope yang sama, termasuk versi lama.

## 2. Matriks

| Tindakan | Peserta | HR | Departemen |
| --- | --- | --- | --- |
| Registrasi publik | Akun sendiri | Tidak | Tidak |
| Melihat profil peserta | Sendiri | Semua untuk administrasi | Kandidat/peserta departemennya |
| Mengubah profil | Sendiri; snapshot kiriman tetap | Koreksi administratif dengan audit | Tidak |
| Buat/kirim/withdraw lamaran | Sendiri sesuai status | Tidak menyamar sebagai peserta | Tidak |
| Baca berkas dan riwayat | Sendiri; tanpa catatan internal | Semua | Departemen sendiri |
| Review dokumen HR | Tidak | Ya | Tidak |
| Review dokumen departemen | Tidak | Tidak | Departemen sendiri |
| Jadwalkan/reschedule rapat | Minta perubahan | Ya | Minta perubahan |
| Konfirmasi hadir | Sebagai peserta rapat | Sebagai peserta rapat | Sebagai peserta rapat |
| Catat rapat selesai/no_show | Tidak | Ya | Tidak |
| Keputusan akhir HR | Tidak | Ya | Tidak |
| Keputusan akhir departemen | Tidak | Tidak | Departemen sendiri |
| Hentikan seleksi sebelum penempatan dengan alasan | Tidak | Ya, tindakan terpisah dan tercatat | Penolakan melalui fase review yang berwenang |
| Sahkan placement | Konfirmasi periode sendiri | Ya, sesudah dua approval | Tidak |
| Atur kuota global/departemen | Tidak | Ya, dengan audit | Baca jatah sendiri |
| Lihat kalender | Periode sendiri + ketersediaan ringkas | Semua | Departemen sendiri |
| Unggah/kirim laporan | Sendiri saat diizinkan | Tidak | Tidak |
| Komentar laporan | Sendiri | Ya, tanpa approve | Departemen sendiri |
| Setujui/minta revisi laporan | Tidak | Tidak | Hanya pembimbing ditetapkan |
| Buka kembali laporan approved untuk koreksi | Tidak | Tidak | Hanya pembimbing, saat placement sudah dibuka HR bila sebelumnya completed |
| Konfirmasi benar mulai magang | Tidak | Ya, berdasarkan fakta operasional | Tidak |
| Ganti pembimbing | Tidak | Ya; pembimbing dari departemen sama | Tidak |
| Ajukan perubahan periode | Sendiri | Ya | Departemen sendiri |
| Setujui perubahan periode | Sendiri | Keputusan HR | Departemen sendiri |
| Terapkan perubahan periode | Tidak | Ya, setelah seluruh persetujuan | Tidak |
| Batal/terminate/selesaikan | Ajukan pembatalan | Ya dengan syarat dan audit | Rekomendasikan lewat catatan |
| Ekspor CSV | Ringkasan sendiri jika disediakan | Scope semua | Scope departemen sendiri |
| Kelola akun internal | Tidak | Hanya can_manage_accounts | Tidak |
| Kelola departemen/checklist | Tidak | Hanya can_manage_accounts | Tidak |
| Lihat audit | Riwayat publik sendiri saja | Audit operasional; akun dibatasi capability | Riwayat operasional departemen sendiri |

## 3. Pembimbing tanpa role tambahan

Satu placement memiliki satu supervisor_user_id yang role=department, aktif, dan department_id cocok. Banyak peserta dapat memiliki pembimbing sama. Akun departemen lain dapat memeriksa lamaran atas nama unit; persetujuan tersebut tetap mencatat akun aktor. Penandatangan laporan dibatasi pada pembimbing yang ditetapkan. HR dapat memindahkan pembimbing dengan audit; menonaktifkan pembimbing yang punya placement belum terminal harus memindahkan tanggung jawab lebih dahulu.

## 4. Registrasi dan pengelolaan akun

- Registrasi publik selalu role participant meskipun request berisi role=hr.
- Tidak ada tombol “pilih role” saat daftar. Login mendeteksi role dari database.
- Seed HR awal melalui CLI sekali; tidak ada password tetap di repo. Akun HR pengelola pertama dibuat dengan input interaktif dan password harus diganti.
- HR pengelola tidak boleh menonaktifkan akun pengelola aktif terakhir. Akun tidak dihapus bila sudah menjadi aktor audit.
- Perubahan email/password memerlukan autentikasi ulang sesuai technical spec; reset oleh HR melalui prosedur manual terverifikasi, bukan membagikan password lama.
- HR biasa tidak dapat menaikkan capability miliknya sendiri. HR pengelola mengubah akun internal lain dengan audit dan tidak boleh mengubah participant menjadi department secara tersembunyi.

## 5. Negative access cases wajib

1. Peserta A menebak ID berkas peserta B → 404 generik, tanpa nama atau isi file.
2. Departemen IT mengganti parameter dept menjadi Finance → tidak memperluas query; 403 bila tindakan eksplisit di luar scope.
3. Pembimbing A menyetujui laporan peserta bimbingan B → 403.
4. HR mencoba mengirim decision dengan reviewer_role=department → 403.
5. Pengguna nonaktif dengan session lama → request ditolak dan diminta login ulang.
6. Preview/download/CSV tetap memeriksa policy; bukan hanya halaman HTML.
7. Catatan internal tidak muncul pada HTML tersembunyi, JSON, notifikasi, atau CSV peserta.

## 6. Pengelolaan file dan privasi UI

Data peserta tidak ditampilkan pada halaman publik atau kalender publik. Informasi ketersediaan bagi calon peserta hanya ringkasan departemen/periode, tanpa identitas orang lain. Log audit menyimpan ringkasan perubahan dan ID, tidak password, reset token, isi file, atau catatan sensitif yang tidak diperlukan.


---

## Dokumen 06: docs/04_DESIGN_SYSTEM.md

# Design System — NTP Internship Management

## 1. Arah visual dan batas referensi

Karakter: profesional, rapi, terang, mudah dipindai. Mengadaptasi identitas warna dan tipografi NTP; layout aplikasi dirancang untuk kerja administratif. Pembacaan referensi menghasilkan biru `#002870`, emas `#F8B830`, abu `#E9EDF1`, font Lato, judul uppercase berjarak, tombol outline, dan pembuka dengan video. Tidak ada klaim bahwa seluruh tampilan NTP telah diperiksa melalui screenshot.

Landing page dapat memiliki hero besar. Dashboard menggunakan sidebar terlihat di desktop, kartu ringkasan, tabel, dan kalender. Jangan menempatkan video autoplay pada halaman kerja. Logo, foto, dan video publik NTP boleh dipakai (keputusan C-12); slot yang belum memiliki aset memakai placeholder bertuliskan identitas aplikasi.

## 2. Token warna

| Token | Nilai | Penggunaan |
| --- | --- | --- |
| `--color-brand` | `#002870` | Sidebar, judul, tombol utama, tautan |
| `--color-brand-hover` | `#001D52` | Hover tombol/nav utama |
| `--color-brand-soft` | `#EAF0FA` | Pilihan aktif dan panel informasi |
| `--color-accent` | `#F8B830` | Aksen, highlight kecil, CTA landing |
| `--color-accent-hover` | `#E3A11A` | Hover aksen |
| `--color-background` | `#F5F7FA` | Latar halaman kerja |
| `--color-surface` | `#FFFFFF` | Kartu, form, tabel |
| `--color-neutral-soft` | `#E9EDF1` | Area sekunder sesuai referensi |
| `--color-border` | `#D7DEE8` | Border dekoratif/table divider |
| `--color-input-border` | `#69788E` | Batas input yang harus mudah terlihat |
| `--color-text` | `#172B4D` | Teks utama |
| `--color-muted` | `#526176` | Label sekunder/metadata |
| `--color-success` | `#166534` | Teks keberhasilan |
| `--color-success-soft` | `#DCFCE7` | Badge approved |
| `--color-warning` | `#854D0E` | Teks menunggu/perlu tindakan |
| `--color-warning-soft` | `#FEF3C7` | Badge revisi/pending |
| `--color-danger` | `#B91C1C` | Penolakan/error |
| `--color-danger-soft` | `#FEE2E2` | Background error |
| `--color-info` | `#1D4ED8` | Informasi proses |
| `--color-info-soft` | `#DBEAFE` | Badge submitted |

Emas dengan teks putih tidak digunakan untuk teks kecil. Gunakan teks biru tua di atas emas; putih di atas biru tua. Target WCAG AA: teks normal 4,5:1, teks besar/nonteks penting 3:1. Ukur kontras pasangan final; keberadaan token bukan bukti kelulusan aksesibilitas.

```css
:root {
  --color-brand: #002870;
  --color-brand-hover: #001D52;
  --color-accent: #F8B830;
  --color-background: #F5F7FA;
  --color-surface: #FFFFFF;
  --color-text: #172B4D;
  --color-muted: #526176;
  --color-border: #D7DEE8;
  --color-input-border: #69788E;
  --font-body: 'Lato', Arial, sans-serif;
  --radius-sm: 4px;
  --radius-md: 8px;
  --radius-lg: 12px;
  --shadow-card: 0 2px 8px rgb(0 40 112 / 6%);
  --sidebar-width: 248px;
  --topbar-height: 72px;
}
```

Snippet adalah baseline token, bukan stylesheet lengkap. Semua komponen menggunakan token; jangan mengarang biru/emas berbeda di setiap layar.

## 3. Tipografi

Lato regular 400, bold 700, black 900; fallback Arial/sans-serif. Hosting font lokal dan sertakan lisensi distribusinya. File font belum disertakan dalam brief.

| Peran | Desktop | Mobile | Weight/line height |
| --- | --- | --- | --- |
| Hero landing | 48 px | 32 px | 900 / 1,15 |
| H1 halaman | 28 px | 24 px | 700 / 1,3 |
| H2 section | 22 px | 20 px | 700 / 1,35 |
| H3 kartu | 18 px | 18 px | 700 / 1,4 |
| Angka statistik | 32 px | 28 px | 900 / 1,2 |
| Body/form input | 16 px | 16 px | 400 / 1,5 |
| Label/button | 14–16 px | 14–16 px | 700 / 1,4 |
| Metadata | 13–14 px | 13–14 px | 400 / 1,5 |

Uppercase berjarak hanya untuk eyebrow/label section atau hero terpilih. Jangan membuat tabel, paragraf, atau seluruh navigasi uppercase; jangan menggunakan jarak huruf hero untuk input/form.

Pengecualian halaman publik (C-13): beranda dan halaman auth mengikuti gaya tipografi ntp.id — judul campuran Lato 300 (`.light`) dan 900, hero/menu/tombol kapital dengan letter-spacing 0,1–0,2rem, angka statistik Lato 300. Dashboard, tabel, dan form tetap memakai aturan di atas.

## 4. Spacing, bentuk, dan grid

Skala spacing: 4, 8, 12, 16, 20, 24, 32, 40, 48, 64 px. Jarak antar section 24–32 px; padding kartu 24 px desktop/16 px mobile. Radius 8 px input/button, 12 px kartu, pill hanya badge. Bayangan tipis; hindari glassmorphism, gradien berlebihan, dan chart dekoratif.

Container dashboard maksimum 1440 px, lebar fluida; form utama maksimum 760 px. Sidebar 248 px; konten desktop padding 32 px. Layar detail boleh menggunakan kolom utama 2/3 + ringkasan 1/3 pada lebar ≥1200 px.

| Breakpoint | Layout |
| --- | --- |
| <768 px | Sidebar drawer; konten satu kolom; padding 16 px |
| 768–1199 px | Navigasi ringkas/drawer; statistik dua kolom; padding 24 px |
| ≥1200 px | Sidebar tetap; statistik empat kolom; padding 32 px |

Grid kalender: 4 kolom desktop, 3 tablet lebar, 2 tablet kecil, 1 mobile sempit. Sertakan alternatif daftar bulan; jangan memaksa 12 kolom.

## 5. Komponen wajib

### App shell dan navigasi

Logo/nama aplikasi, sidebar sesuai role, penanda halaman aktif (latar lebih terang + indikator emas), judul/breadcrumb, notifikasi, menu akun/logout. Sidebar mobile memakai tombol dengan aria-expanded, focus trap saat terbuka, Escape menutup, fokus kembali ke pemicu. Logout form POST.

### Button

- Primary: biru/teks putih; satu tindakan utama pada satu area.
- Secondary: putih/outline biru; contoh “Simpan draf”.
- Accent: emas/teks biru; utamanya CTA landing, bukan semua tombol dashboard.
- Danger: merah; dipakai hanya penolakan, pembatalan, terminasi; dialog alasan wajib.
- Link button: untuk tindakan ringan tanpa border.
- Tinggi minimum 44 px, padding 12×16 px; state default/hover/focus/disabled/loading. Loading tetap menampilkan label tindakan; menonaktifkan double click tidak menggantikan idempotensi backend.

### Field dan form

Label selalu terlihat, tanda wajib dijelaskan, helper text sebelum error, error inline dihubungkan aria-describedby. Saat submit gagal, tampilkan ringkasan error di atas form dan pertahankan input non-file. File perlu dipilih ulang bila browser mengharuskannya; jelaskan, jangan berpura-pura tersimpan. Input tanggal mempunyai label tanggal mulai dan tanggal selesai, bukan placeholder saja.

### File upload

Area klik/tap plus input file native; drag-and-drop opsional. Tampilkan format PDF, maksimum 10 MiB/default konfigurasi, nama/ukuran file terpilih, progres/status pengiriman, dan opsi ganti sebelum submit. Error spesifik: terlalu besar, format tidak didukung, upload gagal. Jika memakai form biasa tanpa progres byte, tampilkan indikator proses yang jujur.

### Card statistik

Judul, angka, konteks/filter, link detail opsional. HR: “Kuota tahun 2027”, “Penerimaan terhitung”, “Sisa kuota”, “Aktif hari ini”. Jangan menjumlahkan angka aktif dengan penerimaan sebagai total baru. Card kuota wajib menyebut tahun.

### Badge dan status

| Kelompok | Tampilan | Contoh label |
| --- | --- | --- |
| Draft | Abu | Draf |
| Proses | Biru muda | Sedang ditinjau, Menunggu keputusan |
| Perlu tindakan | Kuning muda | Perlu revisi, Menunggu konfirmasi |
| Berhasil | Hijau muda | Berkas disetujui, Diterima, Laporan disetujui |
| Gagal/berhenti | Merah muda | Ditolak, Dibatalkan |

Gunakan teks/ikon selain warna. “Lolos seleksi · menunggu kuota” harus berbeda dari “Diterima”. Laporan yang late tetap menampilkan status review dan label keterlambatan terpisah.

### Tabel dan filter

Header semantik, caption/label, pagination default 20 baris, pilihan 20/50/100, pencarian nama/email/nomor lamaran. Filter di URL dan bertahan saat membuka detail/kembali. Sort hanya kolom allowlist. Pada HP, ringkasan kartu atau scroll horizontal dalam container berlabel; halaman keseluruhan tidak melebar. Checkbox bulk approval tidak dibuat pada MVP.

### Approval panel

Dua baris/kartu: HR dan Departemen; masing-masing status, aktor, waktu, versi, alasan publik. Tombol keputusan hanya pada pihak dan fase yang berhak. Decision lama diberi label “Versi sebelumnya”; tidak ditampilkan seolah berlaku. Catatan internal dipisahkan secara jelas dan tidak dikirim ke peserta.

### Timeline

Urutan: berkas dikirim, pemeriksaan, revisi bila ada, pertemuan, keputusan akhir, penempatan, konfirmasi, mulai, selesai. Tampilkan waktu dan langkah berikutnya. Tidak mengandalkan animasi.

### Kalender tahunan

Setiap kartu bulan: nama bulan, jumlah peserta unik pada bulan itu, jumlah rencana belum dikonfirmasi, dan link detail periode. Warna menunjukkan intensitas aktivitas, bukan sisa kuota penerimaan. Ringkasan kuota tahun dipasang terpisah di atas kalender. Detail bulan memakai daftar peserta/timeline horizontal yang dapat diakses dan filter departemen. Ketersediaan calon peserta hanya agregat tanpa nama peserta lain.

### Dialog dan pemberitahuan

Dialog fokus untuk tindakan berisiko: jelaskan objek, konsekuensi, alasan, tombol batal/lanjut. Kesuksesan nonkritis boleh toast dengan aria-live; hasil penting tetap terlihat di halaman. Error tidak menghilang otomatis. Empty state memberi tindakan yang relevan; loading skeleton tidak menampilkan angka palsu.

## 6. Pola konten

Bahasa Indonesia, istilah konsisten: “peserta”, “departemen”, “berkas”, “laporan mingguan”, “laporan akhir”, “kuota tahunan”. Tanggal tampilan “3 November 2026”, jam “09.00 WIB”; nilai form/API tetap ISO.

Contoh: “HR sudah menyetujui berkasmu. Menunggu keputusan Departemen IT.”; “Kuota Departemen IT tahun 2027 habis. HR dapat menyesuaikan alokasi atau mengusulkan periode lain.”; “Laporan Minggu ke-3 perlu revisi. Buka catatan pembimbing.” Hindari pesan mentah database, stack trace, dan istilah transaksi/ledger dalam alur pengguna.

## 7. Accessibility dan verifikasi UI

- Semua tindakan dapat dioperasikan keyboard; fokus terlihat dengan outline biru dan offset, kontras memenuhi target.
- Target sentuh minimal 44×44 px; font input 16 px pada HP.
- Tidak ada status hanya warna; ikon dekoratif aria-hidden.
- Respect prefers-reduced-motion; transisi 120–180 ms tanpa gerakan besar.
- Uji 360 px, 768 px, 1280 px, zoom 200%, dan navigasi keyboard.
- HTML semantik dan label field; kalender memiliki alternatif daftar.
- PDF diunduh melalui kontrol akses; viewer eksternal publik tidak digunakan untuk file privat.


---

## Dokumen 07: docs/05_SCREEN_SPECIFICATIONS.md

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


---

## Dokumen 08: docs/06_DATABASE_SPEC.md

# Rancangan Database

## 1. Konvensi

Target MySQL 8.4, engine InnoDB, charset utf8mb4. Nama tabel/kolom snake_case; primary key BIGINT UNSIGNED; waktu kejadian DATETIME(6) UTC; tanggal magang DATE lokal. `created_at`, `updated_at` pada entitas mutable; `version` INT NOT NULL DEFAULT 1 untuk optimistic concurrency. Email dinormalisasi trim + lowercase sebelum unique check. Hash password VARCHAR(255).

Dokumen ini skema konseptual rinci, bukan migration SQL siap eksekusi. AI wajib menghasilkan SQL migration bernomor sesuai kontrak dan memverifikasi pada versi database aktual. State memakai VARCHAR + CHECK allowlist, bukan string bebas. Foreign key tidak memakai cascade delete pada riwayat keputusan, penempatan, file, dan audit.

## 2. Identitas dan organisasi

### departments

`id PK`, `code VARCHAR(30) UNIQUE`, `name VARCHAR(120)`, `is_active BOOL`, timestamps, version. Departemen yang pernah dipakai tidak dihapus; nonaktif mencegah lamaran baru, bukan menghilangkan histori.

### users

`id PK`, `name VARCHAR(150)`, `email VARCHAR(254) UNIQUE`, `password_hash VARCHAR(255)`, `role VARCHAR(20)`, `department_id FK nullable`, `can_manage_accounts BOOL DEFAULT false`, `is_active BOOL`, `must_change_password BOOL`, `password_changed_at DATETIME nullable`, `last_login_at nullable`, `auth_version INT DEFAULT 1`, timestamps, version.

CHECK role dalam participant/hr/department. CHECK department_id wajib hanya untuk role department. CHECK can_manage_accounts hanya untuk HR. `auth_version` naik saat reset password/nonaktif/perubahan kewenangan agar session lama tidak berlaku. Indeks `(department_id, role, is_active)`.

### participant_profiles

`user_id PK/FK users`, `phone VARCHAR(30)`, `institution VARCHAR(180)`, `study_program VARCHAR(150)`, `education_level VARCHAR(50)`, timestamps, version. Kelengkapan wajib dicek server saat kirim, bukan memaksa seluruh profil sudah lengkap saat daftar.

## 3. Kuota

### annual_quotas

`year SMALLINT UNSIGNED PK`, `capacity INT UNSIGNED`, `used_count INT UNSIGNED DEFAULT 0`, `is_open BOOL`, `integrity_blocked BOOL DEFAULT false`, `last_reconciled_at DATETIME nullable`, timestamps, version. CHECK used_count <= capacity. Tahun 4 digit dengan range valid pada service. Tahun belum dibuat berbeda dari tahun berkapasitas nol. Rekonsiliasi yang menemukan selisih cache/ledger menandai integrity_blocked dan audit; perbaikan berizin serta rekonsiliasi sukses membuka blokir, bukan edit counter dari UI biasa.

### department_quotas

`id PK`, `quota_year FK annual_quotas.year`, `department_id FK`, `capacity INT UNSIGNED`, `used_count INT UNSIGNED DEFAULT 0`, timestamps, version. UNIQUE `(quota_year, department_id)`, CHECK used_count <= capacity.

SUM alokasi departemen <= global adalah constraint lintas baris; wajib service/transaksi, tidak cukup CHECK lokal. Tidak ada field `remaining` tersimpan; dihitung. `used_count` hanya cache yang ditulis bersama ledger, tidak editable dari UI.

### quota_allocations

`id PK`, `placement_id FK`, `participant_id FK users`, `quota_year FK`, `department_quota_id FK`, `allocated_at`, `allocated_by FK users`, `released_at nullable`, `released_by nullable FK`, `release_reason VARCHAR(500) nullable`, `release_kind VARCHAR(30) nullable` (cancel_before_start / year_transfer), `transferred_from_id nullable FK self`.

Tambahkan generated nullable unique key untuk allocation aktif per placement: `CASE WHEN released_at IS NULL THEN placement_id ELSE NULL END`. Tambahkan generated nullable key peserta/tahun (string atau dua generated columns) dengan unique agar hanya satu allocation yang belum released per participant/quota_year. Pastikan panjang key cukup. Indeks `(quota_year, released_at)`, `(department_quota_id, released_at)`, `(participant_id, quota_year)`.

released_at/by/reason/kind harus bersama-sama kosong atau terisi. Placement tahun/departemen dan department_quota harus cocok melalui service. Ledger historis tidak dihapus. Tahun pindah me-release alokasi lama dan membuat baris baru; bukan mengubah quota_year pada ledger lama.

## 4. Lamaran dan dokumen

### applications

`id PK`, `public_number VARCHAR(40) UNIQUE`, `participant_id FK users`, `department_id FK`, `status VARCHAR(40)`, `proposed_start_date DATE`, `proposed_end_date DATE`, `current_submission_version INT DEFAULT 0`, `current_final_version INT nullable`, `submitted_at nullable`, `rejected_at nullable`, `rejected_by nullable FK`, `public_rejection_reason TEXT nullable`, `withdrawn_at nullable`, timestamps, version.

Indeks `(participant_id, status)`, `(department_id, status, submitted_at)`, `(status, submitted_at)`. Validasi satu lamaran aktif memakai lock baris user saat create dan precondition terhadap placement yang masih berjalan; tidak hanya query COUNT tanpa lock. Boleh memakai generated active key tambahan untuk status nonterminal, tetapi tidak boleh membuat application accepted selamanya menghalangi pengajuan setelah cancellation sebelum mulai yang valid. Kasus accepted harus mempertimbangkan placement terkait.

### document_requirements

`id PK`, `code VARCHAR(40) UNIQUE`, `label VARCHAR(150)`, `description TEXT nullable`, `is_required BOOL`, `is_active BOOL`, `sort_order INT`, `allowed_mime VARCHAR(100) DEFAULT application/pdf`, `max_size_bytes INT DEFAULT 10485760`, timestamps, version. Perubahan persyaratan tidak mengganti snapshot lamaran yang sudah dikirim.

### application_submissions

`id PK`, `application_id FK`, `submission_version INT`, `profile_snapshot JSON`, `proposed_period_snapshot JSON`, `submitted_at`, `submitted_by FK users`. UNIQUE `(application_id, submission_version)`. Immutable setelah submit.

### application_requirement_snapshots

`id PK`, `application_id FK`, `requirement_id FK`, `code`, `label`, `description`, `is_required`, `allowed_mime`, `max_size_bytes`. UNIQUE `(application_id, requirement_id)`. Snapshot pertama diambil ketika pertama submit; revisi tetap memakai daftar tersebut kecuali perubahan resmi terpisah di luar MVP.

### application_documents

`id PK`, `application_id FK`, `requirement_id FK`, `submission_version INT`, `file_id FK files`, `uploaded_by FK`, `created_at`. UNIQUE `(application_id, submission_version, requirement_id)`. Versi 0 untuk draf pertama, versi N+1 untuk draft revisi. Saat submit pertama, ubah versi draft 0 → 1 dalam transaksi; revisi berikutnya memakai target N+1. Dokumen yang tidak diganti dicopy sebagai referensi file ke versi baru, bukan menggandakan bytes. File satu submission immutable; mengganti file draft tidak menghapus referensi historis.

### application_reviews

`id PK`, `application_id FK`, `phase VARCHAR(20)` (document/final), `phase_version INT`, `reviewer_role VARCHAR(20)` (hr/department), `decision VARCHAR(30)`, `actor_user_id FK nullable`, `public_reason TEXT nullable`, `internal_note TEXT nullable`, `decided_at nullable`, timestamps, version.

UNIQUE `(application_id, phase, phase_version, reviewer_role)`. Pending belum punya aktor/waktu. Phase document memakai submission_version; final memakai meetings.version saat completed. Jangan menyimpan keputusan final terhadap submission_version secara tidak sengaja. Final tidak menerima revision_requested. Review yang sudah diputuskan tidak diubah melalui edit biasa; koreksi membutuhkan transisi resmi/review versi baru, bukan overwrite tanpa audit.

## 5. File privat

### files

`id PK`, `storage_key VARCHAR(255) UNIQUE`, `original_name VARCHAR(255)`, `detected_mime VARCHAR(100)`, `size_bytes BIGINT`, `sha256 CHAR(64)`, `uploaded_by FK users`, `created_at`, `scan_state VARCHAR(20) DEFAULT not_configured`, `quarantined_at nullable`, `deleted_at nullable`.

File tidak memiliki public URL. Access ditentukan dari relasi application_documents/report_revisions dan policy pemiliknya. storage_key acak, tidak mengambil path dari original_name. Hash untuk integritas, bukan izin akses atau deduplikasi lintas pengguna. Jangan mengaku scanned bila antivirus belum dikonfigurasi.

## 6. Pertemuan

### meetings

`id PK`, `application_id FK`, `status VARCHAR(20)`, `starts_at DATETIME UTC`, `ends_at DATETIME UTC`, `timezone VARCHAR(50) DEFAULT Asia/Jakarta`, `mode VARCHAR(20)` (online/onsite), `location TEXT nullable`, `meeting_url VARCHAR(2048) nullable`, `public_note TEXT nullable`, `internal_outcome TEXT nullable`, `completed_at nullable`, `created_by FK`, timestamps, version.

CHECK ends_at > starts_at. Generated nullable `scheduled_application_id` unique saat status=scheduled mencegah dua jadwal aktif per lamaran. History jadwal via audit before/after + meeting_participants.version. Indeks `(status, starts_at)` dan `(application_id, status)`.

### meeting_participants

`id PK`, `meeting_id FK`, `meeting_version INT`, `user_id FK users`, `response VARCHAR(30)`, `response_note TEXT nullable`, `responded_at nullable`. UNIQUE `(meeting_id, meeting_version, user_id)`. Tampilkan respons versi aktif saja, simpan versi terdahulu. Indeks `(user_id, meeting_id, meeting_version)` untuk pemeriksaan bentrok; service hanya memeriksa meetings scheduled versi aktif.

## 7. Penempatan dan perubahan

### placements

`id PK`, `application_id FK UNIQUE`, `participant_id FK`, `department_id FK`, `supervisor_user_id FK users`, `quota_year FK`, `start_date DATE`, `end_date DATE`, `effective_end_date DATE nullable`, `status VARCHAR(40)`, `accepted_at`, `accepted_by FK`, `participant_confirmed_at nullable`, `actual_started_at DATETIME nullable`, `completed_at nullable`, `cancelled_at nullable`, `terminated_at nullable`, `closure_reason TEXT nullable`, timestamps, version.

Indeks `(department_id, status, start_date, end_date)`, `(supervisor_user_id, status)`, `(participant_id, status)`, `(quota_year, department_id)`. CHECK end_date >= start_date; minimum tiga bulan tetap service karena aturan kalender khusus. Actual_started_at hanya oleh konfirmasi HR bahwa peserta benar-benar mulai; bukan bukti kehadiran otomatis dari kalender. effective_end_date untuk terminasi aktual; tidak menulis ulang end_date rencana.

### placement_change_requests

`id PK`, `placement_id FK`, `proposed_start_date`, `proposed_end_date`, `previous_start_date`, `previous_end_date`, `placement_version INT`, `status VARCHAR(20)`, `reason TEXT`, `requested_by FK`, `applied_at nullable`, timestamps, version. Satu pending request per placement memakai generated unique key nullable. Approval berlaku terhadap snapshot request dan placement_version.

### placement_change_approvals

`id PK`, `change_request_id FK`, `approver_role VARCHAR(20)` (participant/hr/department), `decision VARCHAR(20)` (pending/approved/rejected), `actor_user_id nullable FK`, `decided_at nullable`, `reason TEXT nullable`. UNIQUE `(change_request_id, approver_role)`. HR applying dapat sama dengan HR approver; seluruh pihak wajib tercatat.

## 8. Laporan

### report_assignments

`id PK`, `placement_id FK`, `kind VARCHAR(10)` (weekly/final), `week_index INT` (weekly >=1, final=0), `period_start DATE`, `period_end DATE`, `due_at DATETIME UTC nullable`, `status VARCHAR(30)`, `current_revision_number INT DEFAULT 0`, `submitted_revision_id nullable FK report_revisions`, `approved_revision_id nullable FK report_revisions`, `first_submitted_at nullable`, `approved_by nullable FK`, `approved_at nullable`, timestamps, version.

UNIQUE `(placement_id, kind, week_index)`. Weekly wajib due_at; final boleh null. Indeks `(status, due_at)`. Karena FK report_revisions siklik, buat tabel assignments dahulu, revisions berikutnya, baru ALTER FK. Service memastikan submitted/approved revision milik assignment yang sama. Status draft/ revision_requested boleh memiliki draft revision yang belum submitted; submitted pointer tetap kiriman terakhir, bukan file draft baru.

### report_revisions

`id PK`, `report_assignment_id FK`, `revision_number INT`, `file_id nullable FK`, `summary TEXT nullable`, `saved_at`, `submitted_at nullable`, `submitted_by nullable FK`, `review_decision VARCHAR(30) nullable` (approved/revision_requested), `reviewed_by nullable FK`, `reviewed_at nullable`, `public_review_note TEXT nullable`, `is_first_submission_late BOOL nullable` hanya pada kiriman pertama atau hitung dari timestamp.

UNIQUE `(report_assignment_id, revision_number)`. Draf boleh berubah sampai submit; setelah submitted immutable. Keputusan review pada revision itu hanya sekali, dengan audit. Ringkasan max 2.000 karakter via validator. File wajib saat submit. Laporan revisi tidak menimpa revision lama.

### report_comments

`id PK`, `report_assignment_id FK`, `report_revision_id nullable FK`, `author_user_id FK`, `body TEXT`, `created_at`. Maksimum 2.000 karakter; teks biasa, output di-escape. Komentar laporan adalah catatan bersama yang terlihat semua pihak berhak, bukan catatan internal seleksi.

## 9. Operasional

### notifications

`id PK`, `recipient_user_id FK`, `event_key VARCHAR(150)`, `type VARCHAR(80)`, `title VARCHAR(150)`, `body TEXT`, `target_type VARCHAR(40)`, `target_id BIGINT`, `read_at nullable`, `created_at`. UNIQUE `(recipient_user_id, event_key)`. Indeks `(recipient_user_id, read_at, created_at)`. Link dibangun dari target allowlist, bukan URL bebas. Target tidak ada/izin berubah → pesan aman.

### audit_logs

`id PK`, `actor_user_id nullable FK`, `event_type VARCHAR(100)`, `entity_type VARCHAR(50)`, `entity_id BIGINT`, `before_data JSON nullable`, `after_data JSON nullable`, `reason TEXT nullable`, `request_id VARCHAR(64)`, `created_at`. Indeks `(entity_type, entity_id, created_at)`. Aktor null hanya job sistem dengan event teridentifikasi. Tidak menyimpan password/token/file bytes atau isi session.

### password_reset_tokens

`id PK`, `user_id FK`, `token_hash CHAR(64) UNIQUE`, `expires_at`, `used_at nullable`, `created_by nullable FK`, `created_at`. Token acak minimal 32 bytes, simpan hash, berlaku default 30 menit dan sekali pakai. Penerbitan baru membatalkan token aktif lama. Jangan memuat token plaintext pada audit/log.

### operation_keys

`id PK`, `actor_user_id FK`, `action VARCHAR(80)`, `operation_key CHAR(64)`, `request_hash CHAR(64)`, `result_type VARCHAR(50) nullable`, `result_id nullable BIGINT`, `created_at`. UNIQUE `(actor_user_id, action, operation_key)`. Dibuat dalam transaksi bisnis yang sama. Retry payload sama mengembalikan hasil; key sama payload berbeda → 409. Retensi minimal selama retry yang didukung, default tujuh hari untuk token operasi; tidak menggantikan unique constraint bisnis.

### app_settings

`setting_key VARCHAR(100) PK`, `value_json JSON`, `updated_by FK`, `updated_at`, version. Hanya key allowlist: nama/kontak aplikasi, weekly grace days, timezone organisasi, upload limits, registration_open. Rahasia DB/SMTP tidak berada di tabel ini. Perubahan deadline/checklist tidak retroaktif pada assignment/submission lama.

## 10. Relasi inti

```mermaid
erDiagram
  USERS ||--o{ APPLICATIONS : submits
  DEPARTMENTS ||--o{ APPLICATIONS : receives
  APPLICATIONS ||--o{ APPLICATION_REVIEWS : has
  APPLICATIONS ||--o| PLACEMENTS : becomes
  PLACEMENTS ||--o{ QUOTA_ALLOCATIONS : consumes
  PLACEMENTS ||--o{ REPORT_ASSIGNMENTS : requires
  REPORT_ASSIGNMENTS ||--o{ REPORT_REVISIONS : versions
  ANNUAL_QUOTAS ||--o{ DEPARTMENT_QUOTAS : allocates
  DEPARTMENT_QUOTAS ||--o{ QUOTA_ALLOCATIONS : accounts
```

Diagram hanya ringkasan relasi kritis; definisi tabel di atas otoritatif. Identitas aktor dan relasi file juga memakai FK sesuai spesifikasi.

## 11. Seed dan query agregat

- Schema migration terpisah dari seed. Tidak menghapus tabel untuk menjalankan ulang setup.
- Seed demo opsional: tahun 2027 kapasitas 60; IT 20, Keuangan 10, Operasional 25; cadangan 5. Semua label departemen contoh dan akun demo dilarang aktif otomatis di produksi.
- Status kosong benar-benar menampilkan nol/empty state. Jangan seed data demo setiap request.
- Agregasi yearly di ledger, aktivitas di placement, backlog di application_reviews/report_assignments; gunakan policy scope dan indeks.
- Rekonsiliasi CLI membandingkan used_count dan ledger; bila berbeda, laporkan dan blok penerimaan terkait sampai diperbaiki dengan proses tercatat. Jangan silent clamp sisa ke nol.


---

## Dokumen 09: docs/07_TECHNICAL_SPEC.md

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


---

## Dokumen 10: docs/08_ROUTE_CONTRACTS.md

# Kontrak Halaman, Form, dan Endpoint

## 1. Konvensi umum

Rute ini logis, boleh dipetakan dispatcher native ke `index.php?route=...` bila rewrite tidak tersedia. `{id}` berupa ID positif tervalidasi, bukan path file. GET read-only. Seluruh POST memakai session, CSRF, policy, expected_version pada objek mutable, serta operation_key untuk submit/decision/allocate/cancel/transfer/review/complete. Kecuali registration/login/reset, POST memerlukan autentikasi.

Form HTML memakai application/x-www-form-urlencoded atau multipart/form-data untuk file. Sukses → 303 ke detail dengan flash message. Validasi gagal → 422 render form dengan error dan input non-file. Jika endpoint secara eksplisit meminta JSON melalui Accept, struktur berikut dipakai; jangan mengubah semua halaman menjadi API/SPA.

```json
{
  "ok": false,
  "error": {
    "code": "QUOTA_FULL",
    "message": "Kuota departemen untuk tahun tersebut sudah penuh.",
    "fields": {}
  },
  "request_id": "opaque-request-id"
}
```

Sukses JSON: `{"ok":true,"data":{"id":123,"status":"accepted","version":4},"request_id":"..."}`. Jangan mengembalikan hash password, token session, storage_key, atau internal_note kepada peserta.

## 2. HTTP dan kode error

| HTTP | Code contoh | Makna |
| --- | --- | --- |
| 400 | MALFORMED_REQUEST | Request rusak atau parameter tidak dapat diparse |
| 401 | AUTH_REQUIRED | Session tidak ada/kedaluwarsa; HTML diarahkan login |
| 403 | FORBIDDEN / CSRF_INVALID | Role/tindakan tidak berhak atau token tidak sah |
| 404 | NOT_FOUND | Objek tidak ada atau di luar scope privat |
| 409 | STALE_VERSION / INVALID_TRANSITION | Objek sudah berubah atau fase tidak sesuai |
| 409 | QUOTA_FULL / QUOTA_NOT_CONFIGURED | Lolos belum dapat ditempatkan |
| 409 | CAPACITY_BELOW_USAGE / ALLOCATION_EXCEEDS_TOTAL | Penyesuaian kuota melanggar aturan |
| 409 | MEETING_CONFLICT / DUPLICATE_APPLICATION | Konflik jadwal atau lamaran aktif |
| 409 | IDEMPOTENCY_KEY_REUSED | Key sama dipakai untuk payload berbeda |
| 413 | FILE_TOO_LARGE | Body/file melebihi batas server/aplikasi |
| 422 | VALIDATION_FAILED / UNSUPPORTED_FILE_TYPE | Error field/tanggal/format |
| 429 | TOO_MANY_ATTEMPTS | Rate limit autentikasi |
| 500 | INTERNAL_ERROR | Error aman dengan request_id, detail di log privat |

## 3. Publik dan autentikasi

| Method/rute | Akses | Input/hasil |
| --- | --- | --- |
| GET / | Publik | Landing program |
| GET /program | Publik | Syarat dan alur aktif |
| GET /availability?year=&department_id= | Publik | Agregat saja, tanpa nama/ID peserta |
| GET/POST /register | Publik | name, email, password, password_confirmation; role diabaikan/dilarang dari client |
| GET/POST /login | Publik | email, password; role berasal dari DB |
| POST /logout | Login | CSRF; invalidasi session browser |
| GET /password-help | Publik | Instruksi menghubungi HR, tidak mengaku email terkirim |
| GET/POST /password-reset | Token | token dan password baru; token sekali pakai |
| GET/POST /account/password | Login | current_password, new_password, confirmation |
| GET/POST /profile | Login | Field sesuai role/profil sendiri, expected_version |

Registration/email uniqueness error tidak menampilkan identitas pemilik email. Password tidak dipertahankan saat render ulang form.

## 4. Peserta dan berkas

| Method/rute | Input | Precondition dan efek |
| --- | --- | --- |
| GET /participant/dashboard | — | Next action sesuai application/placement |
| GET /participant/applications | Filter ringan | Semua riwayat milik sendiri |
| POST /participant/applications | department_id, proposed_start_date, proposed_end_date | Lock user; tidak ada lamaran aktif; buat draft |
| GET /participant/applications/{id} | — | Detail hanya milik sendiri |
| POST /participant/applications/{id}/draft | Profil, periode, expected_version | draft/revision_requested; departemen hanya sebelum pertama submit |
| POST /participant/applications/{id}/documents | requirement_id, file, expected_version | Upload satu file ke versi draft berikutnya; tidak mengubah file submission lama |
| POST /participant/applications/{id}/submit | expected_version, operation_key | Validasi checklist + periode; snapshot; dua review pending |
| POST /participant/applications/{id}/withdraw | reason, expected_version, operation_key | Hanya sebelum accepted dan belum terminal; setelah diterima gunakan cancellation request |
| POST /participant/placements/{id}/confirm | expected_version, operation_key | pending_confirmation milik sendiri; status scheduled |
| POST /participant/placements/{id}/cancellation-request | reason, expected_version, operation_key | Notifikasi HR + audit permintaan; tidak langsung release kuota |

Permintaan pembatalan disimpan sebagai audit event dan notifikasi HR yang ditautkan placement; keputusan akhir di tindakan HR. Jika organisasi perlu antrean permohonan khusus, tambahkan tabel terpisah pada perubahan scope, bukan menyembunyikan perubahan status otomatis.

### Contoh pengiriman lamaran

Input form: csrf_token, expected_version=3, operation_key acak. Server tidak menerima participant_id, status=approved, atau approved_by dari client. Berhasil: application.status=submitted, current_submission_version=1. Klik ulang dengan operation_key sama tidak membuat submission kedua.

## 5. Review rekrutmen

| Method/rute | Akses | Input dan efek |
| --- | --- | --- |
| GET /hr/applications | HR | status, department_id, phase, q, sort, page, per_page |
| GET /department/applications | Departemen | Filter sama; scope departemen dipaksakan server |
| GET /applications/{id} | HR/departemen berhak | Detail dan review aktif |
| POST /applications/{id}/document-decision | HR/departemen | phase_version, decision=approved/revision_requested/rejected, public_reason, internal_note, expected_version, operation_key |
| POST /applications/{id}/final-decision | HR/departemen | phase_version, decision=approved/rejected, alasan, expected_version, operation_key |
| POST /hr/applications/{id}/reject-before-placement | HR | reason, expected_version, operation_key; penghentian administratif sebelum accepted, tidak menimpa historical review |

reviewer_role dan actor selalu diturunkan dari akun login. Semua decision memeriksa versi aktif dan status sebelum commit. Rejection/public revision reason wajib 10–2.000 karakter pada default validator; approved boleh tanpa alasan. Catatan internal opsional maksimum 2.000 karakter dan tidak muncul di peserta.

## 6. Pertemuan

| Method/rute | Akses | Input/precondition |
| --- | --- | --- |
| GET /meetings | Login | Peserta hanya rapat sendiri; dept/HR sesuai policy |
| POST /hr/applications/{id}/meetings | HR | starts_at_local, ends_at_local, timezone, mode, location/meeting_url, hr_user_ids[], department_user_ids[], public_note |
| POST /hr/meetings/{id}/reschedule | HR | Jadwal baru, reason, expected_version; reset respons versi aktif |
| POST /meetings/{id}/response | Peserta rapat | response=confirmed/reschedule_requested, response_note, expected_version |
| POST /hr/meetings/{id}/complete | HR | internal_outcome, expected_version, operation_key; setelah mulai; buat final reviews |
| POST /hr/meetings/{id}/cancel | HR | reason, expected_version; tidak auto-reject |
| POST /hr/meetings/{id}/no-show | HR | absent_user_ids, reason, expected_version; setelah mulai |

Validasi online memerlukan URL https; onsite memerlukan lokasi. Mulai/selesai dikonversi server ke UTC. Pemeriksaan bentrok: new_start < old_end AND new_end > old_start pada meeting scheduled serta akun yang sama. Default satu HR dan satu dept wajib; akun dept harus berasal dari departemen aplikasi.

## 7. Kuota dan placement HR

| Method/rute | Input | Efek |
| --- | --- | --- |
| GET /hr/dashboard?quota_year=&department_id= | Filter | Agregat sesuai definisi |
| GET /hr/quotas/{year} | Tahun | Detail kapasitas/alokasi/used/sisa |
| POST /hr/quotas/{year} | capacity, is_open, department_allocations[], reason, expected_version, operation_key | Buat/ubah konfigurasi secara atomik |
| POST /hr/applications/{id}/accept | start_date, end_date, supervisor_user_id, expected_version, operation_key | final_approved + kuota tersedia → accepted/placement pending_confirmation |
| GET /hr/placements | Filter tahun/departemen/status/q | Daftar penempatan |
| GET /placements/{id} | — | Detail berizin |
| POST /hr/placements/{id}/start | actual_started_at_local, reason bila backdate, expected_version, operation_key | HR mengonfirmasi benar mulai; konversi UTC ke actual_started_at dan active/pending_completion |
| POST /hr/placements/{id}/cancel | reason, confirm_never_started bila perlu, expected_version, operation_key | Pembatalan sebelum mulai, release ledger sekali |
| POST /hr/placements/{id}/terminate | effective_end_date, reason, expected_version, operation_key | Sudah mulai; status terminated, kuota tetap |
| POST /hr/placements/{id}/complete | expected_version, operation_key | Sesudah end_date dan seluruh laporan approved; completed |
| POST /hr/placements/{id}/reopen | reason, expected_version, operation_key | completed → pending_completion untuk koreksi; tidak mengubah kuota |
| POST /hr/placements/{id}/supervisor | supervisor_user_id, reason, expected_version | Akun dept sama, aktif; audit |
| GET /calendar?year=&department_id=&status= | Filter | Tahun kalender, scope role |

Payload edit kuota berisi seluruh alokasi tahun sebagai operasi utuh pada MVP. expected_version memakai annual_quotas.version; setiap edit alokasi ikut menaikkan version global. Ketika create, expected_version=0 dan baris tahun tidak boleh sudah ada.

## 8. Perubahan periode

| Method/rute | Akses | Input/efek |
| --- | --- | --- |
| POST /placements/{id}/change-requests | Pihak berhak | proposed_start_date, proposed_end_date, reason, expected_version; buat snapshot dan tiga pending approval |
| POST /change-requests/{id}/decision | Peserta pemilik, HR, dept sendiri | approved/rejected, reason, expected_version, operation_key; approver_role dari akun |
| POST /hr/change-requests/{id}/apply | HR | expected_version, operation_key; seluruh approved + placement_version cocok; validasi durasi/kuota/laporan |
| POST /change-requests/{id}/cancel | Pemohon/HR | reason, expected_version; pending saja |

Pengusul tidak otomatis dianggap menyetujui; minta keputusan eksplisit agar jejak konsisten. Perubahan nilai request membuat request baru, tidak mengubah payload yang sudah disetujui.

## 9. Laporan dan file

| Method/rute | Akses | Input/hasil |
| --- | --- | --- |
| GET /participant/reports?placement_id=&kind= | Peserta | Assignment sendiri |
| GET /reports/{id} | Policy laporan | Status, kiriman, catatan yang diizinkan |
| POST /reports/{id}/draft | Pemilik | summary, file opsional, expected_version; simpan revision draf |
| POST /reports/{id}/submit | Pemilik | expected_version, operation_key; file wajib; set submitted pointer |
| POST /reports/{id}/review | Pembimbing ditetapkan | submitted_revision_id, decision=approved/revision_requested, public_reason, expected_version, operation_key |
| POST /reports/{id}/reopen | Pembimbing ditetapkan | reason, expected_version, operation_key; approved → revision_requested hanya saat placement active/pending_completion |
| POST /reports/{id}/comments | Pihak berhak | body, report_revision_id opsional, operation_key |
| GET /hr/reports | HR | Monitoring semua; filter departemen/status/late |
| GET /department/reports | Dept | Filter my_supervision=1 default; data scope departemen |
| GET /files/{id}/download | Policy file | Stream privat, bukan storage path |

Form laporan weekly tidak menerima perubahan week_index/periode dari peserta. Review stale yang menunjuk revision berbeda → 409, tidak boleh menyetujui file terbaru secara implisit.

## 10. Notifikasi, pengaturan, dan CSV

| Method/rute | Akses | Catatan |
| --- | --- | --- |
| GET /notifications | Login | Milik sendiri |
| POST /notifications/{id}/read | Pemilik | Idempoten |
| GET/POST /hr/settings/departments | HR pengelola | Nama/kode/aktif; cegah penghapusan histori |
| GET/POST /hr/settings/document-requirements | HR pengelola | Hanya memengaruhi lamaran baru |
| GET/POST /hr/settings/application | HR pengelola | Key allowlist, deadline/format/checklist |
| GET/POST /hr/accounts | HR pengelola | Buat internal, nonaktif, ubah capability sesuai policy |
| POST /hr/accounts/{id}/reset-link | HR pengelola | Verifikasi manual tercatat; hasil token ditampilkan sekali, tidak di-log |
| GET /exports/applications.csv | HR/dept | Filter dan scope sama dengan daftar |
| GET /exports/placements.csv | HR/dept | Tahun kuota/periode jelas |
| GET /exports/reports.csv | HR/dept | Status, deadline, first submitted, approval |

CSV memakai header Bahasa Indonesia, UTF-8, tanggal konsisten, dan perlindungan formula injection pada nilai yang diawali =,+,-,@ atau karakter kontrol. Tidak mengekspor token, password, storage_key, atau catatan internal secara default. Logging audit ekspor mencatat jenis/filter/jumlah baris, bukan isi seluruh data.

## 11. Rencana notifikasi

| Event | Penerima | Target |
| --- | --- | --- |
| Lamaran dikirim/revisi dikirim | HR + akun departemen terkait | Detail lamaran |
| Berkas perlu revisi/ditolak | Peserta | Detail alasan |
| Dua approval berkas selesai | HR | Penjadwalan |
| Pertemuan dibuat/diubah | Seluruh peserta rapat | Jadwal versi aktif |
| Keputusan final lengkap | HR + peserta | Hasil seleksi/menunggu penempatan |
| Penempatan disahkan | Peserta + pembimbing | Konfirmasi/detail placement |
| Pembatalan diminta | HR | Placement dan alasan |
| Laporan dikirim | Pembimbing | Kiriman versi tertentu |
| Laporan direvisi/disetujui | Peserta | Laporan |
| Perubahan periode diajukan | Tiga pihak terkait | Change request |
| Magang diselesaikan | Peserta + pembimbing | Ringkasan |

Semua event_key unik per kejadian/versi dan penerima; tidak ada notifikasi ganda karena refresh. Deadline reminder hanya jika job aplikasi diaktifkan dan tetap idempoten.


---

## Dokumen 11: docs/09_IMPLEMENTATION_PLAN.md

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


---

## Dokumen 12: docs/10_ACCEPTANCE_TESTS.md

# Acceptance Tests dan UAT

Dokumen ini menentukan hasil yang diharapkan; bukan laporan bahwa pengujian aplikasi sudah dijalankan. Aplikasi belum dibuat dalam paket brief ini. AI coding mencatat hasil aktual lulus/gagal/belum diuji beserta bukti pada implementasi.

## 1. Dataset terkontrol

Gunakan database test terpisah, bukan data produksi. Sediakan dua HR (satu pengelola), Departemen IT/Keuangan, dua akun IT (satu pembimbing peserta A), satu akun Keuangan, peserta A/B/C. Tahun 2027 global 60; IT20, Keuangan10, Operasional25, cadangan5. Untuk kasus kuota sisa satu, gunakan fixture terpisah capacity1/used0, bukan mengubah production.

Clock dapat diinjeksi/fake pada service agar deadline/tahun dapat diuji tanpa mengganti waktu server. Fixture password dan akun demo tidak digunakan di produksi. Gunakan PDF test benign, file berukuran batas, dan teks/script uji tanpa data pribadi nyata.

## 2. Autentikasi dan akses

| ID | Given/When | Expected |
| --- | --- | --- |
| AT-01 | Publik daftar dengan role=hr dan can_manage_accounts=true | Akun tetap participant atau input terlarang ditolak; tidak ada privilege escalation |
| AT-02 | Password salah atau email tidak dikenal | Error generik sama; password tidak ditampilkan ulang |
| AT-03 | Login sukses | Session ID berganti, dashboard sesuai role DB |
| AT-04 | Session user dinonaktifkan/reset auth_version | Request terlindungi berikutnya ditolak |
| AT-05 | Peserta A mengakses detail/file/CSV milik B | 404 aman tanpa metadata B |
| AT-06 | Akun IT mengirim department_id Keuangan pada filter/action | Tidak melihat/mengubah data Keuangan |
| AT-07 | HR mengirim reviewer_role=department | Tidak menciptakan approval departemen |
| AT-08 | POST tanpa CSRF/CSRF salah | Ditolak tanpa perubahan DB/file/status |
| AT-09 | HR biasa mengubah capability akun | 403; audit percobaan bila kebijakan logging mengaktifkan |
| AT-10 | Nonaktifkan HR pengelola terakhir | Ditolak dengan penjelasan |
| AT-11 | Reset token digunakan dua kali atau expired | Hanya satu penggunaan valid; hash password dan auth_version berubah |
| AT-12 | Session idle/absolute timeout melewati batas | Diminta login ulang; draft DB tetap ada |

## 3. Lamaran dan review

| ID | Given/When | Expected |
| --- | --- | --- |
| AT-13 | Kirim tanpa dokumen wajib | 422 per field; tidak membuat submission/review |
| AT-14 | Dua request buat lamaran aktif oleh peserta sama | Tepat satu aktif; lainnya konflik/idempoten |
| AT-15 | HR approve, departemen pending | Tetap menunggu departemen, belum document_approved |
| AT-16 | Kedua approve versi dokumen sama | document_approved; HR bisa menjadwalkan |
| AT-17 | Salah satu reject walau pihak lain approve | rejected, alasan publik tampil; tidak dapat lanjut pertemuan |
| AT-18 | Salah satu minta revisi | Peserta dapat memperbaiki; versi lama tetap tersimpan |
| AT-19 | Revisi dikirim setelah approval lama | Nomor versi naik; kedua review versi baru pending |
| AT-20 | Reviewer menekan approve pada halaman versi lama | 409; tidak menyetujui dokumen baru |
| AT-21 | Checklist organisasi diubah setelah kandidat submit | Snapshot kandidat lama tidak berubah |
| AT-22 | Peserta mengubah departemen setelah submit | Ditolak; instruksi withdraw/lamaran baru |
| AT-23 | Peserta withdraw sebelum accepted | withdrawn; tidak menggunakan kuota |
| AT-24 | Catatan internal mengandung teks unik | Tidak ada pada HTML/JSON/notifikasi/CSV peserta |

## 4. Pertemuan dan final

| ID | Given/When | Expected |
| --- | --- | --- |
| AT-25 | Buat jadwal sebelum dua approval dokumen | Ditolak |
| AT-26 | Meeting dibuat tanpa perwakilan departemen yang benar | Ditolak |
| AT-27 | Dua HR membuat jadwal tumpang tindih untuk akun sama secara paralel | Satu berhasil; lainnya MEETING_CONFLICT |
| AT-28 | Peserta/HR/dept confirmed kemudian reschedule | Versi jadwal naik; respons aktif kembali pending, histori tetap |
| AT-29 | Final approval sebelum completed | Ditolak |
| AT-30 | Completed lalu dua final approved | final_approved; used_count belum naik |
| AT-31 | Satu final reject | rejected; tidak ada placement/ledger |
| AT-32 | no_show | Tidak auto-reject/auto-release; tindak lanjut HR terlihat |

## 5. Kuota tahunan dan konkurensi — kritis

| ID | Given/When | Expected |
| --- | --- | --- |
| AT-33 | Global60, penerimaan42 termasuk selesai17 dan aktif25 | Used42, remaining18, aktif25 |
| AT-34 | Peserta completed | Used tahunan tidak berkurang |
| AT-35 | Departemen tidak punya quota row untuk tahun | QUOTA_NOT_CONFIGURED, bukan unlimited |
| AT-36 | Global masih sisa tetapi dept penuh | Tidak diterima; tetap final_approved |
| AT-37 | Dept masih sisa tetapi global penuh | Tidak diterima; tidak ada ledger parsial |
| AT-38 | SUM alokasi departemen > global | Edit ditolak seluruhnya |
| AT-39 | Menurunkan kapasitas di bawah used atau alokasi | Ditolak; nilai sebelum tetap |
| AT-40 | Global/dept sisa satu, dua kandidat diterima serentak dengan dua koneksi DB | Tepat satu accepted, satu konflik; count/ledger=1 |
| AT-41 | Dua request accept untuk satu kandidat/operation_key sama | Satu placement, satu allocation; retry memberi hasil yang sama |
| AT-42 | Key sama dengan payload berbeda | 409 IDEMPOTENCY_KEY_REUSED |
| AT-43 | Kegagalan setelah insert placement sebelum update counter | Rollback total; tidak ada accepted/file assignment/ledger setengah jadi |
| AT-44 | Batal sebelum mulai oleh HR | cancelled dan satu release; global/dept used turun satu |
| AT-45 | Batal yang diulang | Tidak mengurangi counter dua kali |
| AT-46 | Peserta sudah actual_started_at lalu terminate | Jatah tetap terpakai |
| AT-47 | Pembatalan bersamaan konfirmasi mulai | Lock menjamin hanya transisi yang valid; tidak aktif dengan ledger released |
| AT-48 | Tahun berganti | Histori tahun lama utuh; tahun baru perlu konfigurasi sendiri |
| AT-49 | Cache used_count sengaja dibuat tidak cocok fixture ledger | Rekonsiliasi mendeteksi dan penerimaan diblok sampai diperbaiki |

AT-40 tidak sah bila dijalankan dua kali secara serial. Gunakan koneksi/transaksi berbeda dengan barrier agar kedua request berlomba. Tes harus memeriksa DB akhir, bukan hanya status HTTP.

## 6. Durasi, lintas tahun, dan perubahan

| ID | Given/When | Expected |
| --- | --- | --- |
| AT-50 | 1 Februari 2027–30 April 2027 | Valid minimum 3 bulan kalender |
| AT-51 | 1 Februari 2027–29 April 2027 | Ditolak walau selisih harinya mendekati 90 |
| AT-52 | 31 Januari 2027, tambah3bulan clamped | Exclusive minimum30April; akhir inklusif minimum29April |
| AT-53 | 31 Agustus 2027, tambah3bulan clamped | Exclusive minimum30November; akhir inklusif29November |
| AT-54 | Mulai Desember2026 selesai Februari2027 | Satu jatah2026; kalender2027 tetap menampilkan overlap |
| AT-55 | Perubahan periode belum tiga approval | Apply ditolak |
| AT-56 | Pindah tahun sebelum mulai, target tersedia | Release lama + allocate baru + tanggal/assignment berubah satu transaksi |
| AT-57 | Pindah tahun target penuh | Seluruh data lama tetap; tidak ada release tanpa allocation baru |
| AT-58 | Pindah tahun setelah actual_started_at | Ditolak |
| AT-59 | Memperpendek rentang yang memotong report submitted | Ditolak; histori tidak dihapus |
| AT-60 | Dua operasi transfer tahun saling berlawanan | Lock order konsisten; retry terbatas aman dan ledger tidak ganda |

Untuk tahun kabisat, uji fungsi clamped secara unit terpisah: 30 November2027 +3bulan =29Februari2028; 30November2026 +3bulan =28Februari2027. Ini test fungsi tanggal, bukan contoh batas durasi berbeda.

## 7. Laporan dan lifecycle

| ID | Given/When | Expected |
| --- | --- | --- |
| AT-61 | Placement diterima | Assignment weekly/final terbentuk sekali; upload masih terkunci sebelum aktif |
| AT-62 | Periode90hari inklusif | 13 weekly, minggu terakhir6hari; final1 |
| AT-63 | Jadwal mulai lewat tetapi HR belum konfirmasi benar mulai | Tidak auto-mengisi actual_started_at; dashboard HR memberi tindak lanjut |
| AT-64 | Peserta membuka dashboard aktif | Tombol upload minggu relevan satu klik, nyaman di360px |
| AT-65 | Save draft tanpa file | Boleh; submit tanpa file ditolak |
| AT-66 | File draft diganti setelah kiriman lama direvisi | File/review kiriman lama tetap dapat ditelusuri |
| AT-67 | Pembimbing lain satu departemen mencoba approve | 403; HR dapat mengalihkan pembimbing secara resmi |
| AT-68 | Pembimbing meminta revisi | Alasan tampil, peserta mengirim revision baru, review versi lama tetap |
| AT-69 | Stale review menunjuk submitted_revision lama | 409; tidak menyetujui revision berbeda |
| AT-70 | Kiriman pertama setelah due_at | Label late terpisah dari status review |
| AT-71 | Kiriman pertama tepat waktu, revisi sesudah deadline | Riwayat pertama tetap tepat waktu; timestamp revisi terlihat |
| AT-72 | Job melewati end_date pada active | pending_completion, laporan masih dapat diperbaiki |
| AT-73 | HR complete sebelum tanggal selesai atau ada report belum approved | Ditolak dengan checklist alasan |
| AT-74 | Semua laporan approved dan periode lewat | HR dapat completed; kuota tetap terpakai |
| AT-75 | Refresh/job dijalankan ulang | Tidak menggandakan assignment/notifikasi/lifecycle event |
| AT-76 | Minggu laporan belum mulai | Tidak dapat submit untuk masa depan |

## 8. File, request, dan tampilan

| ID | Given/When | Expected |
| --- | --- | --- |
| AT-77 | File lebih dari10MiB, MIME palsu, PHP/HTML berkedok PDF | Ditolak; tidak ada metadata sukses palsu |
| AT-78 | Nama file berisi traversal/karakter header | Disimpan dengan key acak; filename download disanitasi |
| AT-79 | Langsung akses storage URL/path | Tidak publik/tidak dapat dieksekusi |
| AT-80 | File gagal ditulis atau DB rollback | Tidak membuat submission sukses; orphan cleanup aman |
| AT-81 | Nama/komentar memuat script | Tampil sebagai teks, tidak dieksekusi |
| AT-82 | Sort/filter berisi SQL | Ditolak/di-allowlist; tidak memperluas query |
| AT-83 | Ekspor nilai diawali formula | Tidak menjadi formula spreadsheet saat dibuka |
| AT-84 | Dataset kosong | Empty state jelas, tanpa angka demo |
| AT-85 | Kalender, dashboard, CSV filter sama | Hasil konsisten; tahun kalender dan kuota diberi label terpisah |
| AT-86 | UI360/768/1280px dan zoom200% | Tidak ada tombol inti terpotong atau overflow halaman |
| AT-87 | Keyboard untuk login/form/dialog/drawer | Fokus terlihat dan urutan benar; Escape/fokus kembali bekerja |
| AT-88 | Status ditinjau/ditolak/revisi | Dapat dipahami tanpa mengandalkan warna saja |
| AT-89 | Refresh setelah POST sukses | Tidak mengirim ulang; PRG benar |
| AT-90 | Backup DB+file dipulihkan ke lingkungan bersih | Login, relasi, ledger, download, dan histori kembali konsisten |

## 9. Skenario UAT end-to-end

**E2E-01 berhasil:** peserta daftar → profil → upload → submit → HR approve → dept approve → meeting → semua konfirmasi → completed → dua final approved → HR sahkan → peserta konfirmasi → HR konfirmasi mulai → weekly/final → pembimbing approve → lewat akhir → HR complete. Verifikasi satu allocation tetap terhitung.

**E2E-02 revisi dan penolakan:** dept minta revisi → peserta kirim versi2 → approval versi1 tidak berlaku → HR/dept review versi2 → satu menolak → tidak bisa lanjut penempatan.

**E2E-03 lolos tetapi penuh:** dua final approved dengan dept penuh → HR melihat menunggu kuota → HR menaikkan/re-alokasi kapasitas valid → accept berhasil tanpa mengulang seleksi.

**E2E-04 lintas tahun:** calon mulai Desember lalu meminta Januari sebelum mulai → tiga pihak menyetujui → transfer atomik → kuota tahun baru dan kalender berubah benar; jika target penuh, kondisi lama utuh.

**E2E-05 laporan lewat deadline:** peserta mengirim terlambat, diminta revisi, mengirim ulang, pembimbing menyetujui → status approved dengan histori keterlambatan tetap terlihat; HR tidak perlu approve ulang laporan.

## 10. Format bukti hasil

Catat test_id, tanggal/versi commit, environment, fixture, langkah aktual, expected, actual, status, dan bukti seperlunya (query ringkas/screenshot tanpa data sensitif). Tidak perlu tes tampilan yang hanya menyalin markup; utamakan perilaku. Sebelum rilis, seluruh test kuota/akses/status/file kritis wajib lulus; test yang belum dijalankan ditandai eksplisit.


---

## Dokumen 13: docs/11_DECISIONS.md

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
