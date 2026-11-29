<?php
/**
 * P-05 / D-03 Jadwal pertemuan peserta & departemen. @var array $upcoming @var array $history
 */
use App\Support\Auth;
use App\Support\View;

$user = Auth::user();
$isParticipant = $user['role'] === 'participant';
$home = $isParticipant ? '/participant/dashboard' : '/department/dashboard';
?>
<div class="page-head">
  <div>
    <ol class="crumbs"><li><a href="<?= $home ?>">Dashboard</a></li><li><?= e($title) ?></li></ol>
    <h1><?= e($title) ?></h1>
    <p><?= $isParticipant ? 'Pertemuan seleksi dengan HR dan departemen.' : 'Pertemuan seleksi kandidat departemenmu.' ?> Seluruh waktu ditampilkan dalam WIB.</p>
  </div>
</div>

<div class="grid grid-main">
  <div class="stack">
    <?php if (!$upcoming): ?>
      <div class="card"><div class="empty"><div class="e-ico"><?= icon('calendar', 'ico-lg') ?></div><h4>Belum ada pertemuan terjadwal</h4>
        <p class="small"><?= $isParticipant ? 'Jadwal pertemuan muncul di sini setelah berkasmu disetujui HR dan departemen.' : 'HR akan menjadwalkan pertemuan untuk kandidat yang berkasnya sudah disetujui.' ?></p></div></div>
    <?php endif ?>
    <?php foreach ($upcoming as $m): ?>
      <?php $p = local_parts($m['starts_at']); ?>
      <div class="card">
        <div class="card-head"><h2><?= $isParticipant ? 'Pertemuan seleksi — ' . e($m['department_name']) : e($m['participant_name']) ?></h2><?= badge($m['status']) ?></div>
        <div class="meeting">
          <div class="date-tile"><div class="mo"><?= e($p['mo']) ?></div><div class="dy"><?= e($p['dy']) ?></div><div class="wk"><?= e($p['wk']) ?></div></div>
          <div class="m-body">
            <div class="m-meta">
              <span><?= icon('clock', 'ico-sm') ?><?= e(fmt_time_range($m['starts_at'], $m['ends_at'])) ?></span>
              <span><?= icon($m['mode'] === 'online' ? 'video' : 'pin', 'ico-sm') ?><?= $m['mode'] === 'online' ? 'Daring' : e((string) $m['location']) ?></span>
              <span><?= icon('refresh', 'ico-sm') ?>Jadwal versi <?= (int) $m['version'] ?></span>
            </div>
            <?php if ($m['mine'] && $m['mine']['response'] === 'pending'): ?>
              <div class="alert alert-warning mb-0" style="margin-top:4px"><?= icon('info') ?><p>Kamu belum mengonfirmasi kehadiran.</p></div>
            <?php elseif ($m['mine']): ?>
              <p class="small mb-0">Responsmu: <?= badge($m['mine']['response']) ?></p>
            <?php endif ?>
          </div>
        </div>
        <div class="btn-row mt-16"><a class="btn btn-primary" href="/meetings/<?= (int) $m['id'] ?>"><?= icon('arrowRight') ?>Lihat detail &amp; konfirmasi</a></div>
      </div>
    <?php endforeach ?>
  </div>

  <aside class="stack">
    <div class="card">
      <h3>Riwayat pertemuan</h3>
      <?php if (!$history): ?>
        <div class="empty" style="padding:24px 8px"><div class="e-ico"><?= icon('calendar', 'ico-lg') ?></div><h4>Belum ada riwayat</h4><p class="small">Pertemuan yang sudah selesai akan tampil di sini.</p></div>
      <?php else: ?>
        <ul class="list">
          <?php foreach ($history as $m): ?>
            <li><span><a class="strong" href="/meetings/<?= (int) $m['id'] ?>"><?= $isParticipant ? e($m['department_name']) : e($m['participant_name']) ?></a><span class="sub small muted" style="display:block"><?= e(fmt_dt($m['starts_at'], true)) ?></span></span><?= badge($m['status']) ?></li>
          <?php endforeach ?>
        </ul>
      <?php endif ?>
    </div>
    <div class="card">
      <h3>Ketentuan</h3>
      <ul class="ticks small" style="margin:12px 0 0">
        <li><?= icon('info') ?><span>Jika jadwal diubah, semua konfirmasi kehadiran direset dan perlu dikonfirmasi ulang.</span></li>
        <li><?= icon('info') ?><span>Keputusan akhir diberikan setelah pertemuan dinyatakan selesai oleh HR.</span></li>
      </ul>
    </div>
  </aside>
</div>
