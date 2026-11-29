<?php
/**
 * P-10 Dashboard peserta saat magang aktif: unggah laporan minggu ini dalam satu klik.
 * @var array $p @var array $weeks @var ?array $current @var array $todo @var ?array $final @var ?array $lastComment
 */
use App\Services\ReportService;
use App\Support\Clock;
use App\Support\View;

$today = Clock::todayLocal();
$ok = count(array_filter($weeks, static fn ($w) => $w['status'] === 'approved'));
$rev = array_values(array_filter($weeks, static fn ($w) => $w['status'] === 'revision_requested'));
$sub = array_values(array_filter($weeks, static fn ($w) => $w['status'] === 'submitted'));
$left = $today <= $p['end_date'] ? (new DateTimeImmutable($today))->diff(new DateTimeImmutable($p['end_date']))->days : 0;
$cd = $current ? ReportService::display($current) : null;
$canUpload = $current && in_array($p['status'], ['active', 'pending_completion'], true) && in_array($current['status'], ['draft', 'revision_requested'], true) && $cd['status'] !== 'not_due';
$pct = count($weeks) ? (int) round($ok / count($weeks) * 100) : 0;
?>
<div class="page-head">
  <div><ol class="crumbs"><li>Peserta</li><li>Dashboard</li></ol><h1>Dashboard</h1><p><?= e(today_long()) ?></p></div>
</div>

<section class="stack">
  <div class="welcome">
    <div class="welcome-row">
      <div>
        <?php if ($p['status'] === 'pending_completion'): ?>
          <span class="eyebrow">Periode magang berakhir</span>
          <h2 style="font-size:28px;font-weight:900;margin-bottom:6px">Lengkapi laporan untuk penyelesaian</h2>
          <p>Pastikan semua laporan mingguan dan laporan akhir disetujui pembimbing, lalu HR akan menyatakan magangmu selesai.</p>
        <?php elseif ($current): ?>
          <span class="eyebrow">Tugas minggu ini</span>
          <h2 style="font-size:28px;font-weight:900;margin-bottom:6px">Laporan Minggu ke-<?= (int) $current['week_index'] ?></h2>
          <p>Periode <?= e(fmt_date($current['period_start'], true)) ?> – <?= e(fmt_date($current['period_end'], true)) ?> · tenggat <strong style="color:#fff"><?= e(fmt_dt($current['due_at'])) ?></strong> · <?= e(status_label($cd['status'])) ?></p>
        <?php endif ?>
        <?php if ($canUpload): ?>
          <form method="post" action="/reports/<?= (int) $current['id'] ?>/draft" enctype="multipart/form-data" class="btn-row mt-16" data-once>
            <?= csrf_field() ?><?= operation_field() ?><input type="hidden" name="expected_version" value="<?= (int) $current['version'] ?>"><input type="hidden" name="then" value="submit">
            <label class="btn btn-accent btn-lg" for="quickFile" style="cursor:pointer"><?= icon('upload') ?>Pilih PDF &amp; kirim</label>
            <input id="quickFile" type="file" name="file" accept="application/pdf,.pdf" class="sr-only" data-autosend>
            <a class="btn btn-outline-light" href="/reports/<?= (int) $current['id'] ?>">Isi dengan ringkasan</a>
          </form>
        <?php else: ?>
          <div class="btn-row mt-16"><a class="btn btn-accent btn-lg" href="/participant/reports"><?= icon('clipboard') ?>Semua laporan</a><?php if ($final): ?><a class="btn btn-outline-light" href="/reports/<?= (int) $final['id'] ?>">Laporan akhir</a><?php endif ?></div>
        <?php endif ?>
      </div>
      <div class="glass"><div class="xs" style="opacity:.8">Sisa waktu magang</div><div class="big"><?= $left ?> hari</div><div class="xs" style="opacity:.8;margin-top:4px">Selesai <?= e(fmt_date($p['end_date'], true)) ?></div></div>
    </div>
  </div>

  <div class="grid grid-4">
    <div class="card stat"><div class="stat-top"><div><div class="label">Laporan disetujui</div><div class="value"><?= $ok ?><small> / <?= count($weeks) ?></small></div></div><span class="stat-ico green"><?= icon('checkCircle') ?></span></div><div class="meter green"><span style="width:<?= $pct ?>%"></span></div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Perlu revisi</div><div class="value"><?= count($rev) ?></div></div><span class="stat-ico gold"><?= icon('edit') ?></span></div><div class="ctx"><?= $rev ? 'Minggu ke-' . implode(', ', array_column($rev, 'week_index')) : 'tidak ada' ?></div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Menunggu review</div><div class="value"><?= count($sub) ?></div></div><span class="stat-ico"><?= icon('hourglass') ?></span></div><div class="ctx">oleh <?= e($p['supervisor_name']) ?></div></div>
    <div class="card stat"><div class="stat-top"><div><div class="label">Laporan akhir</div><div class="value" style="font-size:20px"><?= e(status_label($final['status'] ?? 'draft')) ?></div></div><span class="stat-ico"><?= icon('award') ?></span></div><div class="ctx">wajib sebelum penyelesaian</div></div>
  </div>

  <div class="grid grid-main">
    <div class="card">
      <div class="card-head"><div><h2>Progres laporan mingguan</h2><div class="sub">Klik minggu untuk membuka laporan.</div></div><a class="more" href="/participant/reports">Lihat daftar <?= icon('chevronRight', 'ico-sm') ?></a></div>
      <?= View::partial('partials/week-grid', ['weeks' => $weeks]) ?>
      <div class="legend mt-16"><span><i style="background:var(--color-success);border-color:var(--color-success)"></i>Disetujui</span><span><i style="background:var(--color-info-soft)"></i>Menunggu review</span><span><i style="background:var(--color-warning-soft);border-color:#E7B54A"></i>Perlu revisi</span><span><i style="background:#fff;border-color:var(--color-accent)"></i>Minggu ini</span></div>
      <?php if ($lastComment): ?>
        <hr>
        <h3>Catatan terbaru pembimbing</h3>
        <div class="thread"><div class="comment"><?= avatar($lastComment['author_name'], 'sm') ?><div class="bubble"><div class="c-meta"><strong><?= e($lastComment['author_name']) ?></strong> · <?= $lastComment['kind'] === 'final' ? 'Laporan akhir' : 'Minggu ke-' . (int) $lastComment['week_index'] ?> · <?= e(fmt_dt($lastComment['created_at'], true)) ?></div><?= e($lastComment['body']) ?></div></div></div>
      <?php endif ?>
      <?php foreach (array_slice($todo, 0, 2) as $t): ?>
        <a class="btn btn-secondary mt-16" href="/reports/<?= (int) $t['id'] ?>"><?= icon('edit') ?><?= $t['status'] === 'revision_requested' ? 'Perbaiki' : 'Kirim' ?> laporan Minggu ke-<?= (int) $t['week_index'] ?></a>
      <?php endforeach ?>
    </div>
    <div class="stack">
      <div class="card">
        <h3>Info magang</h3>
        <div class="kv"><span>Departemen</span><span><?= e($p['department_name']) ?></span></div>
        <div class="kv"><span>Pembimbing</span><span><?= e($p['supervisor_name']) ?></span></div>
        <div class="kv"><span>Periode</span><span><?= e(fmt_date($p['start_date'], true)) ?> – <?= e(fmt_date($p['end_date'], true)) ?></span></div>
        <div class="kv"><span>Status</span><span><?= badge($p['status']) ?></span></div>
        <a class="btn btn-ghost btn-block mt-16" href="/participant/placement">Detail magang</a>
      </div>
      <?php if ($final): ?>
        <div class="card">
          <h3>Laporan akhir</h3>
          <p class="small muted">Rangkuman seluruh kegiatan magang. Dapat dikirim kapan saja selama magang berjalan, paling lambat sebelum penyelesaian.</p>
          <a class="btn btn-ghost btn-block" href="/reports/<?= (int) $final['id'] ?>"><?= $final['status'] === 'draft' ? 'Unggah laporan akhir' : 'Lihat laporan akhir' ?></a>
        </div>
      <?php endif ?>
    </div>
  </div>
</section>
<?php View::start('scripts') ?>
<script nonce="<?= nonce() ?>">
  document.querySelectorAll('input[data-autosend]').forEach(function (inp) {
    inp.addEventListener('change', function () { if (inp.files && inp.files.length) inp.form.submit(); });
  });
</script>
<?php View::end() ?>
