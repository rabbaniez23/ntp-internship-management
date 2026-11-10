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
