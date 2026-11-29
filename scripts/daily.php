<?php
declare(strict_types=1);

/*
 * Job harian idempoten (BR-37, BR-20). Aman dijalankan berulang kali.
 *   php scripts/daily.php
 * - Penempatan aktif yang melewati akhir periode → menunggu penyelesaian (tidak pernah auto-start/auto-reject)
 * - Rekonsiliasi angka kuota dengan ledger
 * - Bersihkan data teknis kedaluwarsa (percobaan login, kunci operasi, token reset)
 */

require __DIR__ . '/../app/bootstrap.php';

use App\Services\PlacementService;
use App\Services\QuotaService;
use App\Support\Clock;
use App\Support\Db;
use App\Support\Log;

if (PHP_SAPI !== 'cli') {
    exit("Hanya dari command line.\n");
}

$now = Clock::nowUtc();
$synced = PlacementService::sync();
$fixed = QuotaService::reconcile();
$cleaned = [
    'login_attempts' => Db::exec('DELETE FROM login_attempts WHERE attempted_at < ?', [$now->modify('-7 days')->format('Y-m-d H:i:s.u')]),
    'operation_keys' => Db::exec('DELETE FROM operation_keys WHERE created_at < ?', [$now->modify('-30 days')->format('Y-m-d H:i:s.u')]),
    'reset_tokens'   => Db::exec('DELETE FROM password_reset_tokens WHERE (used_at IS NOT NULL OR expires_at < ?) AND created_at < ?', [$now->format('Y-m-d H:i:s.u'), $now->modify('-30 days')->format('Y-m-d H:i:s.u')]),
];

$summary = sprintf('daily: %d penempatan ke menunggu penyelesaian; rekonsiliasi %s; dibersihkan %s',
    $synced, $fixed === [] ? 'cocok' : implode(', ', $fixed), json_encode($cleaned));
Log::info($summary);
echo $summary . "\n";
foreach ($fixed as $f) {
    fwrite(STDERR, "PERINGATAN kuota diperbaiki: {$f}\n");
}
