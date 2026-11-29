<?php
/**
 * H-01 Dashboard HR (data asli).
 * @var int $year @var array $years @var ?array $annual @var array $quotas @var int $activeToday @var array $byStatus
 * @var array $queue @var int $queueCount @var array $readyMeet @var array $readyPlace @var array $reportIssues
 */

use App\Support\Auth;
use App\Support\View;

$user = Auth::user();
$cap = (int) ($annual['capacity'] ?? 0);
$used = (int) ($annual['used_count'] ?? 0);
$pct = $cap > 0 ? (int) round($used / $cap * 100) : 0;
$pipeline = [
    ['Dikirim / ditinjau', ($byStatus['submitted'] ?? 0) + ($byStatus['under_review'] ?? 0)],
    ['Perlu revisi', $byStatus['revision_requested'] ?? 0],
    ['Berkas disetujui', $byStatus['document_approved'] ?? 0],
    ['Pertemuan dijadwalkan', $byStatus['meeting_scheduled'] ?? 0],
    ['Menunggu keputusan', $byStatus['awaiting_final_decision'] ?? 0],
    ['Lolos · menunggu penempatan', $byStatus['final_approved'] ?? 0],
];
$max = max(1, ...array_column($pipeline, 1));
$hour = (int) (new DateTimeImmutable('now', \App\Support\Clock::localZone()))->format('G');
$greet = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
$unallocated = $cap - array_sum(array_map(static fn ($q) => (int) $q['capacity'], $quotas));
?>
<div class="page-head">
  <div>
    <ol class="crumbs"><li>HR</li><li>Dashboard</li></ol>
    <h1><?= e($greet) ?>, <?= e(explode(' ', $user['name'])[0] === 'Admin' ? $user['name'] : explode(' ', $user['name'])[0]) ?></h1>
    <p><?= e(today_long()) ?> · ringkasan penerimaan dan pekerjaan yang menunggu tindakan.</p>
  </div>
  <form class="actions" method="get" action="/hr/dashboard">
    <div class="field"><label for="y">Tahun kuota</label><select class="input" id="y" name="quota_year" data-autosubmit>
      <?php foreach ($years ?: [$year] as $yy): ?><option<?= $yy === $year ? ' selected' : '' ?>><?= $yy ?></option><?php endforeach ?>
    </select></div>
    <noscript><button class="btn btn-secondary" type="submit">Terapkan</button></noscript>
  </form>
</div>

<div class="grid grid-4">
  <div class="card stat"><div class="stat-top"><div><div class="label">Kuota tahun <?= $year ?></div><div class="value"><?= $annual ? $cap : '—' ?></div></div><span class="stat-ico"><?= icon('pie') ?></span></div><div class="ctx"><?= $annual ? 'kapasitas penerimaan per tahun' : 'kuota tahun ini belum diatur' ?></div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Penerimaan terhitung <?= $year ?></div><div class="value"><?= $used ?></div></div><span class="stat-ico green"><?= icon('checkCircle') ?></span></div><div class="meter"><span style="width:<?= $pct ?>%"></span></div><div class="ctx mt-8"><?= $pct ?>% kuota · termasuk yang sudah selesai</div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Sisa kuota <?= $year ?></div><div class="value"><?= $annual ? $cap - $used : '—' ?></div></div><span class="stat-ico gold"><?= icon('hourglass') ?></span></div><div class="ctx"><?= $cap ?> − <?= $used ?> penerimaan</div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Aktif hari ini</div><div class="value"><?= $activeToday ?></div></div><span class="stat-ico"><?= icon('users') ?></span></div><div class="ctx">per <?= e(fmt_date(\App\Support\Clock::todayLocal())) ?> · semua tahun kuota</div></div>
</div>

<div class="grid grid-main section">
  <div class="card">
    <div class="card-head"><div><h2>Pipeline seleksi</h2><div class="sub">Jumlah lamaran per tahap saat ini · semua departemen</div></div><a class="more" href="/hr/applications">Buka lamaran <?= icon('chevronRight', 'ico-sm') ?></a></div>
    <div class="bars">
      <?php foreach ($pipeline as [$label, $n]): ?>
        <div class="bar-row" title="<?= e($label) ?>: <?= (int) $n ?> lamaran"><span class="bl"><?= e($label) ?></span><span class="bt"><span style="width:<?= $n ? round($n / $max * 100) : 0 ?>%"></span></span><span class="bv"><?= (int) $n ?></span></div>
      <?php endforeach ?>
    </div>
    <div class="table-wrap mt-16"><details><summary class="small strong" style="cursor:pointer;color:var(--color-brand)">Lihat sebagai tabel</summary><table class="mt-8"><thead><tr><th>Tahap</th><th class="text-right">Jumlah</th></tr></thead><tbody>
      <?php foreach ($pipeline as [$label, $n]): ?><tr><td><?= e($label) ?></td><td class="text-right"><?= (int) $n ?></td></tr><?php endforeach ?>
    </tbody></table></details></div>
  </div>
  <div class="card">
    <div class="card-head"><div><h2>Kuota <?= $year ?> per departemen</h2><div class="sub">Terpakai / alokasi</div></div><a class="more" href="/hr/quotas">Kelola <?= icon('chevronRight', 'ico-sm') ?></a></div>
    <?php if (!$quotas): ?>
      <div class="empty" style="padding:24px 8px"><div class="e-ico"><?= icon('pie', 'ico-lg') ?></div><h4>Kuota tahun ini belum diatur</h4></div>
    <?php else: ?>
      <div style="display:flex;align-items:center;gap:20px;margin-bottom:20px">
        <div class="ring" style="--p:<?= $pct ?>" role="img" aria-label="<?= $used ?> dari <?= $cap ?> kuota terpakai"><div class="ring-in"><strong><?= $used ?>/<?= $cap ?></strong><span>terpakai</span></div></div>
        <div class="small muted"><?= max(0, $unallocated) ?> kuota belum dialokasikan ke departemen.</div>
      </div>
      <?php foreach ($quotas as $q): $p = $q['capacity'] > 0 ? (int) round($q['used_count'] / $q['capacity'] * 100) : 0; ?>
        <div style="margin-bottom:14px"><div style="display:flex;justify-content:space-between;font-size:14px;margin-bottom:6px"><strong><?= e($q['name']) ?></strong><span class="muted"><?= (int) $q['used_count'] ?> / <?= (int) $q['capacity'] ?> · sisa <?= (int) $q['remaining'] ?></span></div><div class="meter<?= $p >= 90 ? ' gold' : '' ?>" title="<?= $p ?>% terpakai"><span style="width:<?= $p ?>%"></span></div></div>
      <?php endforeach ?>
    <?php endif ?>
  </div>
</div>

<div class="grid grid-2 section">
  <div class="card">
    <div class="card-head"><div><h2>Antrean review HR</h2><div class="sub">Berkas menunggu keputusan HR</div></div><span class="badge badge-info no-dot"><?= $queueCount ?></span></div>
    <?php if (!$queue): ?><p class="muted small mb-0">Belum ada lamaran untuk ditinjau.</p><?php endif ?>
    <ul class="list">
      <?php foreach ($queue as $a): ?>
        <li><a class="person" href="/applications/<?= (int) $a['id'] ?>"><?= avatar($a['participant_name']) ?><span><span class="name"><?= e($a['participant_name']) ?></span><span class="sub"><?= e($a['public_number']) ?> · <?= e($a['department_name']) ?> · v<?= (int) $a['current_submission_version'] ?></span></span></a><?= badge($a['status']) ?></li>
      <?php endforeach ?>
    </ul>
    <?php if ($queueCount > count($queue)): ?><a class="btn btn-link" href="/hr/applications?phase=review">Lihat semua (<?= $queueCount ?>)</a><?php endif ?>
  </div>
  <div class="card">
    <div class="card-head"><div><h2>Siap dijadwalkan pertemuan</h2><div class="sub">Berkas disetujui HR &amp; departemen</div></div><span class="badge badge-success no-dot"><?= count($readyMeet) ?></span></div>
    <?php if (!$readyMeet): ?><p class="muted small mb-0">Belum ada lamaran yang siap dijadwalkan.</p><?php endif ?>
    <ul class="list">
      <?php foreach ($readyMeet as $a): ?>
        <li><a class="person" href="/applications/<?= (int) $a['id'] ?>"><?= avatar($a['participant_name']) ?><span><span class="name"><?= e($a['participant_name']) ?></span><span class="sub"><?= e($a['department_name']) ?> · usulan mulai <?= e(fmt_date($a['proposed_start_date'], true)) ?></span></span></a><?= badge($a['status']) ?></li>
      <?php endforeach ?>
    </ul>
  </div>
  <div class="card">
    <div class="card-head"><div><h2>Lolos seleksi, belum ditempatkan</h2><div class="sub">Siap disahkan penempatannya</div></div><span class="badge badge-warning no-dot"><?= count($readyPlace) ?></span></div>
    <?php if (!$readyPlace): ?><p class="muted small mb-0">Belum ada kandidat yang lolos keputusan akhir.</p><?php endif ?>
    <ul class="list">
      <?php foreach ($readyPlace as $a): ?>
        <li><a class="person" href="/applications/<?= (int) $a['id'] ?>"><?= avatar($a['participant_name']) ?><span><span class="name"><?= e($a['participant_name']) ?></span><span class="sub"><?= e($a['department_name']) ?></span></span></a><a class="btn btn-primary btn-sm" href="/hr/placements?app=<?= (int) $a['id'] ?>">Sahkan</a></li>
      <?php endforeach ?>
    </ul>
  </div>
  <div class="card">
    <div class="card-head"><div><h2>Laporan belum lengkap</h2><div class="sub">Peserta aktif dengan laporan terlambat/revisi</div></div><a class="more" href="/hr/reports">Monitoring <?= icon('chevronRight', 'ico-sm') ?></a></div>
    <?php if (!$reportIssues): ?><p class="muted small mb-0">Tidak ada laporan yang terlambat atau perlu tindak lanjut.</p><?php endif ?>
    <ul class="list">
      <?php foreach ($reportIssues as $p): ?>
        <li><a class="person" href="/hr/reports?placement_id=<?= (int) $p['id'] ?>"><?= avatar($p['participant_name']) ?><span><span class="name"><?= e($p['participant_name']) ?></span><span class="sub"><?= e($p['department_name']) ?> · <?= (int) $p['sum']['ok'] ?>/<?= (int) $p['sum']['n'] ?> disetujui</span></span></a>
          <span><?php if ($p['sum']['overdue']): ?><?= badge('late', $p['sum']['overdue'] . ' lewat tenggat') ?><?php endif ?><?php if ($p['sum']['revision']): ?> <?= badge('revision_requested') ?><?php endif ?><?php if ($p['sum']['submitted']): ?> <?= badge('submitted', $p['sum']['submitted'] . ' menunggu review') ?><?php endif ?></span></li>
      <?php endforeach ?>
    </ul>
  </div>
</div>
<?php View::start('scripts') ?>
<script nonce="<?= nonce() ?>">document.querySelectorAll('[data-autosubmit]').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });</script>
<?php View::end() ?>
