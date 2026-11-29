<?php
declare(strict_types=1);

/*
 * Proses terpisah untuk uji rebutan kuota (dua koneksi DB sungguhan).
 *   php tests/helpers/accept-worker.php <db_name> <hr_id> <application_id> <start> <end> <supervisor_id> <storage>
 * Mencetak "OK <placement_id>" atau "ERR <status> <code>".
 */

require __DIR__ . '/../../app/bootstrap.php';

use App\Repositories\ApplicationRepository;
use App\Repositories\UserRepository;
use App\Services\PlacementService;
use App\Support\Config;
use App\Support\Db;
use App\Support\HttpException;

[, $db, $hrId, $appId, $start, $end, $sup, $storage] = $argv;
Config::set('db.name', $db);
Config::set('paths.storage', $storage);
Db::reset();

// Tunggu sinyal mulai bersama agar kedua proses benar-benar bersaing.
$flag = $storage . '/go.flag';
for ($i = 0; $i < 400 && !is_file($flag); $i++) {
    usleep(10000);
}
try {
    $app = ApplicationRepository::find((int) $appId);
    $id = PlacementService::accept(UserRepository::find((int) $hrId), (int) $appId, [
        'start_date' => $start, 'end_date' => $end, 'supervisor_user_id' => $sup,
        'expected_version' => (string) $app['version'], 'operation_key' => bin2hex(random_bytes(16)),
    ]);
    echo "OK {$id}\n";
} catch (HttpException $e) {
    echo "ERR {$e->status} {$e->errorCode}\n";
} catch (Throwable $e) {
    echo 'ERR 500 ' . get_class($e) . ' ' . $e->getMessage() . "\n";
}
