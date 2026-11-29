<?php
/**
 * D-05 Laporan bimbingan / H-09 Monitoring laporan.
 * @var array $rows @var array $filters @var bool $mine @var string $base @var array $departments @var ?array $stats
 */
use App\Services\ReportService;
use App\Support\Auth;

$isHr = Auth::user()['role'] === 'hr';
$stats ??= null;
?>
<div class="page-head">
  <div><ol class="crumbs"><li><a href="<?= $isHr ? '/hr/dashboard' : '/department/dashboard' ?>">Dashboard</a></li><li><?= e($title) ?></li></ol><h1><?= e($title) ?></h1>
    <p><?= $isHr ? 'Pantau kiriman, keterlambatan, dan review laporan seluruh peserta aktif. HR memantau; persetujuan diberikan pembimbing.' : 'Laporan mingguan dan akhir peserta yang kamu bimbing.' ?></p></div>
  <?php if ($isHr): ?><div class="actions"><a class="btn btn-ghost" href="/exports/reports.csv?<?= e(http_build_query(array_filter($filters))) ?>"><?= icon('download') ?>Ekspor CSV</a></div><?php endif ?>
</div>

<?php if ($stats): ?>
<div class="grid grid-4">
  <div class="card stat"><div class="stat-top"><div><div class="label">Menunggu review</div><div class="value"><?= (int) $stats['submitted'] ?></div></div><span class="stat-ico"><?= icon('hourglass') ?></span></div><div class="ctx">oleh pembimbing</div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Perlu revisi</div><div class="value"><?= (int) $stats['revision_requested'] ?></div></div><span class="stat-ico gold"><?= icon('edit') ?></span></div><div class="ctx">menunggu peserta</div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Lewat tenggat</div><div class="value"><?= (int) $stats['overdue'] ?></div></div><span class="stat-ico red"><?= icon('alert') ?></span></div><div class="ctx">belum dikirim</div></div>
  <div class="card stat"><div class="stat-top"><div><div class="label">Dikirim terlambat</div><div class="value"><?= (int) $stats['late'] ?></div></div><span class="stat-ico red"><?= icon('clock') ?></span></div><div class="ctx">disetujui: <?= (int) $stats['approved'] ?></div></div>
</div>
<?php endif ?>

<div class="card section">
  <form class="toolbar" method="get" action="<?= e($base) ?>">
    <div class="field grow"><label for="q">Cari peserta</label><div class="input-icon"><?= icon('search') ?><input class="input" id="q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Nama peserta"></div></div>
    <div class="field"><label for="s">Status</label><select class="input" id="s" name="status"><option value="">Semua</option>
      <?php foreach (['submitted' => 'Menunggu review', 'revision_requested' => 'Perlu revisi', 'draft' => 'Belum dikirim', 'approved' => 'Disetujui', 'overdue' => 'Lewat tenggat', 'late' => 'Dikirim terlambat'] as $k => $l): ?><option value="<?= $k ?>"<?= $filters['status'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></div>
    <div class="field"><label for="k">Jenis</label><select class="input" id="k" name="kind"><option value="">Semua</option><option value="weekly"<?= $filters['kind'] === 'weekly' ? ' selected' : '' ?>>Mingguan</option><option value="final"<?= $filters['kind'] === 'final' ? ' selected' : '' ?>>Akhir</option></select></div>
    <?php if ($isHr): ?>
      <div class="field"><label for="d">Departemen</label><select class="input" id="d" name="department_id"><option value="">Semua</option><?php foreach ($departments as $dp): ?><option value="<?= (int) $dp['id'] ?>"<?= (string) $filters['department_id'] === (string) $dp['id'] ? ' selected' : '' ?>><?= e($dp['name']) ?></option><?php endforeach ?></select></div>
    <?php else: ?>
      <label class="check small" style="align-self:center"><input type="checkbox" name="all" value="1"<?= $mine ? '' : ' checked' ?>>Tampilkan semua departemen</label>
    <?php endif ?>
    <?php if (!empty($filters['placement_id'])): ?><input type="hidden" name="placement_id" value="<?= (int) $filters['placement_id'] ?>"><?php endif ?>
    <button class="btn btn-secondary" type="submit"><?= icon('filter') ?>Terapkan</button>
  </form>
  <?php if (!$rows): ?>
    <div class="empty"><div class="e-ico"><?= icon('clipboard', 'ico-lg') ?></div><h4>Tidak ada laporan</h4><p class="small">Laporan muncul setelah minggu magang peserta dimulai.</p></div>
  <?php else: ?>
  <div class="table-wrap" role="region" aria-label="Daftar laporan" tabindex="0"><table>
    <thead><tr><th>Peserta</th><th>Laporan</th><th>Periode</th><th>Tenggat</th><th>Dikirim pertama</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $a): ?>
        <?php $d = ReportService::display($a); ?>
        <tr><td><span class="person"><?= avatar($a['participant_name'], 'sm') ?><span><span class="name"><?= e($a['participant_name']) ?></span><span class="sub"><?= e($a['department_name']) ?> · <?= e($a['supervisor_name']) ?></span></span></span></td>
          <td><?= $a['kind'] === 'final' ? '<strong>Laporan akhir</strong>' : 'Minggu ke-' . (int) $a['week_index'] ?></td>
          <td class="nowrap"><?= e(fmt_date($a['period_start'], true)) ?> – <?= e(fmt_date($a['period_end'], true)) ?></td>
          <td class="nowrap"><?= $a['due_at'] ? e(fmt_dt($a['due_at'], true)) : '—' ?></td>
          <td class="nowrap"><?= $a['first_submitted_at'] ? e(fmt_dt($a['first_submitted_at'], true)) : '—' ?></td>
          <td><?= badge($d['status']) ?><?= $d['late'] ? ' ' . badge('late') : '' ?><?= $d['overdue'] ? ' ' . badge('late', 'Lewat tenggat') : '' ?></td>
          <td class="text-right"><a class="btn <?= !$isHr && $a['status'] === 'submitted' && (int) $a['supervisor_user_id'] === (int) Auth::id() ? 'btn-primary' : 'btn-ghost' ?> btn-sm" href="/reports/<?= (int) $a['id'] ?>"><?= !$isHr && $a['status'] === 'submitted' && (int) $a['supervisor_user_id'] === (int) Auth::id() ? 'Review' : 'Buka' ?></a></td></tr>
      <?php endforeach ?>
    </tbody>
  </table></div>
  <?php endif ?>
</div>
