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
