<?php
/**
 * Layout halaman setelah login: sidebar sesuai role, topbar, notifikasi, footer.
 * Markup & class CSS sama dengan shell yang sebelumnya dibangun app.js (buildShell).
 *
 * @var string $content
 * @var string $title
 * @var string $nav    kunci menu aktif
 */

use App\Repositories\NotificationRepository;
use App\Services\NotificationService;
use App\Support\Auth;
use App\Support\Flash;
use App\Support\Menu;
use App\Support\View;

$user = Auth::user();
$menus = Menu::for($user);
$roleLabel = Menu::roleLabel($user);
$unread = NotificationRepository::unreadCount((int) $user['id']);
$latest = NotificationRepository::latest((int) $user['id'], 4);
$nav = $nav ?? '';
$firstName = explode(' ', trim($user['name']))[0];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Dashboard') ?> — NTP Internship</title>
  <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body>
<div class="shell">
  <a class="skip-link" href="#main">Lewati ke konten</a>
  <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
    <div style="display:flex;align-items:center;padding-right:14px">
      <a class="brand brand-stack" href="<?= e(Menu::home($user)) ?>"><span class="logo-chip"><img src="/assets/img/logo-ntp.webp" alt="PT Nusantara Turbin dan Propulsi" width="230" height="34"></span><small>Internship Management</small></a>
      <button class="icon-btn sidebar-close" id="sbClose" aria-label="Tutup menu"><?= icon('x') ?></button>
    </div>
    <nav><ul class="nav">
      <?php foreach ($menus as [$group, $items]): ?>
        <li class="nav-label" aria-hidden="true"><?= e($group) ?></li>
        <?php foreach ($items as [$key, $label, $href, $ico, $count]): ?>
          <li><a href="<?= e($href) ?>"<?= $key === $nav ? ' aria-current="page"' : '' ?>><?= icon($ico) ?><span><?= e($label) ?></span><?php if ($count > 0): ?><span class="nav-count" aria-label="<?= (int) $count ?> perlu tindakan"><?= (int) $count ?></span><?php endif ?></a></li>
        <?php endforeach ?>
      <?php endforeach ?>
    </ul></nav>
    <div class="sidebar-user"><?= avatar($user['name']) ?><div class="who"><?= e($user['name']) ?><span><?= e($roleLabel) ?></span></div></div>
  </aside>
  <div class="backdrop" id="backdrop"></div>
  <div class="main">
    <header class="topbar">
      <button class="icon-btn menu-toggle" id="menuBtn" aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu"><?= icon('menu') ?></button>
      <?php if ($user['role'] !== 'participant'): ?>
        <form class="search" role="search" method="get" action="<?= $user['role'] === 'hr' ? '/hr/applications' : '/department/applications' ?>">
          <label class="sr-only" for="gsearch">Cari</label>
          <div class="input-icon"><?= icon('search') ?><input class="input" id="gsearch" name="q" type="search" placeholder="Cari nama, email, atau nomor lamaran…"></div>
        </form>
      <?php endif ?>
      <div class="spacer"></div>
      <div class="pop-wrap">
        <button class="icon-btn" data-pop="notifPop" aria-expanded="false" aria-controls="notifPop" aria-label="Notifikasi, <?= $unread ?> belum dibaca"><?= icon('bell') ?><?php if ($unread): ?><span class="dot"></span><?php endif ?></button>
        <div class="popover" id="notifPop" role="dialog" aria-label="Notifikasi">
          <div class="popover-head"><strong>Notifikasi</strong><span class="badge badge-brand no-dot"><?= $unread ?> baru</span></div>
          <?php if (!$latest): ?>
            <p class="small muted" style="padding:16px 18px;margin:0">Belum ada notifikasi.</p>
          <?php endif ?>
          <?php foreach ($latest as $n): [$nIco, $nTone] = NotificationService::look($n['type']); ?>
            <a class="notif<?= $n['read_at'] ? '' : ' unread' ?>" href="/notifications/<?= (int) $n['id'] ?>"><span class="n-ico <?= e($nTone) ?>"><?= icon($nIco) ?></span><span><span class="n-title"><?= e($n['title']) ?></span><span class="n-time" style="display:block"><?= e(time_ago($n['created_at'])) ?></span></span></a>
          <?php endforeach ?>
          <div class="popover-foot"><a href="/notifications">Lihat semua notifikasi</a></div>
        </div>
      </div>
      <div class="pop-wrap">
        <button class="user-btn" data-pop="userPop" aria-expanded="false" aria-controls="userPop"><?= avatar($user['name'], 'sm') ?><span class="u-text"><?= e($firstName) ?><span class="role"><?= e($roleLabel) ?></span></span><?= icon('chevronDown', 'ico-sm') ?></button>
        <div class="popover narrow" id="userPop">
          <div class="popover-head"><div><strong><?= e($user['name']) ?></strong><div class="xs muted"><?= e($user['email']) ?></div></div></div>
          <ul class="menu-list">
            <li><a href="/profile"><?= icon('user') ?>Profil saya</a></li>
            <li><a href="/notifications"><?= icon('bell') ?>Notifikasi</a></li>
            <li><form action="/logout" method="post"><?= csrf_field() ?><button class="danger" type="submit"><?= icon('logout') ?>Keluar</button></form></li>
          </ul>
        </div>
      </div>
    </header>
    <main class="content" id="main" tabindex="-1">
      <div id="page"><?= $content ?></div>
    </main>
    <footer class="app-footer"><span>© <?= date('Y') ?> PT Nusantara Turbin dan Propulsi · Internship Management</span><span>Waktu ditampilkan dalam WIB</span></footer>
  </div>
</div>
<div class="toasts" id="toasts" aria-live="polite"></div>
<?php foreach (Flash::pullAll() as $f): ?>
  <template data-flash="<?= e($f['type']) ?>"><?= e($f['message']) ?></template>
<?php endforeach ?>
<script src="<?= asset('assets/js/app.js') ?>"></script>
<?= View::section('scripts') ?>
</body>
</html>
