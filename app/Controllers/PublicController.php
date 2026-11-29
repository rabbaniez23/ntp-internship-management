<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\DepartmentRepository;
use App\Repositories\QuotaRepository;
use App\Support\Db;
use App\Support\Request;
use App\Support\Response;
use Throwable;

final class PublicController extends Controller
{
    public function home(Request $r): Response
    {
        $year = QuotaRepository::registrationYear();
        $departments = $year !== null ? QuotaRepository::departments($year) : [];
        $byName = [];
        foreach ($departments as $d) {
            $byName[$d['name']] = (int) $d['capacity'];
        }
        return $this->view('public/home', [
            'quotaYear'        => $year,
            'quotaCapacity'    => $year !== null ? (int) (QuotaRepository::annual($year)['capacity'] ?? 0) : 0,
            'quotaDepartments' => $departments,
            'quotaByName'      => $byName,
            'departmentCount'  => count(DepartmentRepository::active()),
        ], 200, null);
    }

    public function passwordHelp(Request $r): Response
    {
        return $this->view('auth/password-help', [
            'title'   => 'Lupa password',
            'eyebrow' => 'Bantuan akun',
            'quote'   => '<b>Keamanan akunmu</b> adalah prioritas. Reset password dilakukan melalui verifikasi HR.',
        ], 200, 'auth');
    }

    /** Cek kesehatan untuk monitoring/deploy: tanpa data sensitif. */
    public function health(Request $r): Response
    {
        try {
            Db::value('SELECT 1');
            $db = 'ok';
        } catch (Throwable $e) {
            $db = 'error';
        }
        return Response::json(['ok' => $db === 'ok', 'db' => $db, 'php' => PHP_VERSION], $db === 'ok' ? 200 : 503);
    }
}
