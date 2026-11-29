<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\ReportRepository;
use App\Support\Clock;
use App\Support\Db;
use App\Support\HttpException;
use App\Support\Validator;
use App\Support\ValidationException;

/**
 * Laporan mingguan & akhir (BR-30…BR-35, BR-41). Setiap unggahan menyimpan revisi baru;
 * kiriman yang sudah direview tidak pernah ditimpa. Hanya pembimbing yang ditetapkan yang menilai.
 */
final class ReportService
{
    /** Hak lihat: peserta pemilik, HR, akun departemen yang sama. */
    public static function canView(array $user, array $a): bool
    {
        return match ($user['role']) {
            'participant' => (int) $a['participant_id'] === (int) $user['id'],
            'hr'          => true,
            'department'  => (int) $a['department_id'] === (int) $user['department_id'],
            default       => false,
        };
    }

    public static function isSupervisor(array $user, array $a): bool
    {
        return $user['role'] === 'department' && (int) $a['supervisor_user_id'] === (int) $user['id'];
    }

    /** Status tampilan + atribut keterlambatan (late bukan status review, BR-34). */
    public static function display(array $a): array
    {
        $today = Clock::todayLocal();
        $notDue = $a['kind'] === 'weekly' && $a['period_start'] > $today;
        $late = $a['due_at'] !== null && $a['first_submitted_at'] !== null && $a['first_submitted_at'] > $a['due_at'];
        $overdue = $a['due_at'] !== null && $a['first_submitted_at'] === null && $a['due_at'] < Clock::nowDb();
        return [
            'status'  => $notDue ? 'not_due' : $a['status'],
            'late'    => $late,
            'overdue' => $overdue,
            'current' => $a['kind'] === 'weekly' && $a['period_start'] <= $today && $a['period_end'] >= $today,
        ];
    }

    /** Laporan dapat diisi peserta: placement aktif/menunggu penyelesaian, minggu sudah mulai, belum disetujui/menunggu review. */
    private static function assertEditable(array $a, array $placement): void
    {
        if (!in_array($placement['status'], ['active', 'pending_completion'], true)) {
            throw HttpException::conflict('INVALID_TRANSITION', $placement['status'] === 'completed' ? 'Magang sudah selesai; laporan hanya dapat dibaca.' : 'Laporan dibuka setelah HR mengonfirmasi magangmu dimulai.');
        }
        if ($a['kind'] === 'weekly' && $a['period_start'] > Clock::todayLocal()) {
            throw HttpException::conflict('INVALID_TRANSITION', 'Minggu ini belum dimulai.');
        }
        if ($a['status'] === 'approved') {
            throw HttpException::conflict('INVALID_TRANSITION', 'Laporan sudah disetujui. Pembimbing dapat membukanya kembali bila perlu revisi.');
        }
        if ($a['status'] === 'submitted') {
            throw HttpException::conflict('INVALID_TRANSITION', 'Laporan sedang direview pembimbing. Tunggu hasil review.');
        }
    }

    private static function lockWithPlacement(array $user, int $id): array
    {
        $a = ReportRepository::lock($id);
        $p = $a ? Db::one('SELECT * FROM placements WHERE id = ? FOR UPDATE', [$a['placement_id']]) : null;
        if ($a === null || $p === null) {
            throw HttpException::notFound();
        }
        $full = ['participant_id' => $p['participant_id'], 'department_id' => $p['department_id'], 'supervisor_user_id' => $p['supervisor_user_id']] + $a;
        if (!self::canView($user, $full)) {
            throw HttpException::notFound();
        }
        return [$a, $p, $full];
    }

    /** POST /reports/{id}/draft — simpan ringkasan + file (opsional) sebagai revisi draf. */
    public static function saveDraft(array $user, int $id, array $in, ?array $upload): void
    {
        $summary = trim((string) ($in['summary'] ?? ''));
        (new Validator(['summary' => $summary]))->length('summary', 0, 2000, 'Ringkasan maksimal 2.000 karakter.')->validate();
        $hasFile = $upload !== null && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        // Cek akses & status sebelum menulis file.
        $pre = ReportRepository::find($id);
        if ($pre === null || !self::canView($user, $pre) || $user['role'] !== 'participant') {
            throw HttpException::notFound();
        }
        $fileId = $hasFile ? FileService::storeUploadedPdf($upload, (int) $user['id'], 'file') : null;

        Db::transaction(static function () use ($user, $id, $in, $summary, $fileId): void {
            [$a, $p] = self::lockWithPlacement($user, $id);
            if ((int) $p['participant_id'] !== (int) $user['id']) {
                throw HttpException::notFound();
            }
            if ((int) $a['version'] !== (int) ($in['expected_version'] ?? -1)) {
                throw HttpException::stale();
            }
            self::assertEditable($a, $p);
            $draft = ReportRepository::openDraft($id);
            if ($draft) {
                Db::exec('UPDATE report_revisions SET summary = ?, file_id = COALESCE(?, file_id), saved_at = ? WHERE id = ?', [$summary !== '' ? $summary : null, $fileId, Clock::nowDb(), $draft['id']]);
            } else {
                $n = (int) $a['current_revision_number'] + 1;
                // Revisi baru membawa file kiriman sebelumnya bila peserta belum mengganti file.
                $prev = $a['submitted_revision_id'] ? ReportRepository::revision((int) $a['submitted_revision_id']) : null;
                Db::insert('INSERT INTO report_revisions (report_assignment_id, revision_number, file_id, summary, saved_at) VALUES (?, ?, ?, ?, ?)',
                    [$id, $n, $fileId ?? ($prev['file_id'] ?? null), $summary !== '' ? $summary : ($prev['summary'] ?? null), Clock::nowDb()]);
                Db::exec('UPDATE report_assignments SET current_revision_number = ? WHERE id = ?', [$n, $id]);
            }
            Db::exec('UPDATE report_assignments SET version = version + 1, updated_at = ? WHERE id = ?', [Clock::nowDb(), $id]);
        });
    }

    /** POST /reports/{id}/submit — file wajib; menetapkan pointer kiriman & fakta keterlambatan. */
    public static function submit(array $user, int $id, array $in): void
    {
        Db::transaction(static function () use ($user, $id, $in): void {
            OperationService::once((int) $user['id'], 'report.submit', (string) ($in['operation_key'] ?? ''), ['report_id' => $id], static function () use ($user, $id, $in): array {
                [$a, $p] = self::lockWithPlacement($user, $id);
                if ((int) $p['participant_id'] !== (int) $user['id']) {
                    throw HttpException::notFound();
                }
                if ((int) $a['version'] !== (int) ($in['expected_version'] ?? -1)) {
                    throw HttpException::stale();
                }
                self::assertEditable($a, $p);
                $draft = ReportRepository::openDraft($id);
                if ($draft === null || $draft['file_id'] === null) {
                    throw new ValidationException(['file' => 'Unggah file PDF laporan terlebih dahulu.']);
                }
                $now = Clock::nowDb();
                $first = $a['first_submitted_at'] === null;
                $late = $a['due_at'] !== null && $now > $a['due_at'];
                Db::exec('UPDATE report_revisions SET submitted_at = ?, submitted_by = ?, is_first_submission_late = ? WHERE id = ?',
                    [$now, $user['id'], $first ? ($late ? 1 : 0) : null, $draft['id']]);
                Db::exec("UPDATE report_assignments SET status = 'submitted', submitted_revision_id = ?, first_submitted_at = COALESCE(first_submitted_at, ?), version = version + 1, updated_at = ? WHERE id = ?",
                    [$draft['id'], $now, $now, $id]);
                $label = $a['kind'] === 'final' ? 'Laporan akhir' : 'Laporan minggu ke-' . $a['week_index'];
                AuditService::record((int) $user['id'], 'report.submitted', 'report', $id, ['status' => $a['status']], ['status' => 'submitted', 'revision' => (int) $draft['revision_number'], 'late' => $late]);
                NotificationService::send([(int) $p['supervisor_user_id']], "report:{$id}:submitted:r{$draft['revision_number']}", 'report_submitted', $label . ' menunggu review',
                    $user['name'] . ' mengirim ' . strtolower($label) . ' (versi ' . $draft['revision_number'] . ')' . ($late ? ' — terlambat.' : '.'), 'report', $id);
                return ['report', $id];
            });
        });
    }

    /** POST /reports/{id}/review — hanya pembimbing yang ditetapkan; menilai revisi tertentu (BR-32, BR-33). */
    public static function review(array $user, int $id, array $in): void
    {
        $decision = (string) ($in['decision'] ?? '');
        $reason = trim((string) ($in['public_reason'] ?? ''));
        $v = new Validator(['decision' => $decision, 'public_reason' => $reason]);
        $v->in('decision', ['approved', 'revision_requested'], 'Pilih keputusan.');
        if ($decision === 'revision_requested') {
            $v->required('public_reason', 'Komentar wajib diisi saat meminta revisi.');
        }
        $v->length('public_reason', 5, 2000, 'Komentar 5–2.000 karakter.')->validate();

        Db::transaction(static function () use ($user, $id, $in, $decision, $reason): void {
            OperationService::once((int) $user['id'], 'report.review', (string) ($in['operation_key'] ?? ''), ['report_id' => $id, 'decision' => $decision], static function () use ($user, $id, $in, $decision, $reason): array {
                [$a, $p, $full] = self::lockWithPlacement($user, $id);
                if (!self::isSupervisor($user, $full)) {
                    throw HttpException::forbidden('Hanya pembimbing yang ditetapkan yang dapat menilai laporan ini.');
                }
                if ((int) $a['version'] !== (int) ($in['expected_version'] ?? -1) || (int) $a['submitted_revision_id'] !== (int) ($in['submitted_revision_id'] ?? 0)) {
                    throw HttpException::conflict('STALE_VERSION', 'Laporan sudah berubah (ada kiriman lebih baru). Muat ulang halaman.');
                }
                if ($a['status'] !== 'submitted') {
                    throw HttpException::conflict('INVALID_TRANSITION', 'Laporan ini tidak sedang menunggu review.');
                }
                if (!in_array($p['status'], ['active', 'pending_completion'], true)) {
                    throw HttpException::conflict('INVALID_TRANSITION', 'Penempatan tidak aktif.');
                }
                $now = Clock::nowDb();
                $rev = (int) $a['submitted_revision_id'];
                Db::exec('UPDATE report_revisions SET review_decision = ?, reviewed_by = ?, reviewed_at = ?, public_review_note = ? WHERE id = ?',
                    [$decision, $user['id'], $now, $reason !== '' ? $reason : null, $rev]);
                if ($decision === 'approved') {
                    Db::exec("UPDATE report_assignments SET status = 'approved', approved_revision_id = ?, approved_by = ?, approved_at = ?, version = version + 1, updated_at = ? WHERE id = ?", [$rev, $user['id'], $now, $now, $id]);
                } else {
                    Db::exec("UPDATE report_assignments SET status = 'revision_requested', version = version + 1, updated_at = ? WHERE id = ?", [$now, $id]);
                }
                if ($reason !== '') {
                    Db::insert('INSERT INTO report_comments (report_assignment_id, report_revision_id, author_user_id, body, created_at) VALUES (?, ?, ?, ?, ?)', [$id, $rev, $user['id'], $reason, $now]);
                }
                $label = $a['kind'] === 'final' ? 'Laporan akhir' : 'Laporan minggu ke-' . $a['week_index'];
                AuditService::record((int) $user['id'], 'report.reviewed', 'report', $id, ['status' => 'submitted'], ['status' => $decision, 'revision_id' => $rev], $reason !== '' ? $reason : null);
                NotificationService::send([(int) $p['participant_id']], "report:{$id}:review:{$rev}", $decision === 'approved' ? 'report_approved' : 'report_revision',
                    $decision === 'approved' ? "{$label} disetujui" : "{$label} perlu revisi",
                    $decision === 'approved' ? "Pembimbing menyetujui " . strtolower($label) . '.' : "Pembimbing meminta revisi: {$reason}", 'report', $id);
                return ['report', $id];
            });
        });
    }

    /** POST /reports/{id}/reopen — pembimbing membuka kembali laporan yang disetujui (BR-41). */
    public static function reopen(array $user, int $id, array $in): void
    {
        $reason = trim((string) ($in['reason'] ?? ''));
        (new Validator(['reason' => $reason]))->required('reason', 'Alasan wajib diisi.')->length('reason', 10, 2000, 'Alasan 10–2.000 karakter.')->validate();
        Db::transaction(static function () use ($user, $id, $in, $reason): void {
            [$a, $p, $full] = self::lockWithPlacement($user, $id);
            if (!self::isSupervisor($user, $full)) {
                throw HttpException::forbidden('Hanya pembimbing yang ditetapkan yang dapat membuka kembali laporan ini.');
            }
            if ((int) $a['version'] !== (int) ($in['expected_version'] ?? -1)) {
                throw HttpException::stale();
            }
            if ($a['status'] !== 'approved' || !in_array($p['status'], ['active', 'pending_completion'], true)) {
                throw HttpException::conflict('INVALID_TRANSITION', 'Hanya laporan disetujui pada magang yang masih berjalan yang dapat dibuka kembali.');
            }
            Db::exec("UPDATE report_assignments SET status = 'revision_requested', version = version + 1, updated_at = ? WHERE id = ?", [Clock::nowDb(), $id]);
            Db::insert('INSERT INTO report_comments (report_assignment_id, author_user_id, body, created_at) VALUES (?, ?, ?, ?)', [$id, $user['id'], 'Dibuka kembali: ' . $reason, Clock::nowDb()]);
            AuditService::record((int) $user['id'], 'report.reopened', 'report', $id, ['status' => 'approved'], ['status' => 'revision_requested'], $reason);
            NotificationService::send([(int) $p['participant_id']], "report:{$id}:reopen:" . Clock::nowUtc()->format('YmdHis'), 'report_revision', 'Laporan dibuka kembali',
                'Pembimbing membuka kembali laporan untuk diperbaiki: ' . $reason, 'report', $id);
        });
    }

    /** POST /reports/{id}/comments */
    public static function comment(array $user, int $id, array $in): void
    {
        $body = trim((string) ($in['body'] ?? ''));
        (new Validator(['body' => $body]))->required('body', 'Komentar tidak boleh kosong.')->length('body', 1, 2000, 'Komentar maksimal 2.000 karakter.')->validate();
        Db::transaction(static function () use ($user, $id, $in, $body): void {
            OperationService::once((int) $user['id'], 'report.comment', (string) ($in['operation_key'] ?? ''), ['report_id' => $id, 'body' => $body], static function () use ($user, $id, $body): array {
                [$a, $p] = self::lockWithPlacement($user, $id);
                $cid = Db::insert('INSERT INTO report_comments (report_assignment_id, report_revision_id, author_user_id, body, created_at) VALUES (?, ?, ?, ?, ?)',
                    [$id, $a['submitted_revision_id'], $user['id'], $body, Clock::nowDb()]);
                $to = (int) $user['id'] === (int) $p['participant_id'] ? [(int) $p['supervisor_user_id']] : [(int) $p['participant_id']];
                NotificationService::send($to, "report:{$id}:comment:{$cid}", 'message', 'Komentar baru pada laporan', $user['name'] . ': ' . mb_strimwidth($body, 0, 140, '…'), 'report', $id);
                return ['comment', $cid];
            });
        });
    }
}
