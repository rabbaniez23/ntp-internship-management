<?php
declare(strict_types=1);

namespace App\Policies;

use App\Support\HttpException;

/** Akses pertemuan: HR semua; departemen hanya lamaran departemennya; peserta hanya rapat lamarannya. */
final class MeetingPolicy
{
    public static function canView(array $user, array $meeting): bool
    {
        return match ($user['role']) {
            'hr'          => true,
            'department'  => (int) $meeting['department_id'] === (int) $user['department_id'],
            'participant' => (int) $meeting['participant_id'] === (int) $user['id'],
            default       => false,
        };
    }

    public static function assertHr(array $user): void
    {
        if ($user['role'] !== 'hr') {
            throw HttpException::forbidden();
        }
    }
}
