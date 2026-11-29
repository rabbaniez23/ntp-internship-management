<?php
declare(strict_types=1);

namespace App\Policies;

/**
 * Hak akses lamaran (docs/03_ROLE_ACCESS):
 * peserta hanya miliknya; HR semua kecuali draf; departemen hanya departemennya & bukan draf.
 * Di luar scope dijawab 404 (tidak membocorkan keberadaan data).
 */
final class ApplicationPolicy
{
    public static function canView(array $user, array $app): bool
    {
        return match ($user['role']) {
            'participant' => (int) $app['participant_id'] === (int) $user['id'],
            'hr'          => $app['status'] !== 'draft',
            'department'  => $app['status'] !== 'draft' && (int) $app['department_id'] === (int) $user['department_id'],
            default       => false,
        };
    }

    /** Peserta pemilik boleh mengubah saat draf atau perlu revisi. */
    public static function canEdit(array $user, array $app): bool
    {
        return $user['role'] === 'participant'
            && (int) $app['participant_id'] === (int) $user['id']
            && in_array($app['status'], ['draft', 'revision_requested'], true);
    }

    /** HR atau departemen pemilik lamaran boleh memberi keputusan berkas. */
    public static function canReview(array $user, array $app): bool
    {
        return $user['role'] === 'hr'
            || ($user['role'] === 'department' && (int) $app['department_id'] === (int) $user['department_id']);
    }

    /** Role reviewer diturunkan dari akun login, tidak pernah dari input form. */
    public static function reviewerRole(array $user): string
    {
        return $user['role'] === 'hr' ? 'hr' : 'department';
    }
}
