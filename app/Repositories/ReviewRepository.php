<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Support\Clock;
use App\Support\Db;

final class ReviewRepository
{
    public static function createPending(int $applicationId, string $phase, int $phaseVersion): void
    {
        foreach (['hr', 'department'] as $role) {
            Db::insert(
                'INSERT INTO application_reviews (application_id, phase, phase_version, reviewer_role, decision) VALUES (?, ?, ?, ?, \'pending\')',
                [$applicationId, $phase, $phaseVersion, $role]
            );
        }
    }

    public static function lockFor(int $applicationId, string $phase, int $phaseVersion, string $role): ?array
    {
        return Db::one(
            'SELECT * FROM application_reviews WHERE application_id = ? AND phase = ? AND phase_version = ? AND reviewer_role = ? FOR UPDATE',
            [$applicationId, $phase, $phaseVersion, $role]
        );
    }

    public static function decide(int $reviewId, string $decision, int $actorId, ?string $publicReason, ?string $internalNote): void
    {
        Db::exec(
            'UPDATE application_reviews SET decision = ?, actor_user_id = ?, public_reason = ?, internal_note = ?, decided_at = ?, version = version + 1
             WHERE id = ? AND decision = \'pending\'',
            [$decision, $actorId, $publicReason, $internalNote, Clock::nowDb(), $reviewId]
        );
    }

    /** Keputusan per role untuk satu versi: ['hr' => 'approved', 'department' => 'pending']. */
    public static function decisions(int $applicationId, string $phase, int $phaseVersion): array
    {
        $out = [];
        foreach (Db::all(
            'SELECT reviewer_role, decision FROM application_reviews WHERE application_id = ? AND phase = ? AND phase_version = ?',
            [$applicationId, $phase, $phaseVersion]
        ) as $r) {
            $out[$r['reviewer_role']] = $r['decision'];
        }
        return $out;
    }

    /** Semua review lamaran beserta nama aktor, terbaru dulu. */
    public static function history(int $applicationId): array
    {
        return Db::all(
            'SELECT r.*, u.name AS actor_name FROM application_reviews r LEFT JOIN users u ON u.id = r.actor_user_id
             WHERE r.application_id = ? ORDER BY r.phase_version DESC, r.decided_at IS NULL, r.decided_at DESC, r.reviewer_role',
            [$applicationId]
        );
    }

    /** Review untuk versi tertentu, diindeks per role. */
    public static function forVersion(int $applicationId, string $phase, int $phaseVersion): array
    {
        $out = [];
        foreach (Db::all(
            'SELECT r.*, u.name AS actor_name FROM application_reviews r LEFT JOIN users u ON u.id = r.actor_user_id
             WHERE r.application_id = ? AND r.phase = ? AND r.phase_version = ?',
            [$applicationId, $phase, $phaseVersion]
        ) as $r) {
            $out[$r['reviewer_role']] = $r;
        }
        return $out;
    }
}
