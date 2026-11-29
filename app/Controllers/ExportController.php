<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\ApplicationRepository;
use App\Repositories\DepartmentRepository;
use App\Repositories\PlacementRepository;
use App\Repositories\ReportRepository;
use App\Services\AuditService;
use App\Services\ReportService;
use App\Support\Clock;
use App\Support\Db;
use App\Support\Request;
use App\Support\Response;

/**
 * H-10 Ekspor CSV (docs/08 §10). Policy & filter sama dengan tabel di layar; scope departemen
 * dipaksakan server. Tidak mengekspor token, password, storage_key, atau catatan internal.
 * Nilai diawali = + - @ atau karakter kontrol dinetralkan (formula injection).
 */
final class ExportController extends Controller
{
    public function page(Request $r): Response
    {
        $recent = Db::all("SELECT a.*, u.name AS actor_name FROM audit_logs a LEFT JOIN users u ON u.id = a.actor_user_id WHERE a.event_type = 'export.csv' ORDER BY a.created_at DESC LIMIT 8");
        return $this->view('exports/index', [
            'title' => 'Ekspor CSV', 'nav' => 'ekspor', 'departments' => DepartmentRepository::all(), 'recent' => $recent,
            'years' => array_map('intval', array_column(Db::all('SELECT year FROM annual_quotas ORDER BY year DESC'), 'year')),
        ]);
    }

    private function scope(): ?int
    {
        $u = $this->user();
        return $u['role'] === 'department' ? (int) $u['department_id'] : null;
    }

    public function applications(Request $r): Response
    {
        $f = ['q' => (string) $r->query('q', ''), 'status' => (string) $r->query('status', ''), 'department_id' => (string) $r->query('department_id', ''), 'phase' => (string) $r->query('phase', ''), 'sort' => 'date', 'dir' => 'desc'];
        $res = ApplicationRepository::search($f, $this->scope(), 1, 10000);
        $rows = array_map(static fn ($a) => [
            $a['public_number'], $a['participant_name'], $a['department_name'], status_label($a['status']),
            $a['submitted_at'] ? Clock::toLocal($a['submitted_at'])->format('Y-m-d H:i') : '',
            $a['proposed_start_date'], $a['proposed_end_date'], (int) $a['current_submission_version'],
        ], $res['rows']);
        return $this->csv('lamaran', ['Nomor lamaran', 'Nama peserta', 'Departemen', 'Status', 'Dikirim (WIB)', 'Usulan mulai', 'Usulan selesai', 'Versi berkas'], $rows, $f);
    }

    public function placements(Request $r): Response
    {
        $f = ['q' => (string) $r->query('q', ''), 'status' => (string) $r->query('status', ''), 'department_id' => (string) $r->query('department_id', ''), 'quota_year' => (string) $r->query('quota_year', '')];
        $list = PlacementRepository::search($f, $this->scope());
        $sum = ReportRepository::summaryByPlacement(array_map(static fn ($p) => (int) $p['id'], $list));
        $rows = array_map(static fn ($p) => [
            $p['public_number'], $p['participant_name'], $p['department_name'], $p['supervisor_name'], (int) $p['quota_year'],
            $p['start_date'], $p['end_date'], (string) ($p['effective_end_date'] ?? ''), status_label($p['status']),
            $p['actual_started_at'] ? Clock::toLocal($p['actual_started_at'])->format('Y-m-d') : '',
            ($sum[(int) $p['id']]['ok'] ?? 0) . '/' . ($sum[(int) $p['id']]['n'] ?? 0),
        ], $list);
        return $this->csv('penempatan', ['Nomor lamaran', 'Nama peserta', 'Departemen', 'Pembimbing', 'Tahun kuota', 'Mulai', 'Selesai', 'Berhenti efektif', 'Status', 'Mulai aktual', 'Laporan mingguan disetujui'], $rows, $f);
    }

    public function reports(Request $r): Response
    {
        $f = ['q' => (string) $r->query('q', ''), 'status' => (string) $r->query('status', ''), 'department_id' => (string) $r->query('department_id', ''), 'kind' => (string) $r->query('kind', ''), 'placement_id' => (string) $r->query('placement_id', '')];
        $list = ReportRepository::search($f, $this->scope(), 10000);
        $rows = array_map(static function ($a) {
            $d = ReportService::display($a);
            return [
                $a['participant_name'], $a['department_name'], $a['supervisor_name'], $a['kind'] === 'final' ? 'Akhir' : 'Mingguan',
                $a['kind'] === 'final' ? '' : (int) $a['week_index'], $a['period_start'], $a['period_end'],
                $a['due_at'] ? Clock::toLocal($a['due_at'])->format('Y-m-d H:i') : '',
                $a['first_submitted_at'] ? Clock::toLocal($a['first_submitted_at'])->format('Y-m-d H:i') : '',
                status_label($d['status']), $d['late'] ? 'Ya' : 'Tidak', $d['overdue'] ? 'Ya' : 'Tidak',
                $a['approved_at'] ? Clock::toLocal($a['approved_at'])->format('Y-m-d H:i') : '',
            ];
        }, $list);
        return $this->csv('laporan', ['Nama peserta', 'Departemen', 'Pembimbing', 'Jenis', 'Minggu', 'Periode mulai', 'Periode selesai', 'Tenggat (WIB)', 'Kiriman pertama (WIB)', 'Status', 'Terlambat', 'Lewat tenggat', 'Disetujui (WIB)'], $rows, $f);
    }

    public function quotas(Request $r): Response
    {
        $year = $r->int('quota_year', (int) substr(Clock::todayLocal(), 0, 4));
        $rows = [];
        foreach (\App\Repositories\QuotaRepository::departments($year) as $d) {
            if ($this->scope() !== null && (int) $d['department_id'] !== $this->scope()) {
                continue;
            }
            $rows[] = [$year, $d['name'], (int) $d['capacity'], (int) $d['used_count'], (int) $d['remaining']];
        }
        return $this->csv('kuota', ['Tahun kuota', 'Departemen', 'Alokasi', 'Terpakai', 'Sisa'], $rows, ['quota_year' => $year]);
    }

    /** Netralkan formula spreadsheet & karakter kontrol. */
    public static function cell(mixed $v): string
    {
        $s = (string) $v;
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s) ?? '';
        if ($s !== '' && preg_match('/^[=+\-@\t\r]/', $s) && !preg_match('/^-?\d+(\.\d+)?$/', $s)) {
            $s = "'" . $s;
        }
        return $s;
    }

    private function csv(string $kind, array $header, array $rows, array $filters): Response
    {
        $user = $this->user();
        $fh = fopen('php://temp', 'w+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, $header, ';', '"', '');
        foreach ($rows as $row) {
            fputcsv($fh, array_map([self::class, 'cell'], $row), ';', '"', '');
        }
        rewind($fh);
        $body = (string) stream_get_contents($fh);
        fclose($fh);
        $filters = array_filter($filters, static fn ($v) => $v !== '' && $v !== null);
        AuditService::record((int) $user['id'], 'export.csv', 'export', 0, null, ['kind' => $kind, 'filters' => $filters, 'rows' => count($rows)]);
        $name = $kind . '_' . Clock::todayLocal() . (isset($filters['department_id']) || $user['role'] === 'department' ? '_dept' : '') . '.csv';
        return Response::html($body)
            ->withHeader('Content-Type', 'text/csv; charset=utf-8')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $name . '"')
            ->withHeader('Cache-Control', 'private, no-store');
    }
}
