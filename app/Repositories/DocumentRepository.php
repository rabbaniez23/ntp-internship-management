<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Support\Clock;
use App\Support\Db;

/** Persyaratan berkas, snapshot persyaratan per lamaran, dan dokumen per versi. */
final class DocumentRepository
{
    public static function activeRequirements(): array
    {
        return Db::all('SELECT * FROM document_requirements WHERE is_active = 1 ORDER BY sort_order, id');
    }

    public static function snapshots(int $applicationId): array
    {
        return Db::all('SELECT * FROM application_requirement_snapshots WHERE application_id = ? ORDER BY id', [$applicationId]);
    }

    /** Persyaratan yang berlaku untuk lamaran: snapshot bila sudah pernah dikirim, kalau belum daftar aktif. */
    public static function requirementsFor(array $application): array
    {
        $snap = self::snapshots((int) $application['id']);
        if ($snap !== []) {
            return array_map(static fn ($r) => ['id' => (int) $r['requirement_id']] + $r, $snap);
        }
        return self::activeRequirements();
    }

    public static function snapshotRequirements(int $applicationId): void
    {
        foreach (self::activeRequirements() as $r) {
            Db::insert(
                'INSERT INTO application_requirement_snapshots (application_id, requirement_id, code, label, description, is_required, allowed_mime, max_size_bytes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$applicationId, $r['id'], $r['code'], $r['label'], $r['description'], $r['is_required'], $r['allowed_mime'], $r['max_size_bytes']]
            );
        }
    }

    /** Dokumen satu versi, diindeks per requirement_id, beserta metadata file. */
    public static function forVersion(int $applicationId, int $version): array
    {
        $out = [];
        foreach (Db::all(
            'SELECT ad.id, ad.requirement_id, ad.submission_version, ad.file_id, ad.created_at, ad.updated_at,
                    f.original_name, f.size_bytes, f.detected_mime
             FROM application_documents ad JOIN files f ON f.id = ad.file_id
             WHERE ad.application_id = ? AND ad.submission_version = ?',
            [$applicationId, $version]
        ) as $row) {
            $out[(int) $row['requirement_id']] = $row;
        }
        return $out;
    }

    /** Semua versi dokumen (riwayat), terbaru dulu. */
    public static function history(int $applicationId): array
    {
        return Db::all(
            'SELECT ad.requirement_id, ad.submission_version, ad.file_id, ad.created_at, f.original_name, f.size_bytes
             FROM application_documents ad JOIN files f ON f.id = ad.file_id
             WHERE ad.application_id = ? ORDER BY ad.submission_version DESC, ad.requirement_id',
            [$applicationId]
        );
    }

    /** Simpan/ganti file draf untuk satu persyaratan pada versi draf. */
    public static function putDraft(int $applicationId, int $requirementId, int $version, int $fileId, int $userId): void
    {
        Db::exec(
            'INSERT INTO application_documents (application_id, requirement_id, submission_version, file_id, uploaded_by, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE file_id = VALUES(file_id), uploaded_by = VALUES(uploaded_by), updated_at = VALUES(updated_at)',
            [$applicationId, $requirementId, $version, $fileId, $userId, Clock::nowDb(), Clock::nowDb()]
        );
    }

    /** Draf pertama (versi 0) menjadi versi 1 saat dikirim. */
    public static function promoteFirstDraft(int $applicationId): void
    {
        Db::exec('UPDATE application_documents SET submission_version = 1 WHERE application_id = ? AND submission_version = 0', [$applicationId]);
    }

    /** Dokumen yang tidak diganti saat revisi dicopy sebagai referensi ke versi baru (bytes tidak digandakan). */
    public static function carryForward(int $applicationId, int $fromVersion, int $toVersion): void
    {
        $existing = self::forVersion($applicationId, $toVersion);
        foreach (Db::all(
            'SELECT requirement_id, file_id, uploaded_by, created_at FROM application_documents WHERE application_id = ? AND submission_version = ?',
            [$applicationId, $fromVersion]
        ) as $doc) {
            if (isset($existing[(int) $doc['requirement_id']])) {
                continue; // sudah diganti peserta di versi baru
            }
            Db::insert(
                'INSERT INTO application_documents (application_id, requirement_id, submission_version, file_id, uploaded_by, created_at) VALUES (?, ?, ?, ?, ?, ?)',
                [$applicationId, $doc['requirement_id'], $toVersion, $doc['file_id'], $doc['uploaded_by'], $doc['created_at']]
            );
        }
    }

    /** Aplikasi pemilik file (untuk policy download). */
    public static function applicationsForFile(int $fileId): array
    {
        return array_map('intval', array_column(Db::all('SELECT DISTINCT application_id FROM application_documents WHERE file_id = ?', [$fileId]), 'application_id'));
    }

    /** Versi tempat file ini dipakai. */
    public static function versionsForFile(int $fileId): array
    {
        return Db::all('SELECT application_id, submission_version FROM application_documents WHERE file_id = ?', [$fileId]);
    }
}
