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
