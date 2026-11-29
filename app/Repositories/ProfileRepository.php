<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Support\Db;

final class ProfileRepository
{
    public const FIELDS = ['phone', 'institution', 'study_program', 'education_level'];

    public static function find(int $userId): array
    {
        return Db::one('SELECT user_id, phone, institution, study_program, education_level, version FROM participant_profiles WHERE user_id = ?', [$userId])
            ?? ['user_id' => $userId, 'phone' => null, 'institution' => null, 'study_program' => null, 'education_level' => null, 'version' => 0];
    }

    public static function upsert(int $userId, array $data): void
    {
        Db::exec(
            'INSERT INTO participant_profiles (user_id, phone, institution, study_program, education_level)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE phone = VALUES(phone), institution = VALUES(institution),
               study_program = VALUES(study_program), education_level = VALUES(education_level), version = version + 1',
            [$userId, $data['phone'] ?: null, $data['institution'] ?: null, $data['study_program'] ?: null, $data['education_level'] ?: null]
        );
    }

    /** Profil wajib lengkap saat mengirim lamaran (docs/06 §2). */
    public static function missingFields(array $profile): array
    {
        $labels = ['phone' => 'No. HP', 'institution' => 'Kampus', 'study_program' => 'Program studi', 'education_level' => 'Jenjang pendidikan'];
        $missing = [];
        foreach ($labels as $field => $label) {
            if (trim((string) ($profile[$field] ?? '')) === '') {
                $missing[$field] = $label;
            }
        }
        return $missing;
    }
}
