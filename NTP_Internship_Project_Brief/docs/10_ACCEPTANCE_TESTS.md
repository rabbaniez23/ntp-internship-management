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
