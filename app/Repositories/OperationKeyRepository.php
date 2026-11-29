<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Support\Db;

final class OperationKeyRepository
{
    /**
     * Baca kunci operasi tanpa locking read: FOR UPDATE pada baris yang belum ada memasang gap lock
     * yang membuat dua transaksi paralel saling deadlock. Duplikasi paralel tetap dicegah unique key
     * saat store() (transaksi kedua di-rollback).
     */
    public static function lock(int $actorId, string $action, string $key): ?array
    {
        return Db::one(
            'SELECT * FROM operation_keys WHERE actor_user_id = ? AND action = ? AND operation_key = ?',
            [$actorId, $action, $key]
        );
    }

    public static function store(int $actorId, string $action, string $key, string $requestHash, ?string $resultType, ?int $resultId): void
    {
        Db::insert(
            'INSERT INTO operation_keys (actor_user_id, action, operation_key, request_hash, result_type, result_id) VALUES (?, ?, ?, ?, ?, ?)',
            [$actorId, $action, $key, $requestHash, $resultType, $resultId]
        );
    }
}
