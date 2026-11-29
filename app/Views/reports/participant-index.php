<?php
/** P-08 Laporan mingguan peserta. @var ?array $p @var array $rows @var bool $finalOnly */
use App\Services\ReportService;
use App\Support\View;

$finalOnly ??= false;
$open = $p && in_array($p['status'], ['active', 'pending_completion'], true);
$stats = ['approved' => 0, 'submitted' => 0, 'revision_requested' => 0, 'late' => 0, 'overdue' => 0];
$current = null;
foreach ($rows as $w) {
    $d = ReportService::display($w);
    $stats[$w['status']] = ($stats[$w['status']] ?? 0) + 1;
    $stats['late'] += $d['late'] ? 1 : 0;
    $stats['overdue'] += $d['overdue'] ? 1 : 0;
    if ($d['current']) {
        $current = $w;
    }
}
?>
<div class="page-head">
  <div>
    <ol class="crumbs"><li><a href="/participant/dashboard">Dashboard</a></li><li><?= $finalOnly ? 'Laporan akhir' : 'Laporan mingguan' ?></li></ol>
    <h1><?= $finalOnly ? 'Laporan akhir' : 'Laporan mingguan' ?></h1>
    <p><?php if ($p): ?>Periode magang <?= e(fmt_date($p['start_date'])) ?> – <?= e(fmt_date($p['end_date'])) ?> · <?= count($rows) ?: '—' ?> minggu · pembimbing <?= e($p['supervisor_name']) ?><?php else: ?>Laporan tersedia setelah magangmu dimulai.<?php endif ?></p>
  </div>
  <?php if ($current && $open && in_array($current['status'], ['draft', 'revision_requested'], true)): ?>
    <div class="actions"><a class="btn btn-primary" href="/reports/<?= (int) $current['id'] ?>"><?= icon('upload') ?>Unggah laporan minggu ini</a></div>
  <?php endif ?>
</div>

<?php if (!$p || !$open && !$rows || $p['actual_started_at'] === null): ?>
  <div class="card"><div class="empty"><div class="e-ico"><?= icon('clipboard', 'ico-lg') ?></div><h4>Laporan belum dibuka</h4>
    <p class="small"><?= $p ? 'Laporan dibuka setelah HR mengonfirmasi hari pertama magangmu (' . e(fmt_date($p['start_date'])) . ').' : 'Kamu belum memiliki penempatan magang.' ?></p>
    <a class="btn btn-ghost mt-16" href="/participant/placement">Lihat Magang saya</a></div></div>
<?php elseif (!$finalOnly): ?>
  <div class="grid grid-4">
    <div class="card stat"><div class="stat-top"><div><div class="label">Disetujui</div><div class="value"><?= (int) $stats['approved'] ?></div></div><span class="stat-ico green"><?= icon('checkCircle') ?></span></div><div class="ctx">dari <?= count($rows) ?> minggu</div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Menunggu review</div><div class="value"><?= (int) $stats['submitted'] ?></div></div><span class="stat-ico"><?= icon('hourglass') ?></span></div><div class="ctx">oleh pembimbing</div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Perlu revisi</div><div class="value"><?= (int) $stats['revision_requested'] ?></div></div><span class="stat-ico gold"><?= icon('edit') ?></span></div><div class="ctx">perbaiki lalu kirim ulang</div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Terlambat / lewat tenggat</div><div class="value"><?= (int) $stats['late'] ?> / <?= (int) $stats['overdue'] ?></div></div><span class="stat-ico red"><?= icon('alert') ?></span></div><div class="ctx">tenggat 2 hari setelah minggu berakhir</div></div>
  </div>
  <div class="card section">
    <div class="card-head"><h2>Progres</h2></div>
    <?= View::partial('partials/week-grid', ['weeks' => $rows]) ?>
    <div class="table-wrap mt-16" role="region" aria-label="Daftar laporan mingguan" tabindex="0">
      <table>
        <caption class="sr-only">Daftar laporan mingguan</caption>
        <thead><tr><th>Minggu</th><th>Rentang tanggal</th><th>Tenggat</th><th>Dikirim</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $w): ?>
            <?php $d = ReportService::display($w); ?>
            <tr<?= $d['current'] ? ' style="background:var(--color-accent-soft)"' : '' ?>>
              <td><strong>Minggu ke-<?= (int) $w['week_index'] ?></strong><?= $d['current'] ? ' <span class="badge badge-brand no-dot">Minggu ini</span>' : '' ?></td>
              <td class="nowrap"><?= e(fmt_date($w['period_start'], true)) ?> – <?= e(fmt_date($w['period_end'], true)) ?></td>
              <td class="nowrap"><?= e(fmt_dt($w['due_at'], true)) ?></td>
              <td class="nowrap"><?= $w['first_submitted_at'] ? e(fmt_dt($w['first_submitted_at'], true)) : '—' ?></td>
              <td><?= badge($d['status']) ?><?= $d['late'] ? ' ' . badge('late') : '' ?><?= $d['overdue'] ? ' ' . badge('late', 'Lewat tenggat') : '' ?></td>
              <td class="text-right">
                <?php if ($d['status'] === 'not_due'): ?><span class="xs subtle">Belum dibuka</span>
                <?php elseif ($open && in_array($w['status'], ['draft', 'revision_requested'], true)): ?><a class="btn btn-primary btn-sm" href="/reports/<?= (int) $w['id'] ?>"><?= icon($w['status'] === 'draft' ? 'upload' : 'edit', 'ico-sm') ?><?= $w['status'] === 'draft' ? 'Unggah' : 'Perbaiki' ?></a>
                <?php else: ?><a class="btn btn-link btn-sm" href="/reports/<?= (int) $w['id'] ?>">Lihat</a><?php endif ?>
              </td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif ?>
