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
        '/participant/meetings'       => ['static/peserta/pertemuan', 'Jadwal pertemuan', 'pertemuan'],
        '/participant/placement'      => ['static/peserta/magang', 'Magang saya', 'magang'],
        '/participant/reports'        => ['static/peserta/laporan', 'Laporan mingguan', 'laporan'],
        '/participant/reports/weekly' => ['static/peserta/laporan-form', 'Laporan mingguan', 'laporan'],
        '/participant/final-report'   => ['static/peserta/laporan-akhir', 'Laporan akhir', 'laporan-akhir'],
        '/hr/meetings'                => ['static/hr/pertemuan', 'Pertemuan', 'pertemuan'],
        '/hr/placements'              => ['static/hr/penempatan', 'Penempatan', 'penempatan'],
        '/hr/calendar'                => ['static/hr/kalender', 'Kalender', 'kalender'],
        '/hr/quotas'                  => ['static/hr/kuota', 'Kuota tahunan', 'kuota'],
        '/hr/reports'                 => ['static/hr/monitoring', 'Monitoring laporan', 'monitoring'],
        '/hr/export'                  => ['static/hr/ekspor', 'Ekspor CSV', 'ekspor'],
        '/hr/settings'                => ['static/hr/pengaturan', 'Pengaturan', 'pengaturan'],
        '/department/meetings'        => ['static/departemen/pertemuan', 'Pertemuan saya', 'pertemuan'],
        '/department/participants'    => ['static/departemen/peserta', 'Peserta departemen', 'peserta'],
        '/department/calendar'        => ['static/departemen/kalender', 'Kalender departemen', 'kalender'],
        '/department/reports'         => ['static/departemen/laporan', 'Laporan bimbingan', 'laporan'],
        '/department/reports/review'  => ['static/departemen/laporan-review', 'Review laporan', 'laporan'],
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
