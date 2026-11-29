<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Support\Clock;
use App\Support\Db;

final class FileRepository
{
    public static function create(array $f): int
    {
        return Db::insert(
            'INSERT INTO files (storage_key, original_name, detected_mime, size_bytes, sha256, uploaded_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$f['storage_key'], $f['original_name'], $f['detected_mime'], $f['size_bytes'], $f['sha256'], $f['uploaded_by'], Clock::nowDb()]
        );
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM files WHERE id = ? AND deleted_at IS NULL', [$id]);
    }
}
