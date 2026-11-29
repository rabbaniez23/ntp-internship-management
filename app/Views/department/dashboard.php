<?php
/**
 * D-01 Dashboard departemen (data asli, scope departemen).
 * @var int $year @var ?array $quota @var int $active @var int $mentored @var array $queue @var int $queueCount @var array $approved
 * @var array $toReview @var array $meetings @var array $issues
 */

use App\Support\Auth;

$user = Auth::user();
$cap = (int) ($quota['capacity'] ?? 0);
$used = (int) ($quota['used_count'] ?? 0);
$pct = $cap > 0 ? (int) round($used / $cap * 100) : 0;
$first = explode(' ', trim($user['name']))[0];
?>
<div class="page-head">
  <div><ol class="crumbs"><li><?= e($user['department_name']) ?></li><li>Dashboard</li></ol><h1>Halo, <?= e($first) ?></h1><p><?= e(today_long()) ?> · hanya data <?= e($user['department_name']) ?> yang ditampilkan.</p></div>
</div>

<div class="welcome">
  <div class="welcome-row">
    <div>
      <span class="eyebrow">Perlu tindakanmu</span>
      <h2 style="font-size:26px;font-weight:900;margin-bottom:6px"><?= $queueCount ?> kandidat · <?= count($toReview) ?> laporan menunggu reviewmu</h2>
      <p>Tinjau berkas kandidat yang memilih <?= e($user['department_name']) ?> dan laporan peserta bimbinganmu.</p>
      <div class="btn-row mt-16"><a class="btn btn-accent" href="/department/applications?phase=review"><?= icon('users') ?>Review kandidat</a><a class="btn btn-outline-light" href="/department/reports">Laporan bimbingan</a></div>
    </div>
    <div class="glass"><div class="xs" style="opacity:.8">Sisa kuota <?= $year ?></div><div class="big" style="font-size:24px"><?= $quota ? $cap - $used : '—' ?></div><div class="xs" style="opacity:.8;margin-top:4px">dari <?= $cap ?> penerimaan</div></div>
  </div>
</div>

<div class="grid grid-4 section">
  <div class="card stat"><div class="stat-top"><div><div class="label">Kuota <?= e($user['department_code'] ?? '') ?> <?= $year ?></div><div class="value"><?= $quota ? $cap : '—' ?></div></div><span class="stat-ico"><?= icon('pie') ?></span></div><div class="ctx"><?= $quota ? 'diatur HR' : 'belum diatur HR' ?></div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Penerimaan <?= $year ?></div><div class="value"><?= $used ?></div></div><span class="stat-ico green"><?= icon('checkCircle') ?></span></div><div class="meter<?= $pct >= 90 ? ' gold' : '' ?>"><span style="width:<?= $pct ?>%"></span></div><div class="ctx mt-8"><?= $pct ?>% kuota terpakai</div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Sisa kuota <?= $year ?></div><div class="value"><?= $quota ? $cap - $used : '—' ?></div></div><span class="stat-ico gold"><?= icon('hourglass') ?></span></div><div class="ctx"><?= $cap ?> − <?= $used ?></div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Peserta aktif hari ini</div><div class="value"><?= $active ?></div></div><span class="stat-ico"><?= icon('users') ?></span></div><div class="ctx"><?= $mentored ?> dibimbing kamu</div></div>
</div>

<div class="grid grid-2 section">
  <div class="card">
    <div class="card-head"><div><h2>Kandidat menunggu review</h2><div class="sub">Keputusan <?= e($user['department_name']) ?></div></div><a class="more" href="/department/applications">Semua <?= icon('chevronRight', 'ico-sm') ?></a></div>
    <?php if (!$queue): ?><p class="muted small mb-0">Belum ada kandidat untuk ditinjau.</p><?php endif ?>
    <ul class="list">
      <?php foreach ($queue as $a): ?>
        <li><a class="person" href="/applications/<?= (int) $a['id'] ?>"><?= avatar($a['participant_name']) ?><span><span class="name"><?= e($a['participant_name']) ?></span><span class="sub">Review berkas · v<?= (int) $a['current_submission_version'] ?> · <?= e($a['public_number']) ?></span></span></a><a class="btn btn-primary btn-sm" href="/applications/<?= (int) $a['id'] ?>">Review</a></li>
      <?php endforeach ?>
    </ul>
  </div>
  <div class="card">
    <div class="card-head"><div><h2>Laporan menunggu reviewmu</h2><div class="sub">Peserta bimbinganmu</div></div><a class="more" href="/department/reports">Semua <?= icon('chevronRight', 'ico-sm') ?></a></div>
    <?php if (!$toReview): ?><p class="muted small mb-0">Tidak ada laporan yang menunggu review.</p><?php endif ?>
    <ul class="list">
      <?php foreach ($toReview as $a): ?>
        <li><a class="person" href="/reports/<?= (int) $a['id'] ?>"><?= avatar($a['participant_name']) ?><span><span class="name"><?= e($a['participant_name']) ?></span><span class="sub"><?= $a['kind'] === 'final' ? 'Laporan akhir' : 'Minggu ke-' . (int) $a['week_index'] ?> · dikirim <?= e(fmt_dt($a['first_submitted_at'], true)) ?></span></span></a><a class="btn btn-primary btn-sm" href="/reports/<?= (int) $a['id'] ?>">Review</a></li>
      <?php endforeach ?>
    </ul>
  </div>
  <div class="card">
    <div class="card-head"><div><h2>Pertemuan mendatang</h2><div class="sub">Seleksi kandidat departemen</div></div><a class="more" href="/department/meetings">Semua <?= icon('chevronRight', 'ico-sm') ?></a></div>
    <?php if (!$meetings): ?><p class="muted small mb-0">Belum ada pertemuan terjadwal.</p><?php endif ?>
    <ul class="list">
      <?php foreach ($meetings as $m): ?>
        <li><a class="person" href="/meetings/<?= (int) $m['id'] ?>"><?= avatar($m['participant_name']) ?><span><span class="name"><?= e($m['participant_name']) ?></span><span class="sub"><?= e(fmt_dt($m['starts_at'], true)) ?> · <?= $m['mode'] === 'online' ? 'Daring' : e((string) $m['location']) ?></span></span></a><?= badge($m['status']) ?></li>
      <?php endforeach ?>
    </ul>
  </div>
  <div class="card">
    <div class="card-head"><div><h2>Berkas disetujui</h2><div class="sub">Menunggu HR menjadwalkan pertemuan</div></div></div>
    <?php if (!$approved): ?><p class="muted small mb-0">Belum ada kandidat dengan berkas disetujui.</p><?php endif ?>
    <ul class="list">
      <?php foreach ($approved as $a): ?>
        <li><a class="person" href="/applications/<?= (int) $a['id'] ?>"><?= avatar($a['participant_name']) ?><span><span class="name"><?= e($a['participant_name']) ?></span><span class="sub">Usulan mulai <?= e(fmt_date($a['proposed_start_date'], true)) ?></span></span></a><?= badge($a['status']) ?></li>
      <?php endforeach ?>
    </ul>
  </div>
</div>
