<?php
/** @var array $items @var int $page @var int $pages @var int $unread */

use App\Services\NotificationService;
use App\Support\Auth;

$home = Auth::homeUrl(Auth::user());
?>
<div class="page-head">
  <div><ol class="crumbs"><li><a href="<?= e($home) ?>">Dashboard</a></li><li>Notifikasi</li></ol><h1>Notifikasi</h1><p>Pemberitahuan dalam aplikasi. Membuka notifikasi tetap memeriksa hak aksesmu.</p></div>
  <?php if ($unread > 0): ?>
    <form method="post" action="/notifications/read-all"><?= csrf_field() ?><button class="btn btn-ghost" type="submit"><?= icon('check') ?>Tandai semua dibaca</button></form>
  <?php endif ?>
</div>
<div class="card card-flush" style="max-width:860px">
  <?php if (!$items): ?>
    <div class="empty"><div class="e-ico"><?= icon('bell', 'ico-lg') ?></div><h3>Belum ada notifikasi</h3><p>Keputusan dan pembaruan lamaran akan muncul di sini.</p></div>
  <?php endif ?>
  <?php foreach ($items as $n): [$ico, $tone] = NotificationService::look($n['type']); ?>
    <a class="notif<?= $n['read_at'] ? '' : ' unread' ?>" href="/notifications/<?= (int) $n['id'] ?>">
      <span class="n-ico <?= e($tone) ?>"><?= icon($ico) ?></span>
      <span><span class="n-title"><?= e($n['title']) ?></span><span class="small muted" style="display:block"><?= e($n['body']) ?></span><span class="n-time" style="display:block"><?= e(time_ago($n['created_at'])) ?></span></span>
    </a>
  <?php endforeach ?>
</div>
<?php if ($pages > 1): ?>
  <div class="pagination" style="max-width:860px"><span>Halaman <?= $page ?> dari <?= $pages ?></span>
    <div class="btn-row">
      <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="/notifications?page=<?= $page - 1 ?>">‹ Sebelumnya</a><?php endif ?>
      <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="/notifications?page=<?= $page + 1 ?>">Berikutnya ›</a><?php endif ?>
    </div>
  </div>
<?php endif ?>
