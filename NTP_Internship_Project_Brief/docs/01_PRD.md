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
