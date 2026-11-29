-- 001_schema.sql — skema inti NTP Internship Management (docs/06_DATABASE_SPEC.md)
-- Kompatibel MySQL 8.4 & MariaDB 10.11: InnoDB, utf8mb4_unicode_ci, CHECK, generated STORED.
-- Waktu kejadian DATETIME(6) dalam UTC (sesi koneksi time_zone = '+00:00'); tanggal magang DATE lokal.

CREATE TABLE departments (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code          VARCHAR(30)  NOT NULL,
  name          VARCHAR(120) NOT NULL,
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at    DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  version       INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_departments_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
  id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name                 VARCHAR(150) NOT NULL,
  email                VARCHAR(254) NOT NULL,
  password_hash        VARCHAR(255) NOT NULL,
  role                 VARCHAR(20)  NOT NULL,
  department_id        BIGINT UNSIGNED NULL,
  can_manage_accounts  TINYINT(1)   NOT NULL DEFAULT 0,
  is_active            TINYINT(1)   NOT NULL DEFAULT 1,
  must_change_password TINYINT(1)   NOT NULL DEFAULT 0,
  password_changed_at  DATETIME(6)  NULL,
  last_login_at        DATETIME(6)  NULL,
  auth_version         INT UNSIGNED NOT NULL DEFAULT 1,
  created_at           DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at           DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  version              INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY ix_users_dept_role (department_id, role, is_active),
  CONSTRAINT fk_users_department FOREIGN KEY (department_id) REFERENCES departments (id),
  CONSTRAINT ck_users_role CHECK (role IN ('participant', 'hr', 'department')),
  CONSTRAINT ck_users_dept CHECK ((role = 'department' AND department_id IS NOT NULL) OR (role <> 'department' AND department_id IS NULL)),
  CONSTRAINT ck_users_manage CHECK (can_manage_accounts = 0 OR role = 'hr')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE participant_profiles (
  user_id         BIGINT UNSIGNED NOT NULL,
  phone           VARCHAR(30)  NULL,
  institution     VARCHAR(180) NULL,
  study_program   VARCHAR(150) NULL,
  education_level VARCHAR(50)  NULL,
  created_at      DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at      DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  version         INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (user_id),
  CONSTRAINT fk_profiles_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================== Kuota =====================

CREATE TABLE annual_quotas (
  year               SMALLINT UNSIGNED NOT NULL,
  capacity           INT UNSIGNED NOT NULL,
  used_count         INT UNSIGNED NOT NULL DEFAULT 0,
  is_open            TINYINT(1)   NOT NULL DEFAULT 1,
  integrity_blocked  TINYINT(1)   NOT NULL DEFAULT 0,
  last_reconciled_at DATETIME(6)  NULL,
  created_at         DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at         DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  version            INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (year),
  CONSTRAINT ck_annual_used CHECK (used_count <= capacity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE department_quotas (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  quota_year    SMALLINT UNSIGNED NOT NULL,
  department_id BIGINT UNSIGNED NOT NULL,
  capacity      INT UNSIGNED NOT NULL,
  used_count    INT UNSIGNED NOT NULL DEFAULT 0,
  created_at    DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at    DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  version       INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_dept_quota (quota_year, department_id),
  CONSTRAINT fk_dq_year FOREIGN KEY (quota_year) REFERENCES annual_quotas (year),
  CONSTRAINT fk_dq_department FOREIGN KEY (department_id) REFERENCES departments (id),
  CONSTRAINT ck_dq_used CHECK (used_count <= capacity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================== Lamaran & dokumen =====================

CREATE TABLE document_requirements (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code           VARCHAR(40)  NOT NULL,
  label          VARCHAR(150) NOT NULL,
  description    TEXT         NULL,
  is_required    TINYINT(1)   NOT NULL DEFAULT 1,
  is_active      TINYINT(1)   NOT NULL DEFAULT 1,
  sort_order     INT          NOT NULL DEFAULT 0,
  allowed_mime   VARCHAR(100) NOT NULL DEFAULT 'application/pdf',
  max_size_bytes INT UNSIGNED NOT NULL DEFAULT 10485760,
  created_at     DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at     DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  version        INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_requirements_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE applications (
  id                         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  public_number              VARCHAR(40)  NOT NULL,
  participant_id             BIGINT UNSIGNED NOT NULL,
  department_id              BIGINT UNSIGNED NOT NULL,
  status                     VARCHAR(40)  NOT NULL DEFAULT 'draft',
  proposed_start_date        DATE         NOT NULL,
  proposed_end_date          DATE         NOT NULL,
  motivation                 TEXT         NULL,
  current_submission_version INT UNSIGNED NOT NULL DEFAULT 0,
  current_final_version      INT UNSIGNED NULL,
  submitted_at               DATETIME(6)  NULL,
  rejected_at                DATETIME(6)  NULL,
  rejected_by                BIGINT UNSIGNED NULL,
  public_rejection_reason    TEXT         NULL,
  withdrawn_at               DATETIME(6)  NULL,
  created_at                 DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at                 DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  version                    INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_applications_number (public_number),
  KEY ix_app_participant (participant_id, status),
  KEY ix_app_department (department_id, status, submitted_at),
  KEY ix_app_status (status, submitted_at),
  CONSTRAINT fk_app_participant FOREIGN KEY (participant_id) REFERENCES users (id),
  CONSTRAINT fk_app_department FOREIGN KEY (department_id) REFERENCES departments (id),
  CONSTRAINT fk_app_rejected_by FOREIGN KEY (rejected_by) REFERENCES users (id),
  CONSTRAINT ck_app_status CHECK (status IN ('draft','submitted','under_review','revision_requested','document_approved','meeting_scheduled','awaiting_final_decision','final_approved','accepted','rejected','withdrawn')),
  CONSTRAINT ck_app_period CHECK (proposed_end_date >= proposed_start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE application_submissions (
  id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  application_id           BIGINT UNSIGNED NOT NULL,
  submission_version       INT UNSIGNED NOT NULL,
  profile_snapshot         JSON         NOT NULL,
  proposed_period_snapshot JSON         NOT NULL,
  submitted_at             DATETIME(6)  NOT NULL,
  submitted_by             BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_submission (application_id, submission_version),
  CONSTRAINT fk_sub_application FOREIGN KEY (application_id) REFERENCES applications (id),
  CONSTRAINT fk_sub_user FOREIGN KEY (submitted_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE application_requirement_snapshots (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  application_id BIGINT UNSIGNED NOT NULL,
  requirement_id BIGINT UNSIGNED NOT NULL,
  code           VARCHAR(40)  NOT NULL,
  label          VARCHAR(150) NOT NULL,
  description    TEXT         NULL,
  is_required    TINYINT(1)   NOT NULL,
  allowed_mime   VARCHAR(100) NOT NULL,
  max_size_bytes INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_req_snapshot (application_id, requirement_id),
  CONSTRAINT fk_rs_application FOREIGN KEY (application_id) REFERENCES applications (id),
  CONSTRAINT fk_rs_requirement FOREIGN KEY (requirement_id) REFERENCES document_requirements (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================== File privat =====================

CREATE TABLE files (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  storage_key    VARCHAR(255) NOT NULL,
  original_name  VARCHAR(255) NOT NULL,
  detected_mime  VARCHAR(100) NOT NULL,
  size_bytes     BIGINT UNSIGNED NOT NULL,
  sha256         CHAR(64)     NOT NULL,
  uploaded_by    BIGINT UNSIGNED NOT NULL,
  created_at     DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  scan_state     VARCHAR(20)  NOT NULL DEFAULT 'not_configured',
  quarantined_at DATETIME(6)  NULL,
  deleted_at     DATETIME(6)  NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_files_storage (storage_key),
  CONSTRAINT fk_files_user FOREIGN KEY (uploaded_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE application_documents (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  application_id     BIGINT UNSIGNED NOT NULL,
  requirement_id     BIGINT UNSIGNED NOT NULL,
  submission_version INT UNSIGNED NOT NULL,
  file_id            BIGINT UNSIGNED NOT NULL,
  uploaded_by        BIGINT UNSIGNED NOT NULL,
  created_at         DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at         DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_app_doc (application_id, submission_version, requirement_id),
  KEY ix_doc_file (file_id),
  CONSTRAINT fk_doc_application FOREIGN KEY (application_id) REFERENCES applications (id),
  CONSTRAINT fk_doc_requirement FOREIGN KEY (requirement_id) REFERENCES document_requirements (id),
  CONSTRAINT fk_doc_file FOREIGN KEY (file_id) REFERENCES files (id),
  CONSTRAINT fk_doc_user FOREIGN KEY (uploaded_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE application_reviews (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  application_id BIGINT UNSIGNED NOT NULL,
  phase          VARCHAR(20)  NOT NULL,
  phase_version  INT UNSIGNED NOT NULL,
  reviewer_role  VARCHAR(20)  NOT NULL,
  decision       VARCHAR(30)  NOT NULL DEFAULT 'pending',
  actor_user_id  BIGINT UNSIGNED NULL,
  public_reason  TEXT         NULL,
  internal_note  TEXT         NULL,
  decided_at     DATETIME(6)  NULL,
  created_at     DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at     DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  version        INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_review (application_id, phase, phase_version, reviewer_role),
  KEY ix_review_pending (reviewer_role, decision, phase),
  CONSTRAINT fk_review_application FOREIGN KEY (application_id) REFERENCES applications (id),
  CONSTRAINT fk_review_actor FOREIGN KEY (actor_user_id) REFERENCES users (id),
  CONSTRAINT ck_review_phase CHECK (phase IN ('document', 'final')),
  CONSTRAINT ck_review_role CHECK (reviewer_role IN ('hr', 'department')),
  CONSTRAINT ck_review_decision CHECK (decision IN ('pending', 'approved', 'revision_requested', 'rejected')),
  CONSTRAINT ck_review_final_no_revision CHECK (phase = 'document' OR decision <> 'revision_requested')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================== Pertemuan =====================

CREATE TABLE meetings (
  id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  application_id           BIGINT UNSIGNED NOT NULL,
  status                   VARCHAR(20)  NOT NULL DEFAULT 'scheduled',
  starts_at                DATETIME(6)  NOT NULL,
  ends_at                  DATETIME(6)  NOT NULL,
  timezone                 VARCHAR(50)  NOT NULL DEFAULT 'Asia/Jakarta',
  mode                     VARCHAR(20)  NOT NULL,
  location                 TEXT         NULL,
  meeting_url              VARCHAR(2048) NULL,
  public_note              TEXT         NULL,
  internal_outcome         TEXT         NULL,
  completed_at             DATETIME(6)  NULL,
  created_by               BIGINT UNSIGNED NOT NULL,
  created_at               DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at               DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  version                  INT UNSIGNED NOT NULL DEFAULT 1,
  scheduled_application_id BIGINT UNSIGNED AS (CASE WHEN status = 'scheduled' THEN application_id ELSE NULL END) STORED,
  PRIMARY KEY (id),
  UNIQUE KEY uq_meeting_scheduled (scheduled_application_id),
  KEY ix_meeting_status (status, starts_at),
  KEY ix_meeting_application (application_id, status),
  CONSTRAINT fk_meeting_application FOREIGN KEY (application_id) REFERENCES applications (id),
  CONSTRAINT fk_meeting_creator FOREIGN KEY (created_by) REFERENCES users (id),
  CONSTRAINT ck_meeting_time CHECK (ends_at > starts_at),
  CONSTRAINT ck_meeting_status CHECK (status IN ('scheduled', 'completed', 'cancelled', 'no_show')),
  CONSTRAINT ck_meeting_mode CHECK (mode IN ('online', 'onsite'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE meeting_participants (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  meeting_id      BIGINT UNSIGNED NOT NULL,
  meeting_version INT UNSIGNED NOT NULL,
  user_id         BIGINT UNSIGNED NOT NULL,
  response        VARCHAR(30)  NOT NULL DEFAULT 'pending',
  response_note   TEXT         NULL,
  responded_at    DATETIME(6)  NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_meeting_participant (meeting_id, meeting_version, user_id),
  KEY ix_mp_user (user_id, meeting_id, meeting_version),
  CONSTRAINT fk_mp_meeting FOREIGN KEY (meeting_id) REFERENCES meetings (id),
  CONSTRAINT fk_mp_user FOREIGN KEY (user_id) REFERENCES users (id),
  CONSTRAINT ck_mp_response CHECK (response IN ('pending', 'confirmed', 'reschedule_requested'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================== Penempatan & perubahan =====================

CREATE TABLE placements (
  id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  application_id           BIGINT UNSIGNED NOT NULL,
  participant_id           BIGINT UNSIGNED NOT NULL,
  department_id            BIGINT UNSIGNED NOT NULL,
  supervisor_user_id       BIGINT UNSIGNED NOT NULL,
  quota_year               SMALLINT UNSIGNED NOT NULL,
  start_date               DATE         NOT NULL,
  end_date                 DATE         NOT NULL,
  effective_end_date       DATE         NULL,
  status                   VARCHAR(40)  NOT NULL DEFAULT 'pending_confirmation',
  accepted_at              DATETIME(6)  NOT NULL,
  accepted_by              BIGINT UNSIGNED NOT NULL,
  participant_confirmed_at DATETIME(6)  NULL,
  actual_started_at        DATETIME(6)  NULL,
  completed_at             DATETIME(6)  NULL,
  cancelled_at             DATETIME(6)  NULL,
  terminated_at            DATETIME(6)  NULL,
  closure_reason           TEXT         NULL,
  created_at               DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at               DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  version                  INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_placement_application (application_id),
  KEY ix_pl_department (department_id, status, start_date, end_date),
  KEY ix_pl_supervisor (supervisor_user_id, status),
  KEY ix_pl_participant (participant_id, status),
  KEY ix_pl_quota (quota_year, department_id),
  CONSTRAINT fk_pl_application FOREIGN KEY (application_id) REFERENCES applications (id),
  CONSTRAINT fk_pl_participant FOREIGN KEY (participant_id) REFERENCES users (id),
  CONSTRAINT fk_pl_department FOREIGN KEY (department_id) REFERENCES departments (id),
  CONSTRAINT fk_pl_supervisor FOREIGN KEY (supervisor_user_id) REFERENCES users (id),
  CONSTRAINT fk_pl_year FOREIGN KEY (quota_year) REFERENCES annual_quotas (year),
  CONSTRAINT fk_pl_accepted_by FOREIGN KEY (accepted_by) REFERENCES users (id),
  CONSTRAINT ck_pl_period CHECK (end_date >= start_date),
  CONSTRAINT ck_pl_status CHECK (status IN ('pending_confirmation','scheduled','active','pending_completion','completed','cancelled','terminated'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quota_allocations (
  id                      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  placement_id            BIGINT UNSIGNED NOT NULL,
  participant_id          BIGINT UNSIGNED NOT NULL,
  quota_year              SMALLINT UNSIGNED NOT NULL,
  department_quota_id     BIGINT UNSIGNED NOT NULL,
  allocated_at            DATETIME(6)  NOT NULL,
  allocated_by            BIGINT UNSIGNED NOT NULL,
  released_at             DATETIME(6)  NULL,
  released_by             BIGINT UNSIGNED NULL,
  release_reason          VARCHAR(500) NULL,
  release_kind            VARCHAR(30)  NULL,
  transferred_from_id     BIGINT UNSIGNED NULL,
  active_placement_key    BIGINT UNSIGNED AS (CASE WHEN released_at IS NULL THEN placement_id ELSE NULL END) STORED,
  active_participant_year VARCHAR(40) AS (CASE WHEN released_at IS NULL THEN CONCAT(participant_id, ':', quota_year) ELSE NULL END) STORED,
  PRIMARY KEY (id),
  UNIQUE KEY uq_alloc_active_placement (active_placement_key),
  UNIQUE KEY uq_alloc_active_participant_year (active_participant_year),
  KEY ix_alloc_year (quota_year, released_at),
  KEY ix_alloc_dept (department_quota_id, released_at),
  KEY ix_alloc_participant (participant_id, quota_year),
  CONSTRAINT fk_alloc_placement FOREIGN KEY (placement_id) REFERENCES placements (id),
  CONSTRAINT fk_alloc_participant FOREIGN KEY (participant_id) REFERENCES users (id),
  CONSTRAINT fk_alloc_year FOREIGN KEY (quota_year) REFERENCES annual_quotas (year),
  CONSTRAINT fk_alloc_dq FOREIGN KEY (department_quota_id) REFERENCES department_quotas (id),
  CONSTRAINT fk_alloc_by FOREIGN KEY (allocated_by) REFERENCES users (id),
  CONSTRAINT fk_alloc_released_by FOREIGN KEY (released_by) REFERENCES users (id),
  CONSTRAINT fk_alloc_from FOREIGN KEY (transferred_from_id) REFERENCES quota_allocations (id),
  CONSTRAINT ck_alloc_release CHECK (
    (released_at IS NULL AND released_by IS NULL AND release_reason IS NULL AND release_kind IS NULL)
    OR (released_at IS NOT NULL AND released_by IS NOT NULL AND release_reason IS NOT NULL AND release_kind IN ('cancel_before_start', 'year_transfer'))
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE placement_change_requests (
  id                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  placement_id          BIGINT UNSIGNED NOT NULL,
  proposed_start_date   DATE         NOT NULL,
  proposed_end_date     DATE         NOT NULL,
  previous_start_date   DATE         NOT NULL,
  previous_end_date     DATE         NOT NULL,
  placement_version     INT UNSIGNED NOT NULL,
  status                VARCHAR(20)  NOT NULL DEFAULT 'pending',
  reason                TEXT         NOT NULL,
  requested_by          BIGINT UNSIGNED NOT NULL,
  applied_at            DATETIME(6)  NULL,
  created_at            DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at            DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  version               INT UNSIGNED NOT NULL DEFAULT 1,
  pending_placement_key BIGINT UNSIGNED AS (CASE WHEN status = 'pending' THEN placement_id ELSE NULL END) STORED,
  PRIMARY KEY (id),
  UNIQUE KEY uq_change_pending (pending_placement_key),
  CONSTRAINT fk_pcr_placement FOREIGN KEY (placement_id) REFERENCES placements (id),
  CONSTRAINT fk_pcr_user FOREIGN KEY (requested_by) REFERENCES users (id),
  CONSTRAINT ck_pcr_status CHECK (status IN ('pending', 'approved', 'rejected', 'applied', 'cancelled')),
  CONSTRAINT ck_pcr_period CHECK (proposed_end_date >= proposed_start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE placement_change_approvals (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  change_request_id BIGINT UNSIGNED NOT NULL,
  approver_role     VARCHAR(20)  NOT NULL,
  decision          VARCHAR(20)  NOT NULL DEFAULT 'pending',
  actor_user_id     BIGINT UNSIGNED NULL,
  decided_at        DATETIME(6)  NULL,
  reason            TEXT         NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pca (change_request_id, approver_role),
  CONSTRAINT fk_pca_request FOREIGN KEY (change_request_id) REFERENCES placement_change_requests (id),
  CONSTRAINT fk_pca_actor FOREIGN KEY (actor_user_id) REFERENCES users (id),
  CONSTRAINT ck_pca_role CHECK (approver_role IN ('participant', 'hr', 'department')),
  CONSTRAINT ck_pca_decision CHECK (decision IN ('pending', 'approved', 'rejected'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================== Laporan =====================

CREATE TABLE report_assignments (
  id                      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  placement_id            BIGINT UNSIGNED NOT NULL,
  kind                    VARCHAR(10)  NOT NULL,
  week_index              INT UNSIGNED NOT NULL,
  period_start            DATE         NOT NULL,
  period_end              DATE         NOT NULL,
  due_at                  DATETIME(6)  NULL,
  status                  VARCHAR(30)  NOT NULL DEFAULT 'draft',
  current_revision_number INT UNSIGNED NOT NULL DEFAULT 0,
  submitted_revision_id   BIGINT UNSIGNED NULL,
  approved_revision_id    BIGINT UNSIGNED NULL,
  first_submitted_at      DATETIME(6)  NULL,
  approved_by             BIGINT UNSIGNED NULL,
  approved_at             DATETIME(6)  NULL,
  created_at              DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  updated_at              DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  version                 INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_assignment (placement_id, kind, week_index),
  KEY ix_assignment_due (status, due_at),
  CONSTRAINT fk_ra_placement FOREIGN KEY (placement_id) REFERENCES placements (id),
  CONSTRAINT fk_ra_approved_by FOREIGN KEY (approved_by) REFERENCES users (id),
  CONSTRAINT ck_ra_kind CHECK (kind IN ('weekly', 'final')),
  CONSTRAINT ck_ra_week CHECK ((kind = 'weekly' AND week_index >= 1 AND due_at IS NOT NULL) OR (kind = 'final' AND week_index = 0)),
  CONSTRAINT ck_ra_status CHECK (status IN ('draft', 'submitted', 'revision_requested', 'approved')),
  CONSTRAINT ck_ra_period CHECK (period_end >= period_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE report_revisions (
  id                      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  report_assignment_id    BIGINT UNSIGNED NOT NULL,
  revision_number         INT UNSIGNED NOT NULL,
  file_id                 BIGINT UNSIGNED NULL,
  summary                 TEXT         NULL,
  saved_at                DATETIME(6)  NOT NULL,
  submitted_at            DATETIME(6)  NULL,
  submitted_by            BIGINT UNSIGNED NULL,
  review_decision         VARCHAR(30)  NULL,
  reviewed_by             BIGINT UNSIGNED NULL,
  reviewed_at             DATETIME(6)  NULL,
  public_review_note      TEXT         NULL,
  is_first_submission_late TINYINT(1)  NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_revision (report_assignment_id, revision_number),
  CONSTRAINT fk_rr_assignment FOREIGN KEY (report_assignment_id) REFERENCES report_assignments (id),
  CONSTRAINT fk_rr_file FOREIGN KEY (file_id) REFERENCES files (id),
  CONSTRAINT fk_rr_submitted_by FOREIGN KEY (submitted_by) REFERENCES users (id),
  CONSTRAINT fk_rr_reviewed_by FOREIGN KEY (reviewed_by) REFERENCES users (id),
  CONSTRAINT ck_rr_decision CHECK (review_decision IS NULL OR review_decision IN ('approved', 'revision_requested'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE report_assignments
  ADD CONSTRAINT fk_ra_submitted_rev FOREIGN KEY (submitted_revision_id) REFERENCES report_revisions (id),
  ADD CONSTRAINT fk_ra_approved_rev FOREIGN KEY (approved_revision_id) REFERENCES report_revisions (id);

CREATE TABLE report_comments (
  id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  report_assignment_id BIGINT UNSIGNED NOT NULL,
  report_revision_id   BIGINT UNSIGNED NULL,
  author_user_id       BIGINT UNSIGNED NOT NULL,
  body                 TEXT         NOT NULL,
  created_at           DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  KEY ix_comment_assignment (report_assignment_id, created_at),
  CONSTRAINT fk_rc_assignment FOREIGN KEY (report_assignment_id) REFERENCES report_assignments (id),
  CONSTRAINT fk_rc_revision FOREIGN KEY (report_revision_id) REFERENCES report_revisions (id),
  CONSTRAINT fk_rc_author FOREIGN KEY (author_user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================== Operasional =====================

CREATE TABLE notifications (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  recipient_user_id BIGINT UNSIGNED NOT NULL,
  event_key         VARCHAR(150) NOT NULL,
  type              VARCHAR(80)  NOT NULL,
  title             VARCHAR(150) NOT NULL,
  body              TEXT         NOT NULL,
  target_type       VARCHAR(40)  NOT NULL,
  target_id         BIGINT UNSIGNED NOT NULL,
  read_at           DATETIME(6)  NULL,
  created_at        DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_notification_event (recipient_user_id, event_key),
  KEY ix_notification_inbox (recipient_user_id, read_at, created_at),
  CONSTRAINT fk_notification_user FOREIGN KEY (recipient_user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_logs (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_user_id BIGINT UNSIGNED NULL,
  event_type    VARCHAR(100) NOT NULL,
  entity_type   VARCHAR(50)  NOT NULL,
  entity_id     BIGINT UNSIGNED NOT NULL,
  before_data   JSON         NULL,
  after_data    JSON         NULL,
  reason        TEXT         NULL,
  request_id    VARCHAR(64)  NOT NULL,
  created_at    DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  KEY ix_audit_entity (entity_type, entity_id, created_at),
  CONSTRAINT fk_audit_actor FOREIGN KEY (actor_user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_reset_tokens (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64)     NOT NULL,
  expires_at DATETIME(6)  NOT NULL,
  used_at    DATETIME(6)  NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_reset_token (token_hash),
  KEY ix_reset_user (user_id, used_at),
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users (id),
  CONSTRAINT fk_reset_creator FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE operation_keys (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_user_id BIGINT UNSIGNED NOT NULL,
  action        VARCHAR(80)  NOT NULL,
  operation_key CHAR(64)     NOT NULL,
  request_hash  CHAR(64)     NOT NULL,
  result_type   VARCHAR(50)  NULL,
  result_id     BIGINT UNSIGNED NULL,
  created_at    DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  UNIQUE KEY uq_operation (actor_user_id, action, operation_key),
  KEY ix_operation_created (created_at),
  CONSTRAINT fk_operation_actor FOREIGN KEY (actor_user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE app_settings (
  setting_key VARCHAR(100) NOT NULL,
  value_json  JSON         NOT NULL,
  updated_by  BIGINT UNSIGNED NULL,
  updated_at  DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  version     INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (setting_key),
  CONSTRAINT fk_settings_user FOREIGN KEY (updated_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Penyimpanan server untuk rate limit login (docs/07 §3): kombinasi akun/IP.
CREATE TABLE login_attempts (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  key_hash     CHAR(64)     NOT NULL,
  ip           VARCHAR(45)  NOT NULL,
  succeeded    TINYINT(1)   NOT NULL DEFAULT 0,
  attempted_at DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  KEY ix_login_key (key_hash, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
