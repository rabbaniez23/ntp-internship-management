<?php
declare(strict_types=1);

/* Fase 5 — laporan & penyelesaian (BR-30…BR-36, BR-41). Di-require oleh tests/run.php. */

use App\Controllers\FileController;
use App\Repositories\PlacementRepository;
use App\Repositories\ReportRepository;
use App\Repositories\UserRepository;
use App\Services\PlacementService;
use App\Services\ReportService;
use App\Support\Auth;
use App\Support\Clock;
use App\Support\Db;
use App\Support\Request;

$at = static fn (string $utc) => Clock::freeze(new DateTimeImmutable($utc, new DateTimeZone('UTC')));
$rv = static fn (int $id) => (string) ReportRepository::find($id)['version'];
$week = static fn (int $pid, int $i) => (int) Db::value("SELECT id FROM report_assignments WHERE placement_id = ? AND kind = 'weekly' AND week_index = ?", [$pid, $i]);
$finalOf = static fn (int $pid) => (int) Db::value("SELECT id FROM report_assignments WHERE placement_id = ? AND kind = 'final'", [$pid]);
$send = static function (array $u, int $rid) use ($pdfFile, $rv): void {
    ReportService::saveDraft($u, $rid, ['summary' => 'Ringkasan kegiatan minggu ini.', 'expected_version' => $rv($rid)], $pdfFile());
    ReportService::submit($u, $rid, ['expected_version' => $rv($rid), 'operation_key' => op()]);
};
$approve = static function (array $sup, int $rid) use ($rv): void {
    $a = ReportRepository::find($rid);
    ReportService::review($sup, $rid, ['decision' => 'approved', 'public_reason' => '', 'submitted_revision_id' => (string) $a['submitted_revision_id'], 'expected_version' => $rv($rid), 'operation_key' => op()]);
};

$test('laporan: belum bisa diisi sebelum HR mengonfirmasi mulai', function () use ($finalApproved, $deptIt, $deptUser, $hrUser, $acceptIn, $quota, $deptKeu, $week, $rv, $pdfFile) {
    $quota(2027, 12, [$deptIt => '8', $deptKeu => '3']);
    [$u, $id] = $finalApproved('r-early@test.local', $deptIt, $deptUser);
    $pid = PlacementService::accept($hrUser, $id, $acceptIn($id, ['supervisor_user_id' => (string) $deptUser['id']]));
    $w1 = $week($pid, 1);
    throws(409, fn () => ReportService::saveDraft($u, $w1, ['summary' => 'x', 'expected_version' => $rv($w1)], $pdfFile()), 'belum mulai');
    throws(404, fn () => ReportService::saveDraft($hrUser, $w1, ['summary' => 'x', 'expected_version' => $rv($w1)], null), 'HR tidak mengisi laporan');
});

$test('laporan: kirim butuh file, tepat waktu vs terlambat tercatat', function () use ($at, $week, $rv, $pdfFile) {
    [$u, , $pid] = $GLOBALS['placementPending'];
    $w1 = $week($pid, 1);
    $w2 = $week($pid, 2);
    $at('2027-01-09 03:00:00'); // sebelum tenggat minggu 1 (11 Jan 23.59 WIB)
    ReportService::saveDraft($u, $w1, ['summary' => 'Orientasi dan pengenalan sistem.', 'expected_version' => $rv($w1)], null);
    throws(422, fn () => ReportService::submit($u, $w1, ['expected_version' => $rv($w1), 'operation_key' => op()]), 'tanpa file');
    ReportService::saveDraft($u, $w1, ['summary' => 'Orientasi dan pengenalan sistem.', 'expected_version' => $rv($w1)], $pdfFile());
    ReportService::submit($u, $w1, ['expected_version' => $rv($w1), 'operation_key' => op()]);
    $a = ReportRepository::find($w1);
    same('submitted', $a['status'], 'terkirim');
    check(!ReportService::display($a)['late'], 'tepat waktu');
    throws(409, fn () => ReportService::saveDraft($u, $w1, ['summary' => 'ubah', 'expected_version' => $rv($w1)], null), 'tidak bisa diubah saat direview');
    $at('2027-01-20 03:00:00'); // lewat tenggat minggu 2 (18 Jan)
    check(ReportService::display(ReportRepository::find($w2))['overdue'], 'minggu 2 lewat tenggat');
    ReportService::saveDraft($u, $w2, ['summary' => '', 'expected_version' => $rv($w2)], $pdfFile());
    ReportService::submit($u, $w2, ['expected_version' => $rv($w2), 'operation_key' => op()]);
    check(ReportService::display(ReportRepository::find($w2))['late'], 'minggu 2 terlambat');
    same(1, (int) Db::value('SELECT is_first_submission_late FROM report_revisions WHERE report_assignment_id = ? AND revision_number = 1', [$w2]), 'fakta keterlambatan disimpan');
    Clock::freeze(null);
});

$test('review: hanya pembimbing yang ditetapkan; revisi tidak menimpa kiriman lama', function () use ($at, $week, $rv, $pdfFile, $keu, $deptKeu, $hash, $approve) {
    [$u, , $pid] = $GLOBALS['placementPending'];
    $w1 = $week($pid, 1);
    $other = UserRepository::find(UserRepository::create(['name' => 'Rekan KEU', 'email' => 'keu2@test.local', 'password_hash' => $hash, 'role' => 'department', 'department_id' => $deptKeu, 'can_manage_accounts' => 0]));
    $a = ReportRepository::find($w1);
    $in = ['decision' => 'revision_requested', 'public_reason' => 'Tambahkan dokumentasi kegiatan.', 'submitted_revision_id' => (string) $a['submitted_revision_id'], 'expected_version' => $rv($w1), 'operation_key' => op()];
    throws(403, fn () => ReportService::review($other, $w1, $in), 'departemen sama tapi bukan pembimbing');
    throws(409, fn () => ReportService::review($keu, $w1, ['submitted_revision_id' => '999999'] + $in), 'revisi basi');
    throws(422, fn () => ReportService::review($keu, $w1, ['public_reason' => ''] + $in), 'revisi tanpa komentar');
    $at('2027-01-12 03:00:00');
    ReportService::review($keu, $w1, $in);
    same('revision_requested', ReportRepository::find($w1)['status'], 'perlu revisi');
    $oldFile = (int) Db::value('SELECT file_id FROM report_revisions WHERE report_assignment_id = ? AND revision_number = 1', [$w1]);
    ReportService::saveDraft($u, $w1, ['summary' => 'Ditambah dokumentasi.', 'expected_version' => $rv($w1)], $pdfFile());
    ReportService::submit($u, $w1, ['expected_version' => $rv($w1), 'operation_key' => op()]);
    $revs = ReportRepository::revisions($w1);
    same(2, count($revs), 'dua revisi');
    same($oldFile, (int) Db::value('SELECT file_id FROM report_revisions WHERE report_assignment_id = ? AND revision_number = 1', [$w1]), 'file versi 1 tetap');
    same('revision_requested', Db::value('SELECT review_decision FROM report_revisions WHERE report_assignment_id = ? AND revision_number = 1', [$w1]), 'review versi 1 tetap');
    check(!ReportService::display(ReportRepository::find($w1))['late'], 'kiriman pertama tepat waktu tetap tercatat');
    $approve($keu, $w1);
    $a = ReportRepository::find($w1);
    same('approved', $a['status'], 'disetujui');
    same((int) $a['submitted_revision_id'], (int) $a['approved_revision_id'], 'yang disetujui = revisi 2');
    Clock::freeze(null);
});

$test('berkas laporan privat: peserta lain & departemen lain 404, HR boleh unduh kiriman', function () use ($week, $hrUser, $deptUser) {
    [$u, , $pid] = $GLOBALS['placementPending'];
    $fid = (int) Db::value('SELECT file_id FROM report_revisions WHERE report_assignment_id = ? ORDER BY revision_number DESC LIMIT 1', [$week($pid, 1)]);
    $other = UserRepository::findByEmail('scope-b@test.local');
    $dl = static function (array $user, int $fid) {
        Auth::actingAs($user);
        try {
            return (new FileController())->download(Request::fromGlobals(), $fid);
        } finally {
            Auth::actingAs(null);
        }
    };
    check($dl($u, $fid) !== null, 'pemilik');
    check($dl($hrUser, $fid) !== null, 'HR');
    throws(404, fn () => $dl($other, $fid), 'peserta lain');
    throws(404, fn () => $dl($deptUser, $fid), 'departemen lain');
});

$test('penyelesaian: hanya setelah semua laporan disetujui; selesai = baca-saja, kuota tetap', function () use ($at, $week, $finalOf, $send, $approve, $keu, $hrUser, $pv, $rv, $pdfFile, $used, $deptKeu) {
    [$u, , $pid] = $GLOBALS['placementPending'];
    $at('2027-04-06 03:00:00');
    $n = (int) Db::value("SELECT COUNT(*) FROM report_assignments WHERE placement_id = ? AND kind = 'weekly'", [$pid]);
    for ($i = 2; $i <= $n; $i++) {
        $rid = $week($pid, $i);
        if (ReportRepository::find($rid)['status'] === 'draft') {
            $send($u, $rid);
        }
        $approve($keu, $rid);
    }
    throws(409, fn () => PlacementService::complete($hrUser, $pid, ['expected_version' => $pv($pid), 'operation_key' => op()]), 'laporan akhir belum disetujui');
    $f = $finalOf($pid);
    $send($u, $f);
    $approve($keu, $f);
    $before = $used(2027, $deptKeu);
    PlacementService::complete($hrUser, $pid, ['expected_version' => $pv($pid), 'operation_key' => op()]);
    same('completed', PlacementRepository::find($pid)['status'], 'selesai');
    same($before, $used(2027, $deptKeu), 'kuota tidak kembali');
    throws(409, fn () => ReportService::saveDraft($u, $f, ['summary' => 'ubah', 'expected_version' => $rv($f)], $pdfFile()), 'baca-saja setelah selesai');
    throws(409, fn () => ReportService::reopen($keu, $f, ['reason' => 'Perlu koreksi angka di lampiran.', 'expected_version' => $rv($f)]), 'reopen laporan saat placement selesai ditolak');
    PlacementService::reopen($hrUser, $pid, ['reason' => 'Koreksi lampiran laporan akhir.', 'expected_version' => $pv($pid)]);
    same('pending_completion', PlacementRepository::find($pid)['status'], 'dibuka kembali');
    ReportService::reopen($keu, $f, ['reason' => 'Perlu koreksi angka di lampiran.', 'expected_version' => $rv($f)]);
    same('revision_requested', ReportRepository::find($f)['status'], 'laporan akhir perlu revisi');
    check(ReportRepository::find($f)['approved_revision_id'] !== null, 'jejak persetujuan lama tetap');
    Clock::freeze(null);
});
