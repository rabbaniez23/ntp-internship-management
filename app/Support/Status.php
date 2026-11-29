<?php
declare(strict_types=1);

namespace App\Support;

/**
 * Label Indonesia + kelompok warna untuk status machine-readable
 * (docs/02_BUSINESS_RULES §1). Sama dengan STATUS di public/assets/js/app.js.
 */
final class Status
{
    public const APPLICATION = [
        'draft', 'submitted', 'under_review', 'revision_requested', 'document_approved',
        'meeting_scheduled', 'awaiting_final_decision', 'final_approved', 'accepted', 'rejected', 'withdrawn',
    ];

    /** Status lamaran yang dianggap selesai/berhenti. */
    public const APPLICATION_TERMINAL = ['rejected', 'withdrawn'];

    private const MAP = [
        'draft'                   => ['Draf', 'draft'],
        'submitted'               => ['Dikirim', 'info'],
        'under_review'            => ['Sedang ditinjau', 'info'],
        'revision_requested'      => ['Perlu revisi', 'warning'],
        'document_approved'       => ['Berkas disetujui', 'success'],
        'meeting_scheduled'       => ['Pertemuan dijadwalkan', 'info'],
        'awaiting_final_decision' => ['Menunggu keputusan', 'info'],
        'final_approved'          => ['Lolos seleksi · menunggu penempatan', 'warning'],
        'accepted'                => ['Diterima', 'success'],
        'rejected'                => ['Ditolak', 'danger'],
        'withdrawn'               => ['Dibatalkan', 'danger'],
        'pending'                 => ['Menunggu', 'warning'],
        'approved'                => ['Disetujui', 'success'],
        'confirmed'               => ['Dikonfirmasi', 'success'],
        'reschedule_requested'    => ['Minta jadwal lain', 'warning'],
        'scheduled'               => ['Terjadwal', 'info'],
        'completed'               => ['Selesai', 'success'],
        'cancelled'               => ['Dibatalkan', 'danger'],
        'no_show'                 => ['Tidak hadir', 'danger'],
        'pending_confirmation'    => ['Menunggu konfirmasi', 'warning'],
        'active'                  => ['Aktif', 'success'],
        'pending_completion'      => ['Menunggu penyelesaian', 'info'],
        'terminated'              => ['Dihentikan', 'danger'],
        'not_due'                 => ['Belum dibuka', 'draft'],
        'late'                    => ['Terlambat', 'danger'],
    ];

    public static function label(string $status): string
    {
        return self::MAP[$status][0] ?? $status;
    }

    public static function tone(string $status): string
    {
        return self::MAP[$status][1] ?? 'draft';
    }
}
