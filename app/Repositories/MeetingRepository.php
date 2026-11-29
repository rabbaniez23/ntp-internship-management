<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Support\Db;

/** Pertemuan seleksi dan peserta rapat per versi jadwal (docs/06 §meetings). */
final class MeetingRepository
{
    private const DETAIL = 'm.*, a.public_number, a.participant_id, a.department_id, a.status AS application_status, a.version AS application_version,
                            u.name AS participant_name, d.name AS department_name';
    private const JOIN = 'FROM meetings m JOIN applications a ON a.id = m.application_id
                          JOIN users u ON u.id = a.participant_id JOIN departments d ON d.id = a.department_id';

    public static function find(int $id): ?array
    {
        return Db::one('SELECT ' . self::DETAIL . ' ' . self::JOIN . ' WHERE m.id = ?', [$id]);
    }

    public static function lock(int $id): ?array
    {
        return Db::one('SELECT * FROM meetings WHERE id = ? FOR UPDATE', [$id]);
    }

    /** Peserta rapat versi tertentu beserta nama dan role. */
    public static function participants(int $meetingId, int $version): array
    {
        return Db::all(
            "SELECT mp.*, u.name, u.role, u.department_id FROM meeting_participants mp JOIN users u ON u.id = mp.user_id
             WHERE mp.meeting_id = ? AND mp.meeting_version = ?
             ORDER BY FIELD(u.role, 'hr', 'department', 'participant'), u.name",
            [$meetingId, $version]
        );
    }

    public static function addParticipants(int $meetingId, int $version, array $userIds): void
    {
        foreach (array_unique(array_map('intval', $userIds)) as $uid) {
            Db::insert('INSERT INTO meeting_participants (meeting_id, meeting_version, user_id) VALUES (?, ?, ?)', [$meetingId, $version, $uid]);
        }
    }

    /** Respons akun pada versi jadwal aktif (null bila bukan peserta rapat). */
    public static function participantRow(int $meetingId, int $version, int $userId): ?array
    {
        return Db::one('SELECT * FROM meeting_participants WHERE meeting_id = ? AND meeting_version = ? AND user_id = ?', [$meetingId, $version, $userId]);
    }

    /** Rapat terjadwal yang beririsan waktu dengan salah satu akun (cek bentrok, BR-10). */
    public static function conflicts(array $userIds, string $startsAt, string $endsAt, int $excludeMeetingId = 0): array
    {
        if ($userIds === []) {
            return [];
        }
        return Db::all(
            "SELECT DISTINCT m.id, m.starts_at, m.ends_at, u.name AS user_name, a.public_number
             FROM meetings m
             JOIN meeting_participants mp ON mp.meeting_id = m.id AND mp.meeting_version = m.version
             JOIN users u ON u.id = mp.user_id JOIN applications a ON a.id = m.application_id
             WHERE m.status = 'scheduled' AND m.id <> ? AND mp.user_id IN (" . Db::in($userIds) . ')
               AND ? < m.ends_at AND ? > m.starts_at',
            array_merge([$excludeMeetingId], array_values($userIds), [$startsAt, $endsAt])
        );
    }

    public static function forApplication(int $applicationId): array
    {
        return Db::all('SELECT * FROM meetings WHERE application_id = ? ORDER BY starts_at DESC, id DESC', [$applicationId]);
    }

    public static function scheduledForApplication(int $applicationId): ?array
    {
        return Db::one("SELECT * FROM meetings WHERE application_id = ? AND status = 'scheduled'", [$applicationId]);
    }

    /**
     * Daftar rapat sesuai scope:
     *  - participant: rapat lamaran miliknya
     *  - department: rapat lamaran departemennya
     *  - hr: semua
     * $when: 'upcoming' (scheduled) | 'history' (selain scheduled) | 'all'
     */
    public static function listFor(array $user, string $when = 'all', ?int $limit = null): array
    {
        $where = [];
        $params = [];
        if ($user['role'] === 'participant') {
            $where[] = 'a.participant_id = ?';
            $params[] = (int) $user['id'];
        } elseif ($user['role'] === 'department') {
            $where[] = 'a.department_id = ?';
            $params[] = (int) $user['department_id'];
        }
        if ($when === 'upcoming') {
            $where[] = "m.status = 'scheduled'";
        } elseif ($when === 'history') {
            $where[] = "m.status <> 'scheduled'";
        }
        $order = $when === 'upcoming' ? 'm.starts_at ASC' : 'm.starts_at DESC';
        $sql = 'SELECT ' . self::DETAIL . ' ' . self::JOIN . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY {$order}";
        if ($limit !== null) {
            $sql .= ' LIMIT ' . (int) $limit;
        }
        return Db::all($sql, $params);
    }

    /** Ringkasan respons per rapat: ['pending' => n, 'confirmed' => n, 'reschedule_requested' => n]. */
    public static function responseCounts(int $meetingId, int $version): array
    {
        $out = ['pending' => 0, 'confirmed' => 0, 'reschedule_requested' => 0];
        foreach (Db::all('SELECT response, COUNT(*) AS n FROM meeting_participants WHERE meeting_id = ? AND meeting_version = ? GROUP BY response', [$meetingId, $version]) as $r) {
            $out[$r['response']] = (int) $r['n'];
        }
        return $out;
    }

    /** Lamaran berkas disetujui yang belum punya jadwal aktif (siap dijadwalkan HR). */
    public static function readyToSchedule(): array
    {
        return Db::all(
            "SELECT a.id, a.public_number, a.updated_at, u.name AS participant_name, d.name AS department_name
             FROM applications a JOIN users u ON u.id = a.participant_id JOIN departments d ON d.id = a.department_id
             WHERE a.status = 'document_approved' ORDER BY a.updated_at"
        );
    }
}
