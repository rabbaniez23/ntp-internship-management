<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Support\HttpException;
use App\Support\Request;
use App\Support\Response;

/**
 * Halaman fase berikutnya (pertemuan, penempatan, kuota, laporan, dst.) yang masih
 * menampilkan data contoh. Peta route → view eksplisit (tidak ada view dari input).
 */
final class PageController extends Controller
{
    private const PAGES = [
        '/hr/calendar'                => ['static/hr/kalender', 'Kalender', 'kalender'],
        '/hr/export'                  => ['static/hr/ekspor', 'Ekspor CSV', 'ekspor'],
        '/hr/settings'                => ['static/hr/pengaturan', 'Pengaturan', 'pengaturan'],
        '/department/calendar'        => ['static/departemen/kalender', 'Kalender departemen', 'kalender'],
    ];

    public static function paths(): array
    {
        return array_keys(self::PAGES);
    }

    public function show(Request $r): Response
    {
        $page = self::PAGES[$r->path] ?? null;
        if ($page === null) {
            throw HttpException::notFound();
        }
        [$view, $title, $nav] = $page;
        return $this->view($view, ['title' => $title, 'nav' => $nav]);
    }
}
