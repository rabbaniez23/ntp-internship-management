<?php
/** Magang saya — belum ada penempatan. @var ?array $app */
?>
<div class="page-head">
  <div><ol class="crumbs"><li><a href="/participant/dashboard">Dashboard</a></li><li>Magang saya</li></ol><h1>Magang saya</h1><p>Konfirmasi penempatan, periode, dan riwayat magang.</p></div>
</div>
<div class="card">
  <div class="empty">
    <div class="e-ico"><?= icon('briefcase', 'ico-lg') ?></div>
    <h4>Belum ada penempatan</h4>
    <p class="small"><?php if ($app && !in_array($app['status'], ['rejected', 'withdrawn'], true)): ?>Lamaranmu <?= e($app['public_number']) ?> sedang berada di tahap “<?= e(status_label($app['status'])) ?>”. Penempatan tampil di sini setelah HR mengesahkannya.<?php else: ?>Ajukan lamaran magang terlebih dahulu. Penempatan tampil di sini setelah kamu lolos seleksi dan HR mengesahkannya.<?php endif ?></p>
    <a class="btn btn-primary mt-16" href="<?= $app ? '/participant/applications/' . (int) $app['id'] : '/participant/applications/new' ?>"><?= $app ? 'Lihat lamaran' : 'Ajukan lamaran' ?></a>
  </div>
</div>
